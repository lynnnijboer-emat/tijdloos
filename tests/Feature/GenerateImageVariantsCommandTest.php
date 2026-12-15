<?php

use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\Service;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('the command generates variants for all project and service images', function () {
    $project = Project::withoutEvents(fn () => Project::factory()->create(['cover_image_path' => 'wordpress/omslag.jpg']));
    ProjectImage::withoutEvents(fn () => ProjectImage::factory()->for($project)->create(['path' => 'wordpress/foto.jpg']));
    Service::withoutEvents(fn () => Service::factory()->create(['image_path' => 'wordpress/dienst.png']));
    Service::withoutEvents(fn () => Service::factory()->create(['image_path' => null]));

    $disk = Storage::disk('public');
    $disk->put('wordpress/omslag.jpg', fakeImageContents(1800, 90));
    $disk->put('wordpress/foto.jpg', fakeImageContents(800, 600));
    $disk->put('wordpress/dienst.png', fakeImageContents(1200, 900, 'png'));

    $this->artisan('images:generate-variants')
        ->expectsOutputToContain('Varianten genereren voor 3 afbeeldingen')
        ->expectsOutputToContain('Klaar: 3 afbeeldingen verwerkt, 0 overgeslagen.')
        ->assertSuccessful();

    $disk->assertExists('variants/wordpress/omslag.jpg/1600.webp');
    $disk->assertExists('variants/wordpress/foto.jpg/800.webp');
    $disk->assertExists('variants/wordpress/dienst.png/1200.webp');
});

test('the command reports images that are missing on disk', function () {
    Project::withoutEvents(fn () => Project::factory()->create(['cover_image_path' => 'wordpress/weg.jpg']));

    $this->artisan('images:generate-variants')
        ->expectsOutputToContain('Overgeslagen (ontbreekt of is geen afbeelding): wordpress/weg.jpg')
        ->expectsOutputToContain('Klaar: 0 afbeeldingen verwerkt, 1 overgeslagen.')
        ->assertSuccessful();
});

test('the command regenerates existing variants with --force', function () {
    Project::withoutEvents(fn () => Project::factory()->create(['cover_image_path' => 'wordpress/omslag.jpg']));

    $disk = Storage::disk('public');
    $disk->put('wordpress/omslag.jpg', fakeImageContents(600, 400));
    $disk->put('variants/wordpress/omslag.jpg/600.webp', 'verouderd');

    $this->artisan('images:generate-variants')->assertSuccessful();
    expect($disk->get('variants/wordpress/omslag.jpg/600.webp'))->toBe('verouderd');

    $this->artisan('images:generate-variants', ['--force' => true])->assertSuccessful();
    expect($disk->get('variants/wordpress/omslag.jpg/600.webp'))->not->toBe('verouderd');
});
