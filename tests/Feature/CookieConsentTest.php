<?php

use Inertia\Testing\AssertableInertia as Assert;

test('no google tag is shared when analytics is not configured', function (?string $tagId) {
    config(['services.google_tag.id' => $tagId]);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('googleTagId', null));
})->with([
    'not set' => [null],
    'empty' => [''],
    'invalid' => ['GT-123"><script>'],
]);

test('the google tag id is shared when analytics is configured', function (string $tagId) {
    config(['services.google_tag.id' => $tagId]);

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('googleTagId', 'GT-W6KMGW7'));
})->with([
    'uppercase' => ['GT-W6KMGW7'],
    'lowercase with spaces' => [' gt-w6kmgw7 '],
]);

test('no google tag script is in the html before consent', function (?string $tagId) {
    config(['services.google_tag.id' => $tagId]);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('googletagmanager.com', false)
        ->assertDontSee('gtag(', false);
})->with([
    'analytics configured' => ['GT-W6KMGW7'],
    'analytics not configured' => [null],
]);

test('the banner only renders and loads the tag when a tag is configured and consent is given', function () {
    $bannerSource = file_get_contents(resource_path('js/components/CookieConsentBanner.vue'));
    $consentSource = file_get_contents(resource_path('js/composables/useCookieConsent.ts'));
    $layoutSource = file_get_contents(resource_path('js/layouts/PublicLayout.vue'));

    expect($bannerSource)
        ->toContain('v-if="googleTagId && isBannerOpen"')
        ->toContain('Accepteren')
        ->toContain('Weigeren')
        ->and($consentSource)
        ->toMatch("/if \\(consent\\.value === 'granted'\\) \\{\\s+loadGoogleTag\\(tagId\\);/")
        ->and(substr_count($consentSource, 'loadGoogleTag('))->toBe(3)
        ->and($layoutSource)
        ->toContain('<CookieConsentBanner />')
        ->toContain('v-if="page.props.googleTagId"')
        ->toContain('Cookie-instellingen');
});
