<?php

use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('the magazine page embeds the PDF from the public disk', function () {
    Storage::fake('public');
    Storage::disk('public')->put('magazine/tijdloos-thuis-magazine.pdf', '%PDF-1.4');

    $this->get(route('magazine'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Magazine')
            ->where('pdfUrl', Storage::disk('public')->url('magazine/tijdloos-thuis-magazine.pdf'))
        );
});

test('the magazine page shows the coming soon state when the PDF is missing', function () {
    Storage::fake('public');

    $this->get(route('magazine'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Magazine')
            ->where('pdfUrl', null)
        );
});

test('the magazine page uses the configured PDF path', function () {
    Storage::fake('public');
    Storage::disk('public')->put('magazine/editie-2.pdf', '%PDF-1.4');
    config()->set('magazine.pdf_path', 'magazine/editie-2.pdf');

    $this->get(route('magazine'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('pdfUrl', fn (string $url): bool => str_ends_with($url, '/storage/magazine/editie-2.pdf'))
        );
});

test('the magazine route resolves to /magazine', function () {
    expect(route('magazine', absolute: false))->toBe('/magazine');
});
