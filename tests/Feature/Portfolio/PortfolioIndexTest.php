<?php

use App\Models\Category;
use App\Models\Project;
use Inertia\Testing\AssertableInertia as Assert;

test('the portfolio shows published projects newest first with cover image and categories', function () {
    $category = Category::factory()->create(['name' => 'Keukenontwerp', 'slug' => 'keukenontwerp']);

    $older = Project::factory()->create(['published_at' => now()->subDays(10)]);
    $newer = Project::factory()->create([
        'published_at' => now()->subDay(),
        'cover_image_path' => 'wordpress/keuken.jpg',
    ]);
    $newer->categories()->attach($category);

    Project::factory()->create(['published_at' => null]);
    Project::factory()->create(['published_at' => now()->addWeek()]);

    $this->get(route('portfolio.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio/Index')
            ->where('activeCategory', null)
            ->has('projects.data', 2)
            ->where('projects.data.0.slug', $newer->slug)
            ->where('projects.data.0.title', $newer->title)
            ->where('projects.data.0.cover_image_url', fn (string $url) => str_ends_with($url, '/storage/wordpress/keuken.jpg'))
            ->where('projects.data.0.categories', [['name' => 'Keukenontwerp', 'slug' => 'keukenontwerp']])
            ->where('projects.data.1.slug', $older->slug)
            ->where('projects.data.1.cover_image_url', null)
        );
});

test('the portfolio can be filtered on a category slug', function () {
    $kitchen = Category::factory()->create(['slug' => 'keukenontwerp']);
    $business = Category::factory()->create(['slug' => 'zakelijk']);

    $kitchenProject = Project::factory()->create();
    $kitchenProject->categories()->attach($kitchen);

    $businessProject = Project::factory()->create();
    $businessProject->categories()->attach($business);

    $this->get(route('portfolio.index', ['categorie' => 'keukenontwerp']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio/Index')
            ->where('activeCategory', 'keukenontwerp')
            ->has('projects.data', 1)
            ->where('projects.data.0.slug', $kitchenProject->slug)
            ->has('categories', 2)
        );
});

test('an unknown category slug falls back to all projects', function () {
    $category = Category::factory()->create();
    Project::factory()->count(2)->create()->each(
        fn (Project $project) => $project->categories()->attach($category),
    );

    $this->get(route('portfolio.index', ['categorie' => 'bestaat-niet']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeCategory', null)
            ->has('projects.data', 2)
        );
});

test('categories without published projects are not offered as filter', function () {
    $filled = Category::factory()->create(['name' => 'Particulier', 'slug' => 'particulier']);
    $onlyDrafts = Category::factory()->create(['slug' => 'buitenhuis']);
    Category::factory()->create(['slug' => 'leeg']);

    Project::factory()->create()->categories()->attach($filled);
    Project::factory()->create(['published_at' => null])->categories()->attach($onlyDrafts);

    $this->get(route('portfolio.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('categories', [['name' => 'Particulier', 'slug' => 'particulier']])
        );

    $this->get(route('portfolio.index', ['categorie' => 'buitenhuis']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeCategory', null)
            ->has('projects.data', 1)
        );
});

test('the portfolio is paginated and keeps the category filter in the page links', function () {
    $category = Category::factory()->create(['slug' => 'zakelijk']);
    Project::factory()->count(30)->create()->each(
        fn (Project $project) => $project->categories()->attach($category),
    );

    $this->get(route('portfolio.index', ['categorie' => 'zakelijk', 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('projects.data', 6)
            ->where('projects.last_page', 2)
            ->where('projects.prev_page_url', fn (string $url) => str_contains($url, 'categorie=zakelijk'))
        );
});

test('a page beyond the last page redirects to the last page and keeps the filter', function () {
    $category = Category::factory()->create(['slug' => 'zakelijk']);
    Project::factory()->count(30)->create()->each(
        fn (Project $project) => $project->categories()->attach($category),
    );

    $response = $this->get(route('portfolio.index', ['categorie' => 'zakelijk', 'page' => 9]));

    $response->assertRedirect();
    expect($response->headers->get('Location'))
        ->toContain('categorie=zakelijk')
        ->toContain('page=2');
});

test('the first page renders normally when there are no projects at all', function () {
    $this->get(route('portfolio.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('projects.data', 0)
            ->where('categories', [])
        );
});
