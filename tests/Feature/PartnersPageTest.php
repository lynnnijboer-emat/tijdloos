<?php

use Inertia\Testing\AssertableInertia as Assert;

test('the partners page lists the partners from the config in order', function () {
    config()->set('partners.partners', [
        ['name' => 'Eerste partner', 'logo' => 'images/partners/eerste.png', 'url' => 'https://example.com'],
        ['name' => 'Tweede partner', 'logo' => 'images/partners/tweede.jpg', 'url' => null],
    ]);

    $this->get(route('partners'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Partners')
            ->has('partners', 2)
            ->has('partners.0', fn (Assert $partner) => $partner
                ->where('name', 'Eerste partner')
                ->where('logo_url', asset('images/partners/eerste.png'))
                ->where('url', 'https://example.com')
            )
            ->has('partners.1', fn (Assert $partner) => $partner
                ->where('name', 'Tweede partner')
                ->where('logo_url', asset('images/partners/tweede.jpg'))
                ->where('url', null)
            )
        );
});

test('the partners page renders without partners', function () {
    config()->set('partners.partners', []);

    $this->get(route('partners'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Partners')
            ->has('partners', 0)
        );
});

test('every configured partner logo exists in the public folder', function () {
    /** @var list<array{name: string, logo: string, url: string|null}> $partners */
    $partners = config('partners.partners');

    expect($partners)->not->toBeEmpty();

    foreach ($partners as $partner) {
        expect(public_path($partner['logo']))->toBeFile();
    }
});

test('the partners route resolves to /partners', function () {
    expect(route('partners', absolute: false))->toBe('/partners');
});
