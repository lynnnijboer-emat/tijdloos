<?php

test('the page turns on reveal animations before the first paint unless reduced motion is preferred', function () {
    $html = $this->get(route('home'))->assertOk()->getContent();

    expect($html)
        ->toContain("html.classList.add('reveal-enabled')")
        ->toContain("matchMedia('(prefers-reduced-motion: reduce)').matches")
        ->toContain("hasAttribute('data-reveal-ready')");

    $scriptPosition = strpos($html, "html.classList.add('reveal-enabled')");

    expect($scriptPosition)->toBeLessThan(strpos($html, '<body'));
});

test('the headings, steps and card grids of the live site fade in', function (string $file, int $headingReveals, int $staggeredReveals) {
    $source = (string) file_get_contents(resource_path("js/{$file}"));

    expect(substr_count($source, 'v-reveal="{ fade: true }"') + substr_count($source, 'v-reveal="{ delay: 120, fade: true }"'))
        ->toBe($headingReveals)
        ->and(substr_count($source, 'v-reveal="{ delay: revealStagger(index), fade: true }"'))
        ->toBe($staggeredReveals);
})->with([
    'shared section heading (label and heading)' => ['components/pages/SectionHeading.vue', 2, 0],
    'home contact heading, projects and reviews' => ['pages/Home.vue', 1, 2],
    'process steps' => ['components/pages/ProcessSteps.vue', 0, 1],
    'portfolio grid' => ['pages/Portfolio/Index.vue', 0, 1],
    'service card grid' => ['components/services/ServiceCardGrid.vue', 0, 1],
]);

test('page and section headings use the shared heading components, so they all fade in the same way', function (string $file, string $component) {
    $source = (string) file_get_contents(resource_path("js/{$file}"));

    expect($source)->toContain("<{$component}");
})->with([
    'home sections' => ['pages/Home.vue', 'SectionHeading'],
    'image and text section' => ['components/pages/ImageTextSection.vue', 'SectionHeading'],
    'page hero' => ['components/pages/PageHero.vue', 'SectionHeading'],
    'portfolio' => ['pages/Portfolio/Index.vue', 'PageHero'],
    'services' => ['pages/Services/Index.vue', 'PageHero'],
    'service package' => ['pages/Services/Audience.vue', 'PageHero'],
    'service page' => ['pages/Services/Show.vue', 'PageHero'],
    'contact' => ['pages/Contact.vue', 'PageHero'],
    'partners' => ['pages/Partners.vue', 'PageHero'],
    'magazine' => ['pages/Magazine.vue', 'PageHero'],
]);

test('staggered reveals step about 120 ms apart and stop growing after six items', function () {
    $source = (string) file_get_contents(resource_path('js/lib/reveal.ts'));

    expect($source)
        ->toContain('const STAGGER_STEP = 120;')
        ->toContain('const STAGGER_LIMIT = 6;')
        ->toContain('Math.min(Math.max(0, index), STAGGER_LIMIT - 1) * STAGGER_STEP');
});
