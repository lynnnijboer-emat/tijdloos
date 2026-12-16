<?php

use App\Http\Controllers\ContactController;
use App\Mail\ContactMessageMail;
use App\Models\ContactSubmission;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Mail::fake();
    config(['mail.contact.to' => 'info@example.test']);
});

/**
 * @return array{first_name: string, last_name: string, email: string, message: string}
 */
function validContactMessage(): array
{
    return [
        'first_name' => 'Anna',
        'last_name' => 'de Vries',
        'email' => 'anna@example.test',
        'message' => "Ik wil graag een kennismaking plannen.\nGroeten, Anna",
    ];
}

test('the contact page renders the contact form component', function () {
    $this->get(route('contact'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Contact'));

    expect(file_get_contents(resource_path('js/pages/Contact.vue')))
        ->toContain('<ContactForm');
});

test('the homepage contact block uses the same contact form component', function () {
    expect(file_get_contents(resource_path('js/pages/Home.vue')))
        ->toContain("import ContactForm from '@/components/ContactForm.vue'")
        ->toContain('<ContactForm');
});

test('a valid submission queues the mail and flashes a confirmation', function () {
    $this->from(route('contact'))
        ->post(route('contact.store'), validContactMessage())
        ->assertRedirect(route('contact'))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('contactSuccess', ContactController::SuccessMessage);

    Mail::assertQueued(ContactMessageMail::class, function (ContactMessageMail $mail): bool {
        return $mail->hasTo('info@example.test')
            && $mail->hasReplyTo('anna@example.test', 'Anna de Vries')
            && $mail->hasSubject('Nieuw contactbericht van Anna de Vries');
    });
    Mail::assertQueuedCount(1);
});

test('a valid submission is stored as an unread submission', function () {
    $this->post(route('contact.store'), validContactMessage())
        ->assertSessionHasNoErrors();

    $submission = ContactSubmission::query()->sole();

    expect($submission->first_name)->toBe('Anna')
        ->and($submission->last_name)->toBe('de Vries')
        ->and($submission->email)->toBe('anna@example.test')
        ->and($submission->message)->toBe("Ik wil graag een kennismaking plannen.\nGroeten, Anna")
        ->and($submission->isRead())->toBeFalse();
});

test('an invalid submission is not stored', function () {
    $this->post(route('contact.store'), [...validContactMessage(), 'email' => 'geen-adres'])
        ->assertSessionHasErrors('email');

    expect(ContactSubmission::query()->count())->toBe(0);
});

test('a submission from the homepage redirects back to the homepage', function () {
    $this->from(route('home'))
        ->post(route('contact.store'), validContactMessage())
        ->assertRedirect(route('home'))
        ->assertInertiaFlash('contactSuccess');
});

test('the mail contains every field of the submission', function () {
    $mail = new ContactMessageMail(
        firstName: 'Anna [link](https://phish.example)',
        lastName: 'de Vries',
        email: 'anna@example.test',
        body: "Eerste regel\n[klik hier](https://example.test) <script>alert(1)</script>",
    );

    $mail->assertSeeInHtml('Anna')
        ->assertSeeInHtml('de Vries')
        ->assertSeeInHtml('anna@example.test')
        ->assertSeeInHtml('Eerste regel<br>[klik hier]', false)
        ->assertSeeInHtml('[klik hier](https://example.test)', false)
        ->assertDontSeeInHtml('<script>', false)
        ->assertDontSeeInHtml('<a href="https://example.test"', false)
        ->assertDontSeeInHtml('<a href="https://phish.example"', false);
});

test('each field is required with a Dutch error message', function (string $field, string $message) {
    $this->from(route('contact'))
        ->post(route('contact.store'), [...validContactMessage(), $field => ''])
        ->assertRedirect(route('contact'))
        ->assertSessionHasErrors([$field => $message])
        ->assertInertiaFlashMissing('contactSuccess');

    Mail::assertNothingQueued();
})->with([
    'voornaam' => ['first_name', 'Vul je voornaam in.'],
    'achternaam' => ['last_name', 'Vul je achternaam in.'],
    'e-mail' => ['email', 'Vul je e-mailadres in.'],
    'bericht' => ['message', 'Vul een bericht in.'],
]);

test('the e-mail address must be valid', function () {
    $this->post(route('contact.store'), [...validContactMessage(), 'email' => 'geen-adres'])
        ->assertSessionHasErrors(['email' => 'Vul een geldig e-mailadres in.']);

    Mail::assertNothingQueued();
});

test('fields have a maximum length', function () {
    $this->post(route('contact.store'), [...validContactMessage(), 'message' => str_repeat('a', 5001)])
        ->assertSessionHasErrors(['message' => 'Bericht mag maximaal 5000 tekens bevatten.']);

    Mail::assertNothingQueued();
});

test('a filled honeypot field looks successful but sends no mail', function () {
    $this->from(route('contact'))
        ->post(route('contact.store'), [...validContactMessage(), 'website' => 'https://spam.example'])
        ->assertRedirect(route('contact'))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('contactSuccess', ContactController::SuccessMessage);

    Mail::assertNothingQueued();
    expect(ContactSubmission::query()->count())->toBe(0);
});

test('submissions are rate limited per IP address', function () {
    foreach (range(1, 10) as $attempt) {
        $this->from(route('contact'))
            ->post(route('contact.store'), validContactMessage())
            ->assertSessionHasNoErrors();
    }

    $this->from(route('contact'))
        ->post(route('contact.store'), validContactMessage())
        ->assertRedirect(route('contact'))
        ->assertSessionHasErrors('form');

    Mail::assertQueuedCount(10);

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
        ->from(route('contact'))
        ->post(route('contact.store'), validContactMessage())
        ->assertSessionHasNoErrors();

    Mail::assertQueuedCount(11);
});

test('a global cap limits submissions even when every request has another IP address', function () {
    foreach (range(1, 100) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.1.{$attempt}"])
            ->post(route('contact.store'), validContactMessage())
            ->assertSessionHasNoErrors();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.2.1'])
        ->post(route('contact.store'), validContactMessage())
        ->assertSessionHasErrors('form');

    Mail::assertQueuedCount(100);
});

test('no mail is sent and a warning is logged when no recipient is configured', function () {
    config(['mail.contact.to' => null]);
    Log::spy();

    $this->from(route('contact'))
        ->post(route('contact.store'), validContactMessage())
        ->assertRedirect(route('contact'))
        ->assertInertiaFlash('contactSuccess');

    Mail::assertNothingQueued();
    Log::shouldHaveReceived('warning')
        ->once()
        ->with('Contact form submission not mailed: CONTACT_MAIL_TO is not configured.');

    expect(ContactSubmission::query()->count())->toBe(1);
});

test('blank lines in a field cannot break out of the HTML block and inject Markdown', function (string $firstName, string $lastName, string $body) {
    $mail = new ContactMessageMail(
        firstName: $firstName,
        lastName: $lastName,
        email: 'anna@example.test',
        body: $body,
    );

    $mail->assertDontSeeInHtml('<a href="https://evil.example"', false)
        ->assertDontSeeInHtml('<h1>Kop</h1>', false)
        ->assertDontSeeInHtml('<strong>vet</strong>', false)
        ->assertSeeInHtml('[klik](https://evil.example)', false);

    // A newline left after a <br> (as nl2br does) is what a blank line can be built from.
    expect($mail->render())->not->toMatch('/<br\s*\/?>[\r\n]/');
})->with([
    'voornaam' => ["Anna\n\n[klik](https://evil.example)\n\n# Kop\n\n**vet**", 'de Vries', 'Hallo'],
    'achternaam' => ['Anna', "de Vries\r\n\r\n[klik](https://evil.example)\r\n\r\n# Kop\r\n\r\n**vet**", 'Hallo'],
    'bericht' => ['Anna', 'de Vries', "Hallo\n\n[klik](https://evil.example)\n\n# Kop\n\n**vet**"],
    'bericht met witruimte' => ['Anna', 'de Vries', "Hallo\n \t\n[klik](https://evil.example)\r\r# Kop\n\n**vet**"],
]);

test('names may not contain line breaks', function (string $field, string $message) {
    $this->post(route('contact.store'), [...validContactMessage(), $field => "Anna\n\n[klik](https://evil.example)"])
        ->assertSessionHasErrors([$field => $message]);

    Mail::assertNothingQueued();
    expect(ContactSubmission::query()->count())->toBe(0);
})->with([
    'voornaam' => ['first_name', 'Voornaam mag geen regeleinden bevatten.'],
    'achternaam' => ['last_name', 'Achternaam mag geen regeleinden bevatten.'],
]);

test('the plain-text part keeps every field and the line breaks of the message', function () {
    $mail = new ContactMessageMail(
        firstName: 'Anna',
        lastName: 'de Vries & Zn',
        email: 'anna@example.test',
        body: "Regel 1\nRegel 2 <b>",
    );

    $mail->assertSeeInText("Voornaam: Anna\nAchternaam: de Vries & Zn\nE-mail: anna@example.test")
        ->assertSeeInText("Bericht:\nRegel 1\nRegel 2 <b>")
        ->assertSeeInText('Beantwoord deze e-mail om Anna de Vries & Zn direct te antwoorden.')
        ->assertDontSeeInText('<br>');
});
