<?php

test('the brand theme defines the shared colour and font tokens', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toContain('@theme static {')
        ->toContain('--color-brand: #6f4d2e;')
        ->toContain('--color-brand-dark: #543a23;')
        ->toContain('--color-sand: #ebe9e8;')
        ->toContain('--color-stone: #d8d8d8;')
        ->toContain('--color-ink: #242424;')
        ->toContain('--color-ink-soft: #414141;')
        ->toMatch("/--font-sans:\s*'Poppins'/")
        ->toContain("--font-display: 'Playfair Display', Futura, 'Futura Md BT', serif")
        ->toContain("--font-script: 'Kristi'");
});

test('every font referenced by the theme is served locally', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    preg_match_all("/url\('\.\.\/fonts\/([^']+)'\)/", $css, $matches);

    expect($matches[1])->not->toBeEmpty();

    foreach ($matches[1] as $fontPath) {
        expect(resource_path("fonts/{$fontPath}"))->toBeFile();
    }

    expect($css)->not->toContain('fonts.googleapis.com');
});

test('no commercial Futura font files are shipped', function () {
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(resource_path('fonts'), FilesystemIterator::SKIP_DOTS)
    );

    $futuraFiles = collect(iterator_to_array($files, false))
        ->map(fn (SplFileInfo $file): string => $file->getFilename())
        ->filter(fn (string $filename): bool => str_contains(strtolower($filename), 'futura'));

    expect($futuraFiles)->toBeEmpty();
});

test('the app shell does not load fonts from a CDN', function () {
    $template = file_get_contents(resource_path('views/app.blade.php'));

    expect($template)
        ->not->toContain('fonts.bunny.net')
        ->not->toContain('fonts.googleapis.com');
});
