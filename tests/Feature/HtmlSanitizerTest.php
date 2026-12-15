<?php

use App\Services\HtmlSanitizer;

test('it returns an empty string for empty input', function (?string $html) {
    expect(app(HtmlSanitizer::class)->sanitize($html))->toBe('');
})->with([null, '', '   ']);

test('it removes active elements together with their contents', function () {
    expect(app(HtmlSanitizer::class)->sanitize('<p>Tekst</p><iframe src="https://x.test"></iframe><style>p{}</style><form><input></form>'))
        ->toBe('<p>Tekst</p>');
});

test('it only allows raster data images as image sources', function () {
    $sanitizer = app(HtmlSanitizer::class);

    expect($sanitizer->sanitize('<img src="data:image/png;base64,AA" alt="">'))
        ->toBe('<img src="data:image/png;base64,AA" alt="">')
        ->and($sanitizer->sanitize('<img src="data:image/svg+xml,<svg></svg>" alt="">'))
        ->toBe('<img alt="">')
        ->and($sanitizer->sanitize('<a href="data:image/png;base64,AA">x</a><a href="data:text/html,x">y</a>'))
        ->toBe('<a>x</a><a>y</a>')
        ->and($sanitizer->sanitize('<a href=" JaVaScRiPt:alert(1)">x</a><a href="/contact">y</a>'))
        ->toBe('<a>x</a><a href="/contact">y</a>');
});

test('it adds noopener to links opening a new tab while keeping existing rel values', function () {
    expect(app(HtmlSanitizer::class)->sanitize('<a href="https://x.test" target="_blank" rel="nofollow">x</a>'))
        ->toBe('<a href="https://x.test" target="_blank" rel="nofollow noopener noreferrer">x</a>');
});
