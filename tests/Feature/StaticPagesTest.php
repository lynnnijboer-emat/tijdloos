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
