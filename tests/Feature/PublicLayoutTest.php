<?php

use Inertia\Testing\AssertableInertia as Assert;

test('public pages render an Inertia page that uses the public layout', function (string $url, string $component) {
    $this->get($url)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));

    $pageSource = file_get_contents(resource_path("js/pages/{$component}.vue"));

    expect($pageSource)
        ->toContain("import PublicLayout from '@/layouts/PublicLayout.vue'")
        ->toContain('<PublicLayout');
})->with([
    'home' => ['/', 'Home'],
    'portfolio' => ['/portfolio', 'Portfolio/Index'],
    'diensten' => ['/diensten', 'Services/Index'],
    'pakketten particulier' => ['/diensten/particulier', 'Services/Audience'],
    'pakketten zakelijk' => ['/diensten/zakelijk', 'Services/Audience'],
    'contact' => ['/contact', 'Contact'],
    'partners' => ['/partners', 'Partners'],
    'magazine' => ['/magazine', 'Magazine'],
    'over mij' => ['/over-mij', 'Pages/About'],
    'particulier' => ['/particulier', 'Pages/Individuals'],
    'zakelijk' => ['/zakelijk', 'Pages/Business'],
    'werkwijze particulier' => ['/werkwijze-particulier', 'Pages/ProcessIndividuals'],
    'werkwijze zakelijk' => ['/werkwijze-zakelijk', 'Pages/ProcessBusiness'],
]);

test('navigation routes resolve to the expected paths', function () {
    expect(route('home', absolute: false))->toBe('/')
        ->and(route('portfolio.index', absolute: false))->toBe('/portfolio')
        ->and(route('services.audience', 'particulier', absolute: false))->toBe('/diensten/particulier')
        ->and(route('services.audience', 'zakelijk', absolute: false))->toBe('/diensten/zakelijk')
        ->and(route('contact', absolute: false))->toBe('/contact');
});

test('the contact page is no longer a placeholder', function () {
    $this->get('/contact')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Contact')
            ->missing('title'));
});

test('services audience only accepts known audiences', function () {
    $this->get('/diensten/onbekend')->assertNotFound();
});

test('the public layout links the contact details and socials from the live site', function () {
    $layoutSource = file_get_contents(resource_path('js/layouts/PublicLayout.vue'));

    expect($layoutSource)
        ->toContain('info@tijdloosthuis.nl')
        ->toContain('tel:0629511410')
        ->toContain('https://www.instagram.com/tijdloosthuis/')
        ->toContain('https://www.facebook.com/p/Tijdloos-Thuis-100064033450910/')
        ->toContain('https://www.linkedin.com/company/tijdloos-thuis/')
        ->not->toContain('href="#"');
});

test('the public layout links pages without an Inertia route with a full page load', function () {
    $layoutSource = file_get_contents(resource_path('js/layouts/PublicLayout.vue'));

    expect($layoutSource)
        ->toContain("typeof href === 'string' ? 'a' : Link")
        ->not->toContain('<Link :href="item.href"')
        ->not->toContain('<Link :href="child.href"')
        ->not->toContain('<Link :href="link.href"');
});

test('the static pages are linked via their Wayfinder routes instead of plain paths', function () {
    $layoutSource = file_get_contents(resource_path('js/layouts/PublicLayout.vue'));
    $homeSource = file_get_contents(resource_path('js/pages/Home.vue'));

    $routePaths = [
        'pages.about' => '/over-mij',
        'pages.individuals' => '/particulier',
        'pages.business' => '/zakelijk',
        'pages.process.individuals' => '/werkwijze-particulier',
        'pages.process.business' => '/werkwijze-zakelijk',
    ];

    foreach ($routePaths as $name => $path) {
        expect(route($name, absolute: false))->toBe($path)
            ->and($layoutSource)->not->toContain("'{$path}'")
            ->and($homeSource)->not->toContain("\"{$path}\"");
    }

    expect($layoutSource)
        ->toContain('href: about()')
        ->toContain('href: individuals()')
        ->toContain('href: business()')
        ->toContain('href: processIndividuals()')
        ->toContain('href: processBusiness()')
        ->and($homeSource)->toContain(':href="aboutPage.url()"');
});

test('the services are called "Diensten" everywhere instead of "Pakket" or "Pakketten"', function () {
    $sources = [
        'layouts/PublicLayout.vue',
        'pages/Services/Index.vue',
        'pages/Services/Audience.vue',
        'pages/Pages/Individuals.vue',
        'pages/Pages/Business.vue',
        'components/services/ServiceCardGrid.vue',
    ];

    foreach ($sources as $source) {
        expect(file_get_contents(resource_path("js/{$source}")))->not->toMatch('/pakket/i');
    }

    expect(substr_count(file_get_contents(resource_path('js/layouts/PublicLayout.vue')), "title: 'Diensten'"))->toBe(3);
});

test('the footer links the services overview', function () {
    expect(file_get_contents(resource_path('js/layouts/PublicLayout.vue')))
        ->toContain("{ title: 'Diensten', href: servicesIndex() }");
});

test('the services audience page is titled "Diensten"', function () {
    $this->get('/diensten/particulier')
        ->assertSee('<title data-inertia>Diensten Particulier - Tijdloos Thuis</title>', escape: false);
});

test('the document language is Dutch', function () {
    expect(config('app.locale'))->toBe('nl');

    $this->get('/')->assertSee('<html lang="nl"', escape: false);
});
