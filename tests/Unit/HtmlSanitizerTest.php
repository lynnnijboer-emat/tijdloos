<?php

use App\Services\HtmlSanitizer;

test('it sanitizes html', function (?string $input, string $expected) {
    expect((new HtmlSanitizer)->sanitize($input))->toBe($expected);
})->with([
    'null input' => [null, ''],
    'whitespace input' => ['   ', ''],
    'allowed markup is kept' => ['<p>Ik <strong>kom</strong> <em>langs</em></p><ul><li>Een</li></ul>', '<p>Ik <strong>kom</strong> <em>langs</em></p><ul><li>Een</li></ul>'],
    'attributes are stripped' => ['<p class="x" style="color:red" onclick="alert(1)">Tekst</p>', '<p>Tekst</p>'],
    'script and style are dropped with contents' => ['<p>Tekst</p><script>alert(1)</script><style>p{}</style>', '<p>Tekst</p>'],
    'comments are dropped' => ['<p>Tekst<!-- verborgen --></p>', '<p>Tekst</p>'],
    'javascript href is dropped' => ['<a href="javascript:alert(1)">x</a>', '<a>x</a>'],
    'entity encoded javascript href is dropped' => ['<a href="&#106;avascript:alert(1)">x</a>', '<a>x</a>'],
    'safe hrefs are kept' => ['<a href="https://tijdloosthuis.nl">a</a> <a href="/contact">b</a> <a href="mailto:info@example.com">c</a>', '<a href="https://tijdloosthuis.nl">a</a> <a href="/contact">b</a> <a href="mailto:info@example.com">c</a>'],
    'disallowed inline elements are unwrapped' => ['<p>Een <font color="red">rode</font> tekst</p>', '<p>Een rode tekst</p>'],
    'disallowed element nested in allowed element' => ['<ul><li><div><script>x</script>Item</div></li></ul>', '<ul><li> Item </li></ul>'],
    'unwrapped block elements keep words apart' => ['<div>Een</div><div>Twee</div>', 'Een  Twee'],
    'h1 is unwrapped with separation' => ['<h1>Titel</h1><p>Tekst</p>', 'Titel <p>Tekst</p>'],
    'non-ascii text is preserved' => ['<p>Café ✓</p>', '<p>Café ✓</p>'],
]);
