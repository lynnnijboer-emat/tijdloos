<?php

use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\Service;
use App\Services\ImageVariants;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('variants are generated as webp next to the original, which is kept', function () {
    Storage::disk('public')->put('wordpress/2024/05/keuken.jpg', fakeImageContents(1800, 100));

    $widths = app(ImageVariants::class)->generate('wordpress/2024/05/keuken.jpg');

    expect($widths)->toBe([480, 960, 1600]);

    $disk = Storage::disk('public');
    $disk->assertExists('wordpress/2024/05/keuken.jpg');

    foreach ([480 => 27, 960 => 53, 1600 => 89] as $width => $height) {
        $path = "variants/wordpress/2024/05/keuken.jpg/{$width}.webp";
        $disk->assertExists($path);

        $size = getimagesizefromstring((string) $disk->get($path));
        expect($size)->not->toBeFalse()
            ->and($size[0])->toBe($width)
            ->and($size[1])->toBe($height)
            ->and($size[2])->toBe(IMAGETYPE_WEBP);
    }
});

test('images are never upscaled', function () {
    Storage::disk('public')->put('services/klein.png', fakeImageContents(700, 350, 'png'));

    $widths = app(ImageVariants::class)->generate('services/klein.png');

    expect($widths)->toBe([480, 700]);

    $disk = Storage::disk('public');
    $disk->assertExists('variants/services/klein.png/480.webp');
    $disk->assertExists('variants/services/klein.png/700.webp');
    $disk->assertMissing('variants/services/klein.png/960.webp');
    $disk->assertMissing('variants/services/klein.png/1600.webp');

    $size = getimagesizefromstring((string) $disk->get('variants/services/klein.png/700.webp'));
    expect($size)->not->toBeFalse()->and($size[0])->toBe(700);
});

test('generating twice leaves existing variants untouched', function () {
    $disk = Storage::disk('public');
    $disk->put('projects/foto.jpg', fakeImageContents(1000, 800));
    $imageVariants = app(ImageVariants::class);

    $imageVariants->generate('projects/foto.jpg');
    $disk->put('variants/projects/foto.jpg/480.webp', 'bestaand');

    expect($imageVariants->generate('projects/foto.jpg'))->toBe([480, 960, 1000])
        ->and($disk->get('variants/projects/foto.jpg/480.webp'))->toBe('bestaand');
});

test('forcing regenerates existing variants', function () {
    $disk = Storage::disk('public');
    $disk->put('projects/foto.jpg', fakeImageContents(1000, 800));
    $disk->put('variants/projects/foto.jpg/480.webp', 'verouderd');
    $disk->put('variants/projects/foto.jpg/1600.webp', 'verouderd');

    app(ImageVariants::class)->generate('projects/foto.jpg', force: true);

    expect($disk->get('variants/projects/foto.jpg/480.webp'))->not->toBe('verouderd');
    $disk->assertMissing('variants/projects/foto.jpg/1600.webp');
});

test('missing files and non-images are skipped', function () {
    Storage::disk('public')->put('projects/notitie.txt', 'geen afbeelding');
    $imageVariants = app(ImageVariants::class);

    expect($imageVariants->generate('projects/bestaat-niet.jpg'))->toBe([])
        ->and($imageVariants->generate('projects/notitie.txt'))->toBe([])
        ->and(Storage::disk('public')->allFiles('variants'))->toBe([]);
});

test('the srcset lists the existing variants with their widths', function () {
    Storage::disk('public')->put('projects/foto.jpg', fakeImageContents(1000, 800));
    $imageVariants = app(ImageVariants::class);

    expect($imageVariants->srcset('projects/foto.jpg'))->toBe('')
        ->and($imageVariants->srcset(null))->toBe('');

    $imageVariants->generate('projects/foto.jpg');

    $disk = Storage::disk('public');
    expect($imageVariants->srcset('projects/foto.jpg'))->toBe(implode(', ', [
        $disk->url('variants/projects/foto.jpg/480.webp').' 480w',
        $disk->url('variants/projects/foto.jpg/960.webp').' 960w',
        $disk->url('variants/projects/foto.jpg/1000.webp').' 1000w',
    ]));
});

test('variants are generated when a project, project photo or service image is saved', function () {
    $disk = Storage::disk('public');
    $disk->put('projects/omslag.jpg', fakeImageContents(600, 400));
    $disk->put('projects/gallery/foto.jpg', fakeImageContents(600, 400));
    $disk->put('services/dienst.jpg', fakeImageContents(600, 400));
    $disk->put('projects/nieuwe-omslag.jpg', fakeImageContents(600, 400));

    $project = Project::factory()->create(['cover_image_path' => 'projects/omslag.jpg']);
    ProjectImage::factory()->for($project)->create(['path' => 'projects/gallery/foto.jpg']);
    Service::factory()->create(['image_path' => 'services/dienst.jpg']);

    $disk->assertExists('variants/projects/omslag.jpg/600.webp');
    $disk->assertExists('variants/projects/gallery/foto.jpg/600.webp');
    $disk->assertExists('variants/services/dienst.jpg/600.webp');

    $project->update(['cover_image_path' => 'projects/nieuwe-omslag.jpg']);

    $disk->assertExists('variants/projects/nieuwe-omslag.jpg/600.webp');
});
