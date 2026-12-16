<?php

use App\Enums\ServiceAudience;
use App\Models\Service;
use Inertia\Testing\AssertableInertia as Assert;

test('the service detail page shows the service', function () {
    $service = Service::factory()->create([
        'title' => 'Advies aan huis',
        'slug' => 'advies-aan-huis',
        'description' => '<p>Ik kom <strong>bij je thuis</strong>.</p>',
        'expectations' => ['Persoonlijk advies', 'Moodboard'],
        'features' => ['2 uur', 'Inclusief verslag'],
        'image_path' => 'wordpress/advies.jpg',
    ]);

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Services/Show')
            ->has('service', fn (Assert $detail) => $detail
                ->where('title', 'Advies aan huis')
                ->where('slug', 'advies-aan-huis')
                ->where('seo_title', 'Advies aan huis')
                ->where('audience', ['value' => 'particulier', 'label' => 'Particulier'])
                ->where('description', '<p>Ik kom <strong>bij je thuis</strong>.</p>')
                ->where('expectations', ['Persoonlijk advies', 'Moodboard'])
                ->where('features', ['2 uur', 'Inclusief verslag'])
                ->where('details_heading', null)
                ->where('details', '')
                ->where('price_card', null)
                ->where('faqs', [])
                ->where('image_url', fn (string $url): bool => str_ends_with($url, '/storage/wordpress/advies.jpg'))
                ->where('image_srcset', '')
            )
            ->has('otherServices', 0)
        );
});

test('empty expectation and feature lists are passed as empty arrays so the sections are hidden', function () {
    $service = Service::factory()->create([
        'expectations' => null,
        'features' => ['', '  '],
        'image_path' => null,
    ]);

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('service.expectations', [])
            ->where('service.features', [])
            ->where('service.image_url', null)
        );
});

test('the description is sanitized', function () {
    $service = Service::factory()->create([
        'description' => '<div class="elementor" style="color:red"><p onclick="alert(1)">Tekst <a href="javascript:alert(1)">link</a> <a href="https://tijdloosthuis.nl" target="_blank">site</a></p><script>alert(1)</script><!-- comment --></div>',
    ]);

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('service.description', '<p>Tekst <a>link</a> <a href="https://tijdloosthuis.nl" target="_blank" rel="noopener noreferrer">site</a></p>')
        );
});

test('other services show up to three services of the same audience ordered by sort order', function () {
    $service = Service::factory()->create(['slug' => 'huidig', 'sort_order' => 0]);
    Service::factory()->create(['slug' => 'vierde', 'sort_order' => 4]);
    Service::factory()->create(['slug' => 'derde', 'sort_order' => 3]);
    Service::factory()->create(['slug' => 'eerste', 'sort_order' => 1]);
    Service::factory()->create(['slug' => 'tweede', 'sort_order' => 2]);
    Service::factory()->create(['slug' => 'zakelijk', 'audience' => ServiceAudience::Business, 'sort_order' => 0]);

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('otherServices', 3)
            ->where('otherServices.0.slug', 'eerste')
            ->where('otherServices.1.slug', 'tweede')
            ->where('otherServices.2.slug', 'derde')
        );
});

test('an unknown service returns a 404', function () {
    $this->get('/dienst/bestaat-niet')->assertNotFound();
});

test('non-string items in expectations and features are ignored', function () {
    $service = Service::factory()->create([
        'expectations' => ['Moodboard', null, 3],
        'features' => [null],
    ]);

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('service.expectations', ['Moodboard'])
            ->where('service.features', [])
        );
});

test('the details section and price card are shown', function () {
    $service = Service::factory()->withDetails()->withPriceCard()->create([
        'details_heading' => 'Wat houdt de Plattegrond Scan in?',
        'details' => '<p>Ik kijk mee.</p><script>alert(1)</script>',
    ]);

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('service.details_heading', 'Wat houdt de Plattegrond Scan in?')
            ->where('service.details', '<p>Ik kijk mee.</p>')
            ->where('service.price_card', [
                'title' => 'Plattegrond scan',
                'subtitle' => 'Eenmalige check, blijvend resultaat',
                'price' => '€ 125',
                'features' => ['Persoonlijk en eerlijk advies', 'Inzicht in verbeterpunten en kansen'],
            ])
        );
});

test('prices with cents are formatted the Dutch way', function (string $price, string $formatted) {
    $service = Service::factory()->withPriceCard()->create(['price' => $price]);

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('service.price_card.price', $formatted));
})->with([
    'whole amount' => ['125', '€ 125'],
    'with cents' => ['1250.50', '€ 1.250,50'],
    'zero' => ['0', '€ 0'],
]);

test('a service without price card content has no price card and empty details', function () {
    $service = Service::factory()->create(['price_features' => ['', ' ']]);

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('service.price_card', null)
            ->where('service.details_heading', null)
            ->where('service.details', '')
        );
});

test('duplicate items in expectations and features are shown once, trimmed', function () {
    $service = Service::factory()->create([
        'expectations' => ['Een grondige check', 'Een overzichtelijk verslag', ' Een overzichtelijk verslag ', 'Bevestiging'],
        'features' => ['Persoonlijk', 'Persoonlijk'],
    ]);

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('service.expectations', ['Een grondige check', 'Een overzichtelijk verslag', 'Bevestiging'])
            ->where('service.features', ['Persoonlijk'])
        );
});

test('the service page shows the description in the hero and keeps the price card in view', function () {
    $source = file_get_contents(resource_path('js/pages/Services/Show.vue'));

    expect($source)
        ->toMatch('/<PageHero[^>]*>[\s\S]*v-html="service\.description"[\s\S]*<\/PageHero>/')
        ->toMatch('/class="[^"]*\blg:sticky\b[^"]*"/')
        ->toContain('<Link v-if="!service.price_card"')
        ->toContain(':three-columns="otherServices.length === 3"');
});
