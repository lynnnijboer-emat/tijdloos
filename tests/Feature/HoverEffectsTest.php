<?php

/**
 * Hover effects are Tailwind classes in the Vue sources, so these tests pin one shared
 * style per element type and the motion tokens they use.
 */
$photoZoom = 'transition-transform duration-(--duration-zoom) ease-soft motion-safe:group-hover:scale-105 motion-safe:group-focus-visible:scale-105';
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
    'project cards' => 'components/portfolio/ProjectCardItem.vue',
    'project gallery' => 'pages/Portfolio/Show.vue',
]);

test('project photo cards always show their title and place, and darken and fade in their categories on hover', function () {
    $card = file_get_contents(resource_path('js/components/portfolio/ProjectCardItem.vue'));

    expect($card)
        ->toContain('h-[350px] overflow-hidden')
        ->toContain('group-hover:bg-black/60 group-focus-visible:bg-black/60 [@media(hover:hover)]:bg-black/0')
        ->toContain('rounded-full border border-white')
        ->toContain('bg-linear-to-t from-black/70 via-black/35 to-transparent')
        ->and(substr_count($card, 'group-hover:opacity-100 group-focus-visible:opacity-100'))->toBe(1)
        ->and(substr_count($card, '[@media(hover:hover)]:opacity-0'))->toBe(1);

    $title = substr($card, strpos($card, '<component :is="headingLevel'));

    expect($title)->not->toContain('opacity-0');

    foreach (['pages/Home.vue', 'pages/Portfolio/Index.vue'] as $page) {
        expect(file_get_contents(resource_path("js/{$page}")))
            ->toContain('<ProjectCardItem :project="project"')
            ->toContain('grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3');
    }
});

test('service photo cards lift their dimming and show an arrow on hover and keyboard focus, like the live site', function () {
    $card = file_get_contents(resource_path('js/components/services/ServiceCardItem.vue'));

    expect($card)
        ->toContain('h-[250px] overflow-hidden rounded-[20px]')
        ->toContain('bg-black/37 transition-colors duration-(--duration-zoom) ease-soft group-hover:bg-transparent group-focus-visible:bg-transparent')
        ->toContain('opacity-0 transition-opacity duration-(--duration-zoom) ease-soft group-hover:opacity-100 group-focus-visible:opacity-100')
        ->toContain('-rotate-40');
});

test('the homepage shows its services with the shared photo cards', function () {
    expect(preg_replace('/\s+/', ' ', (string) file_get_contents(resource_path('js/pages/Home.vue'))))
        ->toContain('<ServiceCardGrid v-if="services.length > 0" :services="services"');
});

test('buttons and footer social icons fade their colour on hover and keyboard focus', function () use ($colorFade) {
    $css = file_get_contents(resource_path('css/app.css'));
    $home = file_get_contents(resource_path('js/pages/Home.vue'));
    $layout = file_get_contents(resource_path('js/layouts/PublicLayout.vue'));

    expect($css)
        ->toContain('@utility btn {')
        ->toContain('transition-duration: var(--duration-hover);')
        ->toContain('transition-timing-function: var(--ease-soft);')
        ->and(substr_count($css, "&:hover,\n    &:focus-visible {"))->toBe(3);

    expect($home)
        ->toMatch('/class="[^"]*\bbtn\b[^"]*\bbtn-primary\b/')
        ->toMatch('/class="[^"]*\bbtn\b[^"]*\bbtn-outline\b/')
        ->not->toMatch('/\btransition hover:/');

    expect($layout)->toContain("bg-white/10 {$colorFade} hover:bg-brand focus-visible:bg-brand");
});

test('the whatsapp button scales softly and only when motion is allowed', function () {
    $source = file_get_contents(resource_path('js/components/WhatsAppButton.vue'));

    expect($source)
        ->toContain('motion-safe:hover:scale-103 motion-safe:focus-visible:scale-103')
        ->not->toContain(' hover:scale-105');
});
