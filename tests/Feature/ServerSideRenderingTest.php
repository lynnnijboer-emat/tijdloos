<?php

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
    expect(config('inertia.ssr.enabled'))->toBeFalse();

    $testValue = getenv('INERTIA_SSR_ENABLED');
    putenv('INERTIA_SSR_ENABLED');
    unset($_ENV['INERTIA_SSR_ENABLED'], $_SERVER['INERTIA_SSR_ENABLED']);

    try {
        $defaultConfig = require config_path('inertia.php');
    } finally {
        if ($testValue !== false) {
            putenv("INERTIA_SSR_ENABLED={$testValue}");
            $_ENV['INERTIA_SSR_ENABLED'] = $_SERVER['INERTIA_SSR_ENABLED'] = $testValue;
        }
    }

    expect($defaultConfig['ssr']['enabled'])->toBeTrue();
});

test('the browser hydrates server-rendered pages with the same title as the ssr entry', function () {
    $client = (string) file_get_contents(resource_path('js/app.ts'));
    $server = (string) file_get_contents(resource_path('js/ssr.ts'));

    expect($client)
        ->toContain("el?.hasAttribute('data-server-rendered')")
        ->toContain('createSSRApp')
        ->toContain('pageTitle(title, page, appName)')
        ->and($server)->toContain('pageTitle(title, currentPage, appName)');
});

test('the lightbox teleport only renders in the browser', function () {
    expect((string) file_get_contents(resource_path('js/components/ImageLightbox.vue')))
        ->toContain('<Teleport v-if="isMounted" to="body">');
});
