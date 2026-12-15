<?php

use App\Enums\ServiceAudience;
use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\Service;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');

    $disk = Storage::disk('public');
    $disk->put('projects/omslag.jpg', fakeImageContents(1000, 500));
    $disk->put('projects/gallery/foto.jpg', fakeImageContents(600, 400));
    $disk->put('services/dienst.jpg', fakeImageContents(600, 400));
});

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

test('project pages expose srcsets for the cover and gallery photos', function () {
    $project = Project::factory()->create([
        'slug' => 'woonkamer',
        'cover_image_path' => 'projects/omslag.jpg',
        'published_at' => now()->subDay(),
    ]);
    ProjectImage::factory()->for($project)->create(['path' => 'projects/gallery/foto.jpg']);

    $coverSrcset = expectedSrcset('projects/omslag.jpg', [480, 960, 1000]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('projects.0.cover_image_srcset', $coverSrcset));

    $this->get(route('portfolio.index'))
        ->assertInertia(fn (Assert $page) => $page->where('projects.data.0.cover_image_srcset', $coverSrcset));

    $this->get(route('portfolio.show', $project))
        ->assertInertia(fn (Assert $page) => $page
            ->where('project.coverImageSrcset', $coverSrcset)
            ->where('project.images.0.srcset', expectedSrcset('projects/gallery/foto.jpg', [480, 600]))
        );
});

test('service pages expose srcsets for the service images', function () {
    $service = Service::factory()->create([
        'slug' => 'advies-aan-huis',
        'audience' => ServiceAudience::Private,
        'image_path' => 'services/dienst.jpg',
    ]);
    Service::factory()->create(['audience' => ServiceAudience::Private, 'image_path' => 'services/dienst.jpg']);

    $srcset = expectedSrcset('services/dienst.jpg', [480, 600]);

    $this->get(route('services.index'))
        ->assertInertia(fn (Assert $page) => $page->where('packages.0.services.0.image_srcset', $srcset));

    $this->get(route('services.audience', ServiceAudience::Private))
        ->assertInertia(fn (Assert $page) => $page->where('services.0.image_srcset', $srcset));

    $this->get(route('services.show', $service))
        ->assertInertia(fn (Assert $page) => $page
            ->where('service.image_srcset', $srcset)
            ->where('otherServices.0.image_srcset', $srcset)
        );
});
