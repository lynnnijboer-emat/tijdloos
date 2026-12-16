<?php

use App\Filament\Resources\Services\Pages\EditService;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ServiceFaqExampleSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

/**
 * Decode the FAQPage JSON-LD blocks rendered in the document head.
 *
 * @return list<array<string, mixed>>
 */
function faqPageJsonLd(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

    return array_values(array_filter(
        array_map(fn (string $json): mixed => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]),
        fn (mixed $schema): bool => is_array($schema) && ($schema['@type'] ?? null) === 'FAQPage',
    ));
}

test('frequently asked questions can be saved with the repeater', function () {
    $this->actingAs(User::factory()->create());
    $service = Service::factory()->create();

    Livewire::test(EditService::class, ['record' => $service->id])
        ->fillForm([
            'faqs' => [
                ['question' => 'Wat kost een interieuradvies?', 'answer' => 'Dat hangt af van het advies.'],
                ['question' => 'Kom je bij mij thuis?', 'answer' => 'Ja.'],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $raw = DB::table('services')->where('id', $service->id)->value('faqs');

    expect(json_decode($raw, true))->toBe([
        ['question' => 'Wat kost een interieuradvies?', 'answer' => 'Dat hangt af van het advies.'],
        ['question' => 'Kom je bij mij thuis?', 'answer' => 'Ja.'],
    ]);
});

test('a question needs both a question and an answer', function () {
    $this->actingAs(User::factory()->create());
    $service = Service::factory()->create();

    Livewire::test(EditService::class, ['record' => $service->id])
        ->fillForm(['faqs' => [['question' => '', 'answer' => '']]])
        ->call('save')
        ->assertHasFormErrors(['faqs.0.question' => 'required', 'faqs.0.answer' => 'required']);
});

test('the service page passes the filled questions', function () {
    $service = Service::factory()->create(['faqs' => [
        ['question' => '  Wat kost een interieuradvies?  ', 'answer' => 'Dat hangt af van het advies.'],
        ['question' => 'Zonder antwoord', 'answer' => '   '],
        ['question' => '', 'answer' => 'Zonder vraag'],
        'geen vraag',
    ]]);

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Services/Show')
            ->where('service.faqs', [
                ['question' => 'Wat kost een interieuradvies?', 'answer' => 'Dat hangt af van het advies.'],
            ])
        );
});

test('a service without questions passes an empty list', function () {
    $service = Service::factory()->create(['faqs' => null]);

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('service.faqs', []));
});

test('the faqpage json-ld is rendered when the service has questions', function () {
    $service = Service::factory()->withFaqs()->create();

    $schemas = faqPageJsonLd($this->get(route('services.show', $service))->assertOk()->getContent());

    expect($schemas)->toHaveCount(1)
        ->and($schemas[0])->toBe([
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => [
                [
                    '@type' => 'Question',
                    'name' => 'Hoe lang duurt een adviesgesprek?',
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Een gesprek duurt ongeveer twee uur.'],
                ],
                [
                    '@type' => 'Question',
                    'name' => 'Kom je ook bij mij thuis?',
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Ja, ik kom bij je langs.'],
                ],
            ],
        ]);
});

test('the faqpage json-ld is absent when the service has no filled questions', function () {
    $service = Service::factory()->create(['faqs' => [['question' => 'Alleen een vraag', 'answer' => '']]]);

    $html = $this->get(route('services.show', $service))->assertOk()->getContent();

    expect(faqPageJsonLd($html))->toBe([])
        ->and($html)->not->toContain('FAQPage');
});

test('the faqpage json-ld is not rendered on other pages', function () {
    expect($this->get(route('home'))->assertOk()->getContent())->not->toContain('FAQPage');
});

test('questions cannot break out of the json-ld script element', function () {
    $service = Service::factory()->create(['faqs' => [
        ['question' => 'Kan dit </script><script>alert(1)</script>?', 'answer' => 'Tom & Jerry <b>vet</b>'],
    ]]);

    $html = $this->get(route('services.show', $service))->assertOk()->getContent();
    $schemas = faqPageJsonLd($html);

    expect($html)->not->toContain('</script><script>alert(1)')
        ->and($schemas[0]['mainEntity'][0]['name'])->toBe('Kan dit </script><script>alert(1)</script>?')
        ->and($schemas[0]['mainEntity'][0]['acceptedAnswer']['text'])->toBe('Tom & Jerry <b>vet</b>');
});

test('the example seeder adds marked example questions without prices to one service', function () {
    $service = Service::factory()->create(['slug' => ServiceFaqExampleSeeder::SERVICE_SLUG]);
    $other = Service::factory()->create();

    $this->seed(ServiceFaqExampleSeeder::class);

    $faqs = $service->fresh()->filledFaqs();

    expect($faqs)->toHaveCount(3)
        ->and($faqs[0]['question'])->toBe('Wat kost een interieuradvies?')
        ->and(collect($faqs)->every(fn (array $faq): bool => str_starts_with($faq['answer'], ServiceFaqExampleSeeder::EXAMPLE_MARKER)))->toBeTrue()
        ->and(collect($faqs)->contains(fn (array $faq): bool => preg_match('/€|\d/', $faq['answer']) === 1))->toBeFalse()
        ->and($other->fresh()->faqs)->toBeNull();
});

test('the example seeder keeps existing questions', function () {
    $service = Service::factory()->withFaqs()->create(['slug' => ServiceFaqExampleSeeder::SERVICE_SLUG]);

    $this->seed(ServiceFaqExampleSeeder::class);

    expect($service->fresh()->faqs)->toBe($service->faqs);
});

test('the example seeder keeps stored questions even when they are incomplete', function () {
    $service = Service::factory()->create([
        'slug' => ServiceFaqExampleSeeder::SERVICE_SLUG,
        'faqs' => [['question' => 'Concept', 'answer' => '']],
    ]);

    $this->seed(ServiceFaqExampleSeeder::class);

    expect($service->fresh()->faqs)->toBe([['question' => 'Concept', 'answer' => '']]);
});

test('the example seeder does nothing in production', function () {
    $service = Service::factory()->create(['slug' => ServiceFaqExampleSeeder::SERVICE_SLUG]);
    app()->detectEnvironment(fn (): string => 'production');

    app(ServiceFaqExampleSeeder::class)->run();

    expect($service->fresh()->faqs)->toBeNull();
});

test('the edit page still opens when a stored question is malformed', function () {
    $this->actingAs(User::factory()->create());
    $service = Service::factory()->create(['faqs' => [['question' => 'Goede vraag', 'answer' => 'Antwoord'], ['answer' => 'Zonder vraag']]]);

    Livewire::test(EditService::class, ['record' => $service->id])->assertOk();
});

test('the default database seeder does not add the example questions', function () {
    $service = Service::factory()->create(['slug' => ServiceFaqExampleSeeder::SERVICE_SLUG]);

    $this->seed(DatabaseSeeder::class);

    expect($service->fresh()->faqs)->toBeNull();
});
