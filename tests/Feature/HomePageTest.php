<?php

use App\Enums\ServiceAudience;
use App\Models\Category;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('the homepage renders the home component', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->where('services', [])
            ->where('projects', [])
        );
});

test('the homepage lists private services ordered by sort order', function () {
    Service::factory()->create(['title' => 'Afstylen', 'slug' => 'afstylen', 'sort_order' => 3]);
    Service::factory()->create(['title' => 'Plattegrondscan', 'slug' => 'plattegrondscan', 'sort_order' => 1]);
    Service::factory()->create(['title' => 'Advies aan huis', 'slug' => 'advies-aan-huis', 'sort_order' => 2]);
    Service::factory()->create([
        'title' => 'Zakelijk ontwerp',
        'slug' => 'zakelijk-ontwerp',
        'audience' => ServiceAudience::Business,
        'sort_order' => 0,
    ]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('services', 3)
            ->where('services.0', ['title' => 'Plattegrondscan', 'slug' => 'plattegrondscan'])
            ->where('services.1.slug', 'advies-aan-huis')
            ->where('services.2.slug', 'afstylen')
        );
});

test('the homepage shows the six newest published projects with categories', function () {
    Storage::fake('public');

    $category = Category::factory()->create(['name' => 'Particulier', 'slug' => 'particulier']);

    $newest = Project::factory()->create([
        'title' => 'Keukenontwerp Lonneker',
        'slug' => 'keukenontwerp-lonneker',
        'cover_image_path' => 'wordpress/keuken.jpg',
        'published_at' => now()->subHour(),
    ]);
    $newest->categories()->attach($category);

    Project::factory()->count(6)->sequence(
        fn ($sequence) => ['published_at' => now()->subDays($sequence->index + 2)],
    )->create();

    $oldest = Project::factory()->create(['published_at' => now()->subYear()]);
    $draft = Project::factory()->create(['published_at' => null]);
    $scheduled = Project::factory()->create(['published_at' => now()->addWeek()]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('projects', 6)
            ->where('projects.0', [
                'title' => 'Keukenontwerp Lonneker',
                'slug' => 'keukenontwerp-lonneker',
                'cover_image_url' => Storage::disk('public')->url('wordpress/keuken.jpg'),
                'cover_image_srcset' => '',
                'categories' => [['name' => 'Particulier', 'slug' => 'particulier']],
            ])
            ->where('projects.1.cover_image_url', null)
            ->where('projects.1.categories', [])
            ->where('projects', fn ($projects) => collect($projects)
                ->pluck('slug')
                ->intersect([$oldest->slug, $draft->slug, $scheduled->slug])
                ->isEmpty())
        );
});

test('the homepage loads project categories without n+1 queries', function () {
    Project::factory()
        ->count(6)
        ->hasAttached(Category::factory()->count(2))
        ->create();

    DB::enableQueryLog();

    $this->get(route('home'))->assertOk();

    $projectQueries = collect(DB::getQueryLog())
        ->filter(fn (array $query) => str_contains($query['query'], 'categories'));

    expect($projectQueries)->toHaveCount(1);
});
