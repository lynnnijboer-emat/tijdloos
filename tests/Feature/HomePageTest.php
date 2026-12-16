<?php

use App\Enums\ServiceAudience;
use App\Models\Category;
use App\Models\Project;
use App\Models\Review;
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
            ->where('reviews', [])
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
            ->where('services.0', ['title' => 'Plattegrondscan', 'slug' => 'plattegrondscan', 'image_url' => null, 'image_srcset' => ''])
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
        'location' => 'Lonneker',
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
                'location' => 'Lonneker',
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

test('the homepage shows visible reviews ordered by sort order and date', function () {
    Review::factory()->create([
        'author_name' => 'Anne de Vries',
        'rating' => 5,
        'body' => 'Fijne samenwerking!',
        'reviewed_at' => '2025-03-14',
        'sort_order' => 0,
    ]);
    Review::factory()->create(['author_name' => 'Ouder', 'reviewed_at' => '2024-01-01', 'sort_order' => 1]);
    Review::factory()->create(['author_name' => 'Nieuwer', 'reviewed_at' => '2025-01-01', 'sort_order' => 1]);
    Review::factory()->hidden()->create(['author_name' => 'Verborgen', 'sort_order' => 0]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('reviews', 3)
            ->where('reviews.0', [
                'author_name' => 'Anne de Vries',
                'rating' => 5,
                'body' => 'Fijne samenwerking!',
                'reviewed_at' => '2025-03-14',
            ])
            ->where('reviews.1.author_name', 'Nieuwer')
            ->where('reviews.2.author_name', 'Ouder')
        );
});

test('the homepage shows at most six reviews', function () {
    Review::factory()->count(8)->create();

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->has('reviews', 6));
});

test('the homepage passes no reviews when none are visible', function () {
    Review::factory()->hidden()->count(2)->create();

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('reviews', []));
});

test('the homepage passes the configured google review url', function () {
    config(['services.google_reviews.write_review_url' => 'https://g.page/r/example/review']);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('writeReviewUrl', 'https://g.page/r/example/review')
        );
});

test('the homepage hides the review button when no google review url is configured', function (?string $url) {
    config(['services.google_reviews.write_review_url' => $url]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('writeReviewUrl', null));
})->with([null, '']);

test('the homepage passes the maximum review rating', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('maxReviewRating', Review::MaxRating));
});

test('the google review url defaults to the existing review page', function () {
    expect(config('services.google_reviews.write_review_url'))
        ->toBe('https://g.page/r/Camgmzkh_NnAEAE/review');
});

test('the homepage hero plays the Vimeo video in the background, muted and without tracking', function () {
    $home = file_get_contents(resource_path('js/pages/Home.vue'));

    expect($home)
        ->toContain('https://player.vimeo.com/video/1069875240?h=7136761ce3&background=1&autoplay=1&loop=1&muted=1&autopause=0&dnt=1')
        ->toContain('<iframe v-if="!isHeroVideoPaused" :src="heroVideoUrl"')
        ->toContain('motion-reduce:hidden')
        ->toContain('src="/images/home/hero.jpg"');
});

test('the homepage hero video can be paused and played again with an accessible button', function () {
    $home = file_get_contents(resource_path('js/pages/Home.vue'));

    expect($home)
        ->toContain('const isHeroVideoPaused = ref(false);')
        ->toContain('@click="isHeroVideoPaused = !isHeroVideoPaused"')
        ->toContain(":aria-label=\"isHeroVideoPaused ? 'Video afspelen' : 'Video pauzeren'\"")
        ->toContain('focus-visible:ring-2 focus-visible:ring-white')
        ->toContain('<button type="button" class="pointer-events-auto');
});

test('the homepage contact call-to-action does not repeat the intro text', function () {
    $home = file_get_contents(resource_path('js/pages/Home.vue'));

    expect(substr_count($home, 'Met een combinatie van creativiteit en functionaliteit'))->toBe(1);
});
