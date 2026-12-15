<?php

/**
 * Hover effects are Tailwind classes in the Vue sources, so these tests pin one shared
 * style per element type and the motion tokens they use.
 */
$photoZoom = 'transition-transform duration-(--duration-zoom) ease-soft motion-safe:group-hover:scale-105 motion-safe:group-focus-visible:scale-105';
$arrowNudge = 'inline-block transition-transform duration-(--duration-hover) ease-soft motion-safe:group-hover:translate-x-1 motion-safe:group-focus-visible:translate-x-1';
$colorFade = 'transition-colors duration-(--duration-hover) ease-soft';

test('the theme defines the hover and zoom durations next to the soft easing', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toContain('--ease-soft: cubic-bezier(0.22, 1, 0.36, 1);')
        ->toContain('--duration-hover: 300ms;')
        ->toContain('--duration-zoom: 700ms;');
});

test('revealed elements keep the colour fade that the reveal transition would otherwise override', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toContain('background-color var(--duration-hover) var(--ease-soft)')
        ->toMatch('/\scolor var\(--duration-hover\) var\(--ease-soft\)/')
        ->toContain('border-color var(--duration-hover) var(--ease-soft)');
});

test('every photo card zooms with the shared duration on hover and keyboard focus', function (string $path) use ($photoZoom) {
    $source = file_get_contents(resource_path("js/{$path}"));

    expect($source)
        ->toContain($photoZoom)
        ->not->toMatch('/duration-(300|500)\b/')
        ->not->toMatch('/(?<!motion-safe:)group-hover:scale-105/');
})->with([
    'service cards' => 'components/services/ServiceCardItem.vue',
    'portfolio overview' => 'pages/Portfolio/Index.vue',
    'project gallery' => 'pages/Portfolio/Show.vue',
    'home projects' => 'pages/Home.vue',
]);

test('text cards and more-info links nudge their arrow', function (string $path) use ($arrowNudge) {
    expect(file_get_contents(resource_path("js/{$path}")))->toContain($arrowNudge);
})->with([
    'home service cards' => 'pages/Home.vue',
    'service card link' => 'components/services/ServiceCardItem.vue',
]);

test('buttons and footer social icons fade their colour on hover and keyboard focus', function () use ($colorFade) {
    $home = file_get_contents(resource_path('js/pages/Home.vue'));
    $layout = file_get_contents(resource_path('js/layouts/PublicLayout.vue'));

    expect($home)
        ->toContain("{$colorFade} hover:bg-brand-dark focus-visible:bg-brand-dark")
        ->toContain("{$colorFade} hover:bg-brand hover:text-white focus-visible:bg-brand focus-visible:text-white")
        ->not->toMatch('/\btransition hover:/');

    expect($layout)->toContain("bg-white/10 {$colorFade} hover:bg-brand focus-visible:bg-brand");
});

test('the whatsapp button scales softly and only when motion is allowed', function () {
    $source = file_get_contents(resource_path('js/components/WhatsAppButton.vue'));

    expect($source)
        ->toContain('motion-safe:hover:scale-103 motion-safe:focus-visible:scale-103')
        ->not->toContain(' hover:scale-105');
});
