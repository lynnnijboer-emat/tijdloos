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
    'home' => ['/', 'Welcome'],
    'portfolio' => ['/portfolio', 'Placeholder'],
    'pakketten particulier' => ['/diensten/particulier', 'Placeholder'],
    'pakketten zakelijk' => ['/diensten/zakelijk', 'Placeholder'],
    'contact' => ['/contact', 'Placeholder'],
]);

test('navigation routes resolve to the expected paths', function () {
    expect(route('home', absolute: false))->toBe('/')
        ->and(route('portfolio.index', absolute: false))->toBe('/portfolio')
        ->and(route('services.audience', 'particulier', absolute: false))->toBe('/diensten/particulier')
        ->and(route('services.audience', 'zakelijk', absolute: false))->toBe('/diensten/zakelijk')
        ->and(route('contact', absolute: false))->toBe('/contact');
});

test('placeholder pages pass their title to the layout', function (string $url, string $title) {
    $this->get($url)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Placeholder')
            ->where('title', $title));
})->with([
    ['/portfolio', 'Portfolio'],
    ['/diensten/particulier', 'Pakketten'],
    ['/contact', 'Contact'],
]);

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
