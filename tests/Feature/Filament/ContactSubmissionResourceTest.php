<?php

use App\Filament\Resources\ContactSubmissions\ContactSubmissionResource;
use App\Filament\Resources\ContactSubmissions\Pages\ListContactSubmissions;
use App\Filament\Resources\ContactSubmissions\Pages\ViewContactSubmission;
use App\Models\ContactSubmission;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('the submissions index page renders', function () {
    $this->get('/admin/contact-submissions')->assertOk()->assertSee('Inzendingen');
});

test('submissions are listed newest first', function () {
    $older = ContactSubmission::factory()->create(['created_at' => now()->subDays(2)]);
    $newest = ContactSubmission::factory()->create(['created_at' => now()]);
    $middle = ContactSubmission::factory()->create(['created_at' => now()->subDay()]);

    Livewire::test(ListContactSubmissions::class)
        ->assertCanSeeTableRecords([$newest, $middle, $older], inOrder: true);
});

test('submissions can be searched by name and e-mail address', function (string $search) {
    $anna = ContactSubmission::factory()->create([
        'first_name' => 'Anna',
        'last_name' => 'de Vries',
        'email' => 'anna@example.test',
    ]);
    $bram = ContactSubmission::factory()->create([
        'first_name' => 'Bram',
        'last_name' => 'Jansen',
        'email' => 'bram@example.test',
    ]);

    Livewire::test(ListContactSubmissions::class)
        ->searchTable($search)
        ->assertCanSeeTableRecords([$anna])
        ->assertCanNotSeeTableRecords([$bram]);
})->with([
    'first name' => ['Anna'],
    'last name' => ['Vries'],
    'e-mail address' => ['anna@example'],
    'full name' => ['Anna de Vries'],
]);

test('submission times are shown in Dutch time', function () {
    $submission = ContactSubmission::factory()->create([
        'created_at' => '2026-07-01 12:05:00',
        'read_at' => '2026-07-02 08:30:00',
    ]);

    Livewire::test(ListContactSubmissions::class)
        ->assertSee('1 jul. 2026, 14:05');

    Livewire::test(ViewContactSubmission::class, ['record' => $submission->id])
        ->assertSee('1 jul. 2026, 14:05')
        ->assertSee('2 jul. 2026, 10:30');
});

test('submissions can be filtered by read status', function () {
    $unread = ContactSubmission::factory()->create();
    $read = ContactSubmission::factory()->read()->create();

    Livewire::test(ListContactSubmissions::class)
        ->filterTable('read_at', false)
        ->assertCanSeeTableRecords([$unread])
        ->assertCanNotSeeTableRecords([$read])
        ->filterTable('read_at', true)
        ->assertCanSeeTableRecords([$read])
        ->assertCanNotSeeTableRecords([$unread]);
});

test('the view page shows the full message and marks the submission as read', function () {
    $message = str_repeat('Een lang bericht over de woonkamer. ', 10)."\nTweede regel <b>vet</b>";
    $submission = ContactSubmission::factory()->create([
        'first_name' => 'Anna',
        'last_name' => 'de Vries',
        'email' => 'anna@example.test',
        'message' => $message,
    ]);

    expect($submission->isRead())->toBeFalse();

    $this->get(ContactSubmissionResource::getUrl('view', ['record' => $submission]))
        ->assertOk()
        ->assertSee('Anna de Vries')
        ->assertSee('anna@example.test')
        ->assertSee(str_repeat('Een lang bericht over de woonkamer. ', 10), false)
        ->assertSee('<br />', false)
        ->assertSee('Tweede regel &lt;b&gt;vet&lt;/b&gt;', false);

    expect($submission->fresh()->isRead())->toBeTrue();
});

test('opening a read submission again keeps the first read time', function () {
    $submission = ContactSubmission::factory()->create(['read_at' => now()->subDay()]);
    $firstReadAt = $submission->read_at;

    Livewire::test(ViewContactSubmission::class, ['record' => $submission->id]);

    expect($submission->fresh()->read_at?->equalTo($firstReadAt))->toBeTrue();
});

test('the reply action opens a mailto link to the visitor', function () {
    $submission = ContactSubmission::factory()->create(['email' => 'anna@example.test']);

    Livewire::test(ViewContactSubmission::class, ['record' => $submission->id])
        ->assertActionHasUrl('replyByEmail', 'mailto:anna@example.test?subject=Re%3A%20je%20bericht%20via%20tijdloosthuis.nl');

    Livewire::test(ListContactSubmissions::class)
        ->assertActionHasUrl(TestAction::make('replyByEmail')->table($submission), $submission->replyMailtoUrl());
});

test('a submission can be deleted from the view page', function () {
    $submission = ContactSubmission::factory()->create();

    Livewire::test(ViewContactSubmission::class, ['record' => $submission->id])
        ->callAction(DeleteAction::class)
        ->assertRedirect(ContactSubmissionResource::getUrl('index'));

    expect(ContactSubmission::query()->count())->toBe(0);
});

test('a submission can be deleted from the table', function () {
    $submission = ContactSubmission::factory()->create();

    Livewire::test(ListContactSubmissions::class)
        ->callAction(TestAction::make('delete')->table($submission));

    expect(ContactSubmission::query()->count())->toBe(0);
});

test('submissions cannot be created or edited in the admin', function () {
    $submission = ContactSubmission::factory()->create();

    expect(ContactSubmissionResource::hasPage('create'))->toBeFalse()
        ->and(ContactSubmissionResource::hasPage('edit'))->toBeFalse()
        ->and(ContactSubmissionResource::canCreate())->toBeFalse()
        ->and(ContactSubmissionResource::canEdit($submission))->toBeFalse();

    $this->get('/admin/contact-submissions/create')->assertNotFound();
    $this->get("/admin/contact-submissions/{$submission->id}/edit")->assertNotFound();

    Livewire::test(ListContactSubmissions::class)
        ->assertActionDoesNotExist('create')
        ->assertActionDoesNotExist(TestAction::make('edit')->table($submission));
});

test('the navigation badge counts unread submissions', function () {
    expect(ContactSubmissionResource::getNavigationBadge())->toBeNull();

    ContactSubmission::factory()->count(2)->create();
    ContactSubmission::factory()->read()->create();

    expect(ContactSubmissionResource::getNavigationBadge())->toBe('2');
});
