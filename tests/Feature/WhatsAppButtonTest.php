<?php

use Inertia\Testing\AssertableInertia as Assert;

test('the whatsapp link is shared with a prefilled message when a number is configured', function () {
    config([
        'services.whatsapp.number' => '+31 6 1234 5678',
        'services.whatsapp.message' => 'Hey! Wat leuk & welkom?',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('whatsappUrl', 'https://wa.me/31612345678?text=Hey%21%20Wat%20leuk%20%26%20welkom%3F'));
});

test('the whatsapp link has no text parameter without a message', function () {
    config([
        'services.whatsapp.number' => '31612345678',
        'services.whatsapp.message' => '',
    ]);

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('whatsappUrl', 'https://wa.me/31612345678'));
});

test('the whatsapp button is hidden when no number is configured', function (?string $number) {
    config(['services.whatsapp.number' => $number]);

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('whatsappUrl', null));
})->with([
    'not set' => [null],
    'empty' => [''],
    'no digits' => ['geen nummer'],
]);

test('the international 00 prefix is removed from the whatsapp number', function () {
    config([
        'services.whatsapp.number' => '0031 6 1234 5678',
        'services.whatsapp.message' => '',
    ]);

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('whatsappUrl', 'https://wa.me/31612345678'));
});

test('the public layout renders the whatsapp button only when a link is shared', function () {
    $buttonSource = file_get_contents(resource_path('js/components/WhatsAppButton.vue'));
    $layoutSource = file_get_contents(resource_path('js/layouts/PublicLayout.vue'));

    expect($buttonSource)
        ->toContain('v-if="whatsappUrl && hasMounted"')
        ->toContain('aria-label=')
        ->toContain('focus-visible:ring')
        ->and($layoutSource)->toContain('<WhatsAppButton />');
});

test('the whatsapp number is not committed to the example environment file', function () {
    expect(file_get_contents(base_path('.env.example')))
        ->toMatch('/^WHATSAPP_NUMBER=$/m');
});
