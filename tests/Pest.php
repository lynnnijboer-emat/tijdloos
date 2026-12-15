<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Binary contents of a real image of the given size, drawn with GD.
 */
function fakeImageContents(int $width, int $height, string $format = 'jpeg'): string
{
    $image = imagecreatetruecolor(max(1, $width), max(1, $height));
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 200, 120, 80));

    ob_start();

    match ($format) {
        'png' => imagepng($image),
        default => imagejpeg($image),
    };

    return (string) ob_get_clean();
}

/**
 * The expected srcset of an image whose variants have the given widths.
 *
 * @param  list<int>  $widths
 */
function expectedSrcset(string $path, array $widths): string
{
    return implode(', ', array_map(
        fn (int $width): string => Storage::disk('public')->url("variants/{$path}/{$width}.webp")." {$width}w",
        $widths,
    ));
}
