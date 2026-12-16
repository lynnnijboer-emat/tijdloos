<?php

use Inertia\Testing\AssertableInertia as Assert;

test('each static page renders its Inertia component', function (string $routeName, string $path, string $component) {
    expect(route($routeName, absolute: false))->toBe($path);

    $this->get(route($routeName))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    'over mij' => ['pages.about', '/over-mij', 'Pages/About'],
    'particulier' => ['pages.individuals', '/particulier', 'Pages/Individuals'],
    'zakelijk' => ['pages.business', '/zakelijk', 'Pages/Business'],
    'werkwijze particulier' => ['pages.process.individuals', '/werkwijze-particulier', 'Pages/ProcessIndividuals'],
    'werkwijze zakelijk' => ['pages.process.business', '/werkwijze-zakelijk', 'Pages/ProcessBusiness'],
]);

test('both process pages render their steps with the shared step component', function (string $component, int $stepCount) {
    $pageSource = file_get_contents(resource_path("js/pages/{$component}.vue"));

    expect($pageSource)
        ->toContain("import ProcessSteps from '@/components/pages/ProcessSteps.vue'")
        ->toContain('<ProcessSteps :steps="steps" />')
        ->and(substr_count($pageSource, "title: '"))->toBe($stepCount);
})->with([
    'particulier' => ['Pages/ProcessIndividuals', 4],
    'zakelijk' => ['Pages/ProcessBusiness', 5],
]);

test('every photo used on the static pages exists in the public folder', function () {
    $images = collect(glob(resource_path('js/pages/Pages/*.vue')) ?: [])
        ->flatMap(function (string $file): array {
            preg_match_all('#/images/pages/[\w.-]+#', (string) file_get_contents($file), $matches);

            return $matches[0];
        })
        ->unique();

    expect($images)->not->toBeEmpty();

    $images->each(fn (string $image) => expect(public_path($image))->toBeFile());
});

/**
 * The text of the first <p> inside the PageHero of a page source.
 */
function pageHeroIntro(string $source): string
{
    preg_match('#<PageHero[^>]*>\s*<p>(.*?)</p>#s', $source, $matches);

    return $matches[1] ?? '';
}

test('the particulier hero and first section do not open with the same sentence', function () {
    $source = file_get_contents(resource_path('js/pages/Pages/Individuals.vue'));

    expect(substr_count($source, 'Sta je op het punt om te verhuizen'))->toBe(1);
});

test('the process pages each have their own intro', function () {
    $individuals = pageHeroIntro(file_get_contents(resource_path('js/pages/Pages/ProcessIndividuals.vue')));
    $business = pageHeroIntro(file_get_contents(resource_path('js/pages/Pages/ProcessBusiness.vue')));

    expect($individuals)->not->toBe('')
        ->and($business)->not->toBe('')
        ->and($individuals)->not->toBe($business)
        ->and($individuals)->toContain('woning')
        ->and($business)->toContain('kantoor');
});
