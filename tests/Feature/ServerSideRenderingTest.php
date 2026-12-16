<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * Turn SSR on as in production, with the SSR server faked so no Node process is needed.
 */
function enableFakeSsrServer(): void
{
    config([
        'inertia.ssr.enabled' => true,
        'inertia.ssr.ensure_bundle_exists' => false,
        'inertia.ssr.url' => 'http://127.0.0.1:13714',
    ]);

    Http::fake([
        '127.0.0.1:13714/render' => Http::response([
            'head' => [
                '<title data-inertia="">From the SSR server - Tijdloos Thuis</title>',
                '<meta data-inertia="robots" name="robots" content="index">',
            ],
            'body' => '<script data-page="app" type="application/json">{}</script><div data-server-rendered="true" id="app"><h1>Server-rendered content</h1></div>',
        ]),
    ]);
}

test('the ssr bundle is built from the ssr entry to the configured path', function () {
    expect(config('inertia.ssr.bundle'))->toBe(base_path('bootstrap/ssr/ssr.js'))
        ->and(file_get_contents(base_path('vite.config.ts')))->toContain("ssr: 'resources/js/ssr.ts'")
        ->and(json_decode((string) file_get_contents(base_path('package.json')), true)['scripts']['build:ssr'])
        ->toBe('vite build && vite build --ssr');
});

test('ssr is on by default and off in the test suite', function () {
    expect((string) file_get_contents(config_path('inertia.php')))
        ->toContain("'enabled' => (bool) env('INERTIA_SSR_ENABLED', true)")
        ->and(config('inertia.ssr.enabled'))->toBeFalse();
});

test('public pages include the server-rendered markup and head', function () {
    enableFakeSsrServer();

    $response = $this->get(route('home'))->assertOk();

    $response->assertSee('<div data-server-rendered="true" id="app"><h1>Server-rendered content</h1></div>', false)
        ->assertSee('<meta data-inertia="robots" name="robots" content="index">', false);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://127.0.0.1:13714/render'
        && $request['component'] === 'Home');
});

test('the seo title stays the only title when ssr is on', function () {
    enableFakeSsrServer();

    $html = $this->get(route('home'))->assertOk()->getContent();

    expect(substr_count((string) $html, '<title'))->toBe(1)
        ->and($html)->not->toContain('From the SSR server');
});

test('pages fall back to client-side rendering when the ssr server is down', function () {
    config(['inertia.ssr.enabled' => true, 'inertia.ssr.ensure_bundle_exists' => false]);

    Http::fake(['127.0.0.1:13714/*' => Http::response(null, 500)]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<script data-page="app" type="application/json">', false)
        ->assertSee('<div id="app"></div>', false);
});

test('the filament admin does not use ssr', function () {
    enableFakeSsrServer();

    $this->get('/admin/login')->assertOk();

    Http::assertNothingSent();
});
