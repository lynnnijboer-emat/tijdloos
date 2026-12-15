<?php

namespace App\Services;

use GdImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Creates downscaled WebP copies of images on the public disk for use in `srcset`.
 *
 * The variants of `wordpress/2024/05/keuken.jpg` live in `variants/wordpress/2024/05/keuken.jpg/{width}.webp`.
 * Originals are kept, and images are never upscaled: a target width wider than the original becomes a
 * variant at the original width.
 */
class ImageVariants
{
    /**
     * Target widths in pixels.
     *
     * @var list<int>
     */
    public const array WIDTHS = [480, 960, 1600];

    public const string DIRECTORY = 'variants';

    private const int QUALITY = 80;

    /**
     * Image types GD can read and that are worth resizing.
     *
     * @var list<int>
     */
    private const array SUPPORTED_TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP];

    public function __construct(private readonly string $disk = 'public') {}

    /**
     * Generate the missing variants of an image and return the widths it has afterwards.
     *
     * Returns an empty list when the file is missing or is not a supported image.
     * With `$force`, existing variants are regenerated and stale ones removed.
     *
     * @return list<int>
     */
    public function generate(string $path, bool $force = false): array
    {
        $filesystem = $this->filesystem();

        if (! $filesystem->exists($path)) {
            return [];
        }

        $contents = $filesystem->get($path);
        $size = $contents === null ? false : @getimagesizefromstring($contents);

        if ($contents === null || $size === false || ! in_array($size[2], self::SUPPORTED_TYPES, true)) {
            return [];
        }

        $orientation = $size[2] === IMAGETYPE_JPEG ? $this->exifOrientation($contents) : 1;
        $originalWidth = $orientation >= 5 ? $size[1] : $size[0];
        $targetWidths = $this->targetWidths($originalWidth);
        $existingWidths = $force ? [] : $this->widths($path);
        $missingWidths = array_values(array_diff($targetWidths, $existingWidths));

        if ($missingWidths === []) {
            return $targetWidths;
        }

        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            return [];
        }

        if ($force) {
            $filesystem->deleteDirectory($this->directory($path));
        }

        $image = $this->orient($image, $orientation);

        foreach ($missingWidths as $width) {
            $filesystem->put($this->variantPath($path, $width), $this->encode($this->resize($image, $width)));
        }

        return $targetWidths;
    }

    /**
     * Widths of the variants that exist for an image, smallest first.
     *
     * @return list<int>
     */
    public function widths(string $path): array
    {
        return array_keys($this->variantFiles($path));
    }

    /**
     * The `srcset` attribute value for an image, or an empty string when it has no variants.
     */
    public function srcset(?string $path): string
    {
        if ($path === null || $path === '') {
            return '';
        }

        $filesystem = $this->filesystem();
        $candidates = [];

        foreach ($this->variantFiles($path) as $width => $file) {
            $candidates[] = $filesystem->url($this->encodePath($file))." {$width}w";
        }

        return implode(', ', $candidates);
    }

    /**
     * Disk path of the variant of an image at the given width.
     */
    public function variantPath(string $path, int $width): string
    {
        return $this->directory($path)."/{$width}.".$this->extension();
    }

    /**
     * Directory holding all variants of an image.
     */
    public function directory(string $path): string
    {
        return self::DIRECTORY.'/'.ltrim($path, '/');
    }

    /**
     * Variant files of an image keyed by width, smallest first.
     *
     * @return array<int, string>
     */
    private function variantFiles(string $path): array
    {
        $files = [];

        foreach ($this->filesystem()->files($this->directory($path)) as $file) {
            if (preg_match('/^(\d+)\.(webp|jpg)$/', basename($file), $matches) === 1) {
                $files[(int) $matches[1]] = $file;
            }
        }

        ksort($files);

        return $files;
    }

    /**
     * Percent-encode each path segment, so spaces and commas cannot break a `srcset` value.
     */
    private function encodePath(string $path): string
    {
        return implode('/', array_map(rawurlencode(...), explode('/', $path)));
    }

    /**
     * @return list<positive-int>
     */
    private function targetWidths(int $originalWidth): array
    {
        $widths = array_map(fn (int $width): int => min($width, $originalWidth), self::WIDTHS);

        return array_values(array_unique(array_filter($widths, fn (int $width): bool => $width > 0)));
    }

    /**
     * @param  positive-int  $width
     */
    private function resize(GdImage $image, int $width): GdImage
    {
        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);
        $height = max(1, (int) round($sourceHeight * $width / $sourceWidth));

        $resized = imagecreatetruecolor($width, $height);

        if ($resized === false) {
            return $image;
        }

        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagefill($resized, 0, 0, (int) imagecolorallocatealpha($resized, 255, 255, 255, 127));
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight);

        return $resized;
    }

    private function encode(GdImage $image): string
    {
        ob_start();

        if ($this->supportsWebp()) {
            imagewebp($image, null, self::QUALITY);
        } else {
            imagejpeg($image, null, self::QUALITY);
        }

        return (string) ob_get_clean();
    }

    private function extension(): string
    {
        return $this->supportsWebp() ? 'webp' : 'jpg';
    }

    private function supportsWebp(): bool
    {
        return function_exists('imagewebp') && (imagetypes() & IMG_WEBP) !== 0;
    }

    /**
     * EXIF orientation (1–8) of JPEG data, 1 when unknown.
     */
    private function exifOrientation(string $contents): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }

        $stream = fopen('php://memory', 'r+b');

        if ($stream === false) {
            return 1;
        }

        fwrite($stream, $contents);
        rewind($stream);
        $exif = @exif_read_data($stream);
        fclose($stream);

        $orientation = is_array($exif) ? ($exif['Orientation'] ?? 1) : 1;

        return is_int($orientation) && $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
    }

    /**
     * Rotate and flip an image so it displays upright, as browsers do for the original.
     */
    private function orient(GdImage $image, int $orientation): GdImage
    {
        $angle = match ($orientation) {
            3, 4 => 180,
            5, 6 => 270,
            7, 8 => 90,
            default => 0,
        };

        if ($angle !== 0) {
            $rotated = imagerotate($image, $angle, 0);
            $image = $rotated === false ? $image : $rotated;
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }

    private function filesystem(): Filesystem
    {
        return Storage::disk($this->disk);
    }
}
