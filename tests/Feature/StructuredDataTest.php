<?php

use App\Enums\ServiceAudience;
use App\Models\Project;
use App\Models\Service;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * Decode every JSON-LD script in the raw HTML response.
 *
 * @return list<array<string, mixed>>
 */
function jsonLdScripts(string $html): array
{
    $document = new DOMDocument;
    libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();

    $scripts = [];

    foreach ($document->getElementsByTagName('script') as $element) {
        if ($element->getAttribute('type') === 'application/ld+json') {
            $scripts[] = json_decode($element->textContent, true, flags: JSON_THROW_ON_ERROR);
        }
    }

    return $scripts;
}

/**
 * The JSON-LD node of a given type on a page, or null when there is none.
 *
 * @return array<string, mixed>|null
 */
function jsonLdNode(string $html, string $type): ?array
{
    $graphs = array_values(array_filter(jsonLdScripts($html), fn (array $script): bool => isset($script['@graph'])));
    expect($graphs)->toHaveCount(1)
        ->and($graphs[0]['@context'])->toBe('https://schema.org');

    return collect($graphs[0]['@graph'])->firstWhere('@type', $type);
}

/**
 * The breadcrumb trail of a page as [name, url] pairs.
 *
 * @return list<array{0: string, 1: string}>|null
 */
function breadcrumbTrail(string $html): ?array
{
    $breadcrumbs = jsonLdNode($html, 'BreadcrumbList');

    if ($breadcrumbs === null) {
        return null;
    }

    return collect($breadcrumbs['itemListElement'])
        ->each(fn (array $item, int $index) => expect($item)->toMatchArray(['@type' => 'ListItem', 'position' => $index + 1]))
        ->map(fn (array $item): array => [$item['name'], $item['item']])
        ->all();
}

test('every page has the local business block with the facts from the seo config', function () {
    $business = jsonLdNode($this->get(route('home'))->assertOk()->getContent(), 'LocalBusiness');

    expect($business)->toBe([
        '@type' => 'LocalBusiness',
        '@id' => url('/').'#business',
        'name' => 'Tijdloos Thuis',
        'description' => config('seo.description'),
        'url' => url('/'),
        'logo' => url('images/logo.png'),
        'image' => url('images/logo.png'),
        'telephone' => '+31629511410',
        'email' => 'info@tijdloosthuis.nl',
        'sameAs' => [
            'https://www.instagram.com/tijdloosthuis/',
            'https://www.facebook.com/p/Tijdloos-Thuis-100064033450910/',
            'https://www.linkedin.com/company/tijdloos-thuis/',
        ],
    ]);

    $contactPage = $this->get(route('contact'))->assertOk()->getContent();

    expect(jsonLdNode($contactPage, 'LocalBusiness'))->toBe($business);
});

test('the business block never contains reviews or ratings', function () {
    $html = $this->get(route('home'))->getContent();

    expect($html)->not->toContain('AggregateRating')
        ->and(jsonLdNode($html, 'LocalBusiness'))->not->toHaveKeys(['review', 'aggregateRating']);
});

test('address, service area, opening hours and price range appear once they are configured', function () {
    config([
        'seo.business.address' => [
            'street_address' => 'Voorbeeldstraat 1',
            'postal_code' => '1234 AB',
            'address_locality' => 'Voorbeeldstad',
            'address_region' => null,
            'address_country' => 'NL',
        ],
        'seo.business.area_served' => ['Twente', ''],
        'seo.business.opening_hours' => ['Mo-Fr 09:00-17:00'],
        'seo.business.price_range' => '€€',
    ]);

    $business = jsonLdNode($this->get(route('home'))->getContent(), 'LocalBusiness');

    expect($business)->toMatchArray([
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => 'Voorbeeldstraat 1',
            'postalCode' => '1234 AB',
            'addressLocality' => 'Voorbeeldstad',
            'addressCountry' => 'NL',
        ],
        'areaServed' => ['Twente'],
        'openingHours' => ['Mo-Fr 09:00-17:00'],
        'priceRange' => '€€',
    ]);
});

