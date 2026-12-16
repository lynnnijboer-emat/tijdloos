<?php

use App\Models\Project;
use App\Models\ProjectComparison;
use App\Models\ProjectImage;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('a published project renders with its images in order', function () {
    $project = Project::factory()->create([
        'title' => 'Verbouwing Oldenzaal',
        'slug' => 'verbouwing-oldenzaal',
        'content' => '<p>Meer ruimte &amp; sfeer.</p>',
        'cover_image_path' => 'wordpress/cover.jpg',
    ]);

    ProjectImage::factory()->for($project)->create(['path' => 'wordpress/c.jpg', 'alt' => 'Badkamer', 'sort_order' => 3]);
    ProjectImage::factory()->for($project)->create(['path' => 'wordpress/a.jpg', 'alt' => 'Woonkamer', 'sort_order' => 1]);
    ProjectImage::factory()->for($project)->create(['path' => 'wordpress/b.jpg', 'alt' => null, 'sort_order' => 2]);

    $this->get(route('portfolio.show', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio/Show')
            ->where('project.title', 'Verbouwing Oldenzaal')
            ->where('project.slug', 'verbouwing-oldenzaal')
            ->where('project.content', '<p>Meer ruimte &amp; sfeer.</p>')
            ->where('project.coverImageUrl', Storage::disk('public')->url('wordpress/cover.jpg'))
            ->has('project.images', 3)
            ->where('project.images.0.url', Storage::disk('public')->url('wordpress/a.jpg'))
            ->where('project.images.0.alt', 'Woonkamer')
            ->where('project.images.1.url', Storage::disk('public')->url('wordpress/b.jpg'))
            ->where('project.images.1.alt', '')
            ->where('project.images.2.url', Storage::disk('public')->url('wordpress/c.jpg'))
            ->where('project.images.2.alt', 'Badkamer')
        );
});

test('the project content is stripped of scripts and event handlers', function () {
    $project = Project::factory()->create([
        'content' => '<p onclick="alert(1)">Tekst</p><script>alert(2)</script>'
            .'<a href="javascript:alert(3)">link</a><img src="/a.jpg" onerror="alert(4)" alt="Foto">',
    ]);

    $this->get(route('portfolio.show', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('project.content', '<p>Tekst</p><a>link</a><img src="/a.jpg" alt="Foto">')
        );
});

test('a project without published date returns 404', function () {
    $project = Project::factory()->create(['published_at' => null]);

    $this->get(route('portfolio.show', $project))->assertNotFound();
});

test('a project published in the future returns 404', function () {
    $project = Project::factory()->create(['published_at' => now()->addDay()]);

    $this->get(route('portfolio.show', $project))->assertNotFound();
});

test('an unknown slug returns 404', function () {
    $this->get('/portfolio/bestaat-niet')->assertNotFound();
});

test('a project page passes its before/after pairs in order', function () {
    $project = Project::factory()->create();

    ProjectComparison::factory()->for($project)->create([
        'before_path' => 'projects/comparisons/keuken-voor.jpg',
        'after_path' => 'projects/comparisons/keuken-na.jpg',
        'caption' => 'Keuken',
        'sort_order' => 2,
    ]);
    ProjectComparison::factory()->for($project)->create([
        'before_path' => 'projects/comparisons/woonkamer-voor.jpg',
        'after_path' => 'projects/comparisons/woonkamer-na.jpg',
        'caption' => null,
        'sort_order' => 1,
    ]);

    $disk = Storage::disk('public');

    $this->get(route('portfolio.show', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('project.comparisons', 2)
            ->where('project.comparisons.0.caption', null)
            ->where('project.comparisons.0.before.url', $disk->url('projects/comparisons/woonkamer-voor.jpg'))
            ->where('project.comparisons.0.after.url', $disk->url('projects/comparisons/woonkamer-na.jpg'))
            ->where('project.comparisons.1.caption', 'Keuken')
            ->where('project.comparisons.1.before.url', $disk->url('projects/comparisons/keuken-voor.jpg'))
            ->where('project.comparisons.1.after.url', $disk->url('projects/comparisons/keuken-na.jpg'))
            ->has('project.comparisons.0.before.srcset')
        );
});

test('a project without before/after pairs passes an empty list, so the block is left out', function () {
    $project = Project::factory()->create();

    $this->get(route('portfolio.show', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('project.comparisons', 0));

    expect(file_get_contents(resource_path('js/pages/Portfolio/Show.vue')))
        ->toContain('<section v-if="project.comparisons.length > 0"');
});

test('the before/after slider is a labelled range input that clips the before photo', function () {
    $source = file_get_contents(resource_path('js/components/portfolio/BeforeAfterSlider.vue'));

    expect($source)
        ->toContain('type="range"')
        ->toContain(':aria-label="label"')
        ->toContain(':aria-valuetext=')
        ->toContain('clipPath: `inset(0 ${100 - position}% 0 0)`');
});
