<?php

use Inertia\Testing\AssertableInertia as Assert;

test('the privacy page renders in the public layout', function () {
    expect(route('privacy', absolute: false))->toBe('/privacy');

    $this->get('/privacy')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Privacy'));

    expect(file_get_contents(resource_path('js/pages/Privacy.vue')))
        ->toContain("import PublicLayout from '@/layouts/PublicLayout.vue'")
        ->toContain('<PublicLayout')
        ->toContain('Concept');
});

test('the footer links to the privacy page', function () {
    expect(file_get_contents(resource_path('js/layouts/PublicLayout.vue')))
        ->toContain("{ title: 'Privacyverklaring', href: privacy() }");
});
