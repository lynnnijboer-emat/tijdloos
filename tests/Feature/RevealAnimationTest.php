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

test('the headings, steps and card grids of the live site fade in', function (string $file, array $expectedReveals) {
    $source = (string) file_get_contents(resource_path("js/{$file}"));

    foreach ($expectedReveals as $reveal) {
        expect($source)->toContain($reveal);
    }
})->with([
    'home section headings' => ['pages/Home.vue', [
        'v-reveal="{ fade: true }" class="font-script text-3xl text-brand">Over mij</p>',
        'v-reveal="{ fade: true }" class="font-script text-3xl text-brand">diensten</p>',
        'v-reveal="{ fade: true }" class="font-script text-3xl text-brand">recensies</p>',
        'v-reveal="{ fade: true }" class="font-display text-3xl sm:text-4xl">Neem die stap!</h2>',
    ]],
    'home cards and reviews' => ['pages/Home.vue', [
        ':key="service.slug" v-reveal="{ delay: revealStagger(index), fade: true }"',
        ':key="index" v-reveal="{ delay: revealStagger(index), fade: true }"',
    ]],
    'page hero heading' => ['components/pages/PageHero.vue', ['<h1 v-reveal="{ fade: true }"']],
    'image and text heading' => ['components/pages/ImageTextSection.vue', ['v-reveal="{ fade: true }"', 'v-reveal="{ delay: 120, fade: true }"']],
    'process steps' => ['components/pages/ProcessSteps.vue', ['v-reveal="{ delay: revealStagger(index), fade: true }"']],
    'portfolio grid' => ['pages/Portfolio/Index.vue', [':key="project.id" v-reveal="{ delay: revealStagger(index), fade: true }"']],
    'service card grid' => ['components/services/ServiceCardGrid.vue', ['v-reveal="{ delay: revealStagger(index), fade: true }"']],
    'service page heading' => ['pages/Services/Show.vue', ['<h1 v-reveal="{ fade: true }"']],
]);

test('staggered reveals step about 120 ms apart and stop growing after six items', function () {
    $source = (string) file_get_contents(resource_path('js/lib/reveal.ts'));

    expect($source)
        ->toContain('const STAGGER_STEP = 120;')
        ->toContain('const STAGGER_LIMIT = 6;')
        ->toContain('Math.min(Math.max(0, index), STAGGER_LIMIT - 1) * STAGGER_STEP');
});
