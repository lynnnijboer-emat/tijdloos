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
    'home headings, services, projects and reviews' => ['pages/Home.vue', 8, 3],
    'page hero heading' => ['components/pages/PageHero.vue', 1, 0],
    'image and text heading' => ['components/pages/ImageTextSection.vue', 2, 0],
    'process steps' => ['components/pages/ProcessSteps.vue', 0, 1],
    'portfolio heading and grid' => ['pages/Portfolio/Index.vue', 2, 1],
    'service card grid' => ['components/services/ServiceCardGrid.vue', 0, 1],
    'services heading' => ['pages/Services/Index.vue', 2, 0],
    'service package heading' => ['pages/Services/Audience.vue', 2, 0],
    'service page heading' => ['pages/Services/Show.vue', 2, 0],
]);

test('staggered reveals step about 120 ms apart and stop growing after six items', function () {
    $source = (string) file_get_contents(resource_path('js/lib/reveal.ts'));

    expect($source)
        ->toContain('const STAGGER_STEP = 120;')
        ->toContain('const STAGGER_LIMIT = 6;')
        ->toContain('Math.min(Math.max(0, index), STAGGER_LIMIT - 1) * STAGGER_STEP');
});
