<?php

use App\Models\Project;
use App\Models\Region;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('a published region renders its heading, intro and matching projects', function () {
    $region = Region::factory()->create([
        'name' => 'Oldenzaal',
        'slug' => 'oldenzaal',
        'intro' => '<p>Ontwerp &amp; styling in Oldenzaal.</p><script>alert(1)</script>',
    ]);

    $older = Project::factory()->create([
        'title' => 'Woning Oldenzaal',
        'location' => 'oldenzaal ',
        'published_at' => now()->subMonth(),
        'cover_image_path' => 'projects/woning.jpg',
    ]);
    $newer = Project::factory()->create([
        'title' => 'Keuken Oldenzaal',
        'location' => 'Oldenzaal',
        'published_at' => now()->subDay(),
    ]);
    Project::factory()->create(['location' => 'Losser']);
    Project::factory()->create(['location' => null]);
    Project::factory()->create(['location' => 'Oldenzaal', 'published_at' => null]);
    Project::factory()->create(['location' => 'Oldenzaal', 'published_at' => now()->addWeek()]);

    $this->get('/interieurontwerp/oldenzaal')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Regions/Show')
            ->where('region.name', 'Oldenzaal')
            ->where('region.heading', 'Interieurontwerp in Oldenzaal')
            ->where('region.title', 'Interieurontwerp in Oldenzaal')
            ->where('region.intro', '<p>Ontwerp &amp; styling in Oldenzaal.</p>')
            ->has('projects', 2)
            ->where('projects.0.id', $newer->id)
            ->where('projects.0.title', 'Keuken Oldenzaal')
            ->where('projects.1.id', $older->id)
            ->where('projects.1.cover_image_url', Storage::disk('public')->url('projects/woning.jpg'))
        );
});

test('a region page has its own seo title, description, image and canonical url', function () {
    $region = Region::factory()->create([
        'name' => 'Oldenzaal',
        'slug' => 'oldenzaal',
        'intro' => '<p>Intro over Oldenzaal.</p>',
    ]);
    Project::factory()->create(['location' => 'Oldenzaal', 'cover_image_path' => 'projects/cover.jpg']);

    $this->get(route('regions.show', $region))
        ->assertOk()
        ->assertSee('<title data-inertia>Interieurontwerp in Oldenzaal - Tijdloos Thuis</title>', false)
        ->assertSee('<meta name="description" content="Intro over Oldenzaal.">', false)
        ->assertSee('<link rel="canonical" href="'.url('/interieurontwerp/oldenzaal').'">', false)
        ->assertSee('<meta property="og:image" content="'.Storage::disk('public')->url('projects/cover.jpg').'">', false);
});

test('the seo title and description fields override the defaults', function () {
    $region = Region::factory()->create([
        'name' => 'Oldenzaal',
        'seo_title' => 'Interieurontwerper Oldenzaal',
        'seo_description' => 'Eigen omschrijving voor Google.',
    ]);

    $this->get(route('regions.show', $region))
        ->assertOk()
        ->assertSee('<title data-inertia>Interieurontwerper Oldenzaal - Tijdloos Thuis</title>', false)
        ->assertSee('<meta name="description" content="Eigen omschrijving voor Google.">', false)
        ->assertInertia(fn (Assert $page) => $page
            ->where('region.title', 'Interieurontwerper Oldenzaal')
            ->where('region.heading', 'Interieurontwerp in Oldenzaal')
        );
});

test('a region without intro or projects still renders', function () {
    $region = Region::factory()->create(['intro' => null]);

    $this->get(route('regions.show', $region))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('region.intro', '')
            ->has('projects', 0)
        );
});

test('an unpublished region returns 404', function () {
    $region = Region::factory()->unpublished()->create();

    $this->get(route('regions.show', $region))->assertNotFound();
});

test('an unknown region returns 404', function () {
    $this->get('/interieurontwerp/bestaat-niet')->assertNotFound();
});

test('an intro without text is passed as empty so no empty section renders', function () {
    $region = Region::factory()->create(['intro' => '<p></p>']);

    $this->get(route('regions.show', $region))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('region.intro', ''));
});

test('an intro with only an image is kept', function () {
    $region = Region::factory()->create(['intro' => '<p><img src="/a.jpg" alt="Woonkamer"></p>']);

    $this->get(route('regions.show', $region))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('region.intro', '<p><img src="/a.jpg" alt="Woonkamer"></p>'));
});