test('a project page has a breadcrumb trail through the portfolio', function () {
    $project = Project::factory()->create(['title' => 'Verbouwing Oldenzaal', 'slug' => 'verbouwing-oldenzaal']);

    expect(breadcrumbTrail($this->get(route('portfolio.show', $project))->assertOk()->getContent()))->toBe([
        ['Home', route('home')],
        ['Portfolio', route('portfolio.index')],
        ['Verbouwing Oldenzaal', route('portfolio.show', $project)],
    ]);
});

test('a service page has a breadcrumb trail through its package', function () {
    $service = Service::factory()->create([
        'title' => 'Kantoorinrichting',
        'slug' => 'kantoorinrichting',
        'audience' => ServiceAudience::Business,
    ]);

    expect(breadcrumbTrail($this->get(route('services.show', $service))->assertOk()->getContent()))->toBe([
        ['Home', route('home')],
        ['Diensten', route('services.index')],
        ['Diensten Zakelijk', route('services.audience', ['audience' => ServiceAudience::Business])],
        ['Kantoorinrichting', route('services.show', $service)],
    ]);
});

test('a package page has a breadcrumb trail through the services', function () {
    $html = $this->get(route('services.audience', ['audience' => ServiceAudience::Private]))->assertOk()->getContent();

    expect(breadcrumbTrail($html))->toBe([
        ['Home', route('home')],
        ['Diensten', route('services.index')],
        ['Diensten Particulier', route('services.audience', ['audience' => ServiceAudience::Private])],
    ]);
});

test('static content pages have a breadcrumb trail', function (string $routeName, array $trail) {
    $html = $this->get(route($routeName))->assertOk()->getContent();

    expect(breadcrumbTrail($html))->toBe([
        ['Home', route('home')],
        ...array_map(fn (array $crumb): array => [$crumb[0], route($crumb[1])], $trail),
    ]);
})->with([
    'over mij' => ['pages.about', [['Over mij', 'pages.about']]],
    'particulier' => ['pages.individuals', [['Particulier', 'pages.individuals']]],
    'zakelijk' => ['pages.business', [['Zakelijk', 'pages.business']]],
    'werkwijze particulier' => ['pages.process.individuals', [['Particulier', 'pages.individuals'], ['Werkwijze particulier', 'pages.process.individuals']]],
    'werkwijze zakelijk' => ['pages.process.business', [['Zakelijk', 'pages.business'], ['Werkwijze zakelijk', 'pages.process.business']]],
    'privacy' => ['privacy', [['Privacyverklaring', 'privacy']]],
]);

test('the homepage has no breadcrumb trail', function () {
    expect(breadcrumbTrail($this->get(route('home'))->getContent()))->toBeNull();
});

test('a 404 for an unpublished project has no breadcrumbs that reveal its title', function () {
    $project = Project::factory()->create(['title' => 'Geheim project', 'published_at' => null]);

    $html = $this->get(route('portfolio.show', $project))->assertNotFound()->getContent();

    expect(breadcrumbTrail($html))->toBeNull()
        ->and($html)->not->toContain('Geheim project');
});

test('json-ld values are escaped so they cannot close the script element', function () {
    $project = Project::factory()->create(['title' => '</script><script>alert("x") & \'y\'']);

    $html = $this->get(route('portfolio.show', $project))->assertOk()->getContent();

    expect($html)->not->toContain('</script><script>alert')
        ->and($html)->toContain('\\u003C/script\\u003E\\u003Cscript\\u003Ealert(\\u0022x\\u0022) \\u0026 \\u0027y\\u0027')
        ->and(breadcrumbTrail($html)[2][0])->toBe('</script><script>alert("x") & \'y\'');
});

test('a title with invalid utf-8 still renders the page', function () {
    $project = Project::factory()->create(['title' => "Caf\xE9 Hengelo"]);

    $html = $this->get(route('portfolio.show', $project))->assertOk()->getContent();

    expect(breadcrumbTrail($html)[2][0])->toBe("Caf\u{FFFD} Hengelo");
});
