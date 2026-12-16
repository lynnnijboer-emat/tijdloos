<?php

use App\Enums\ServiceAudience;
use App\Models\Category;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    config()->set('services.wordpress.url', 'https://wp.test');
    config()->set('services.wordpress.uploads_path', null);

    $projectHtml = '<div data-elementor-type="single-page" data-elementor-id="1">'
        .'<div data-widget_type="text-editor.default"><div class="elementor-widget-container"><p>Een warm interieur.</p></div></div>'
        .'<div data-widget_type="image.default"><div class="elementor-widget-container"><img class="wp-image-11" src="/a.jpg" alt="Keuken"></div></div>'
        .'</div>';

    $serviceHtml = '<div data-elementor-type="single-page" data-elementor-id="2">'
        .'<div data-widget_type="text-editor.default"><div class="elementor-widget-container"><p>Twee uur advies.</p></div></div>'
        .'<div data-widget_type="heading.default"><h3>Eigenschappen</h3></div>'
        .'<div data-widget_type="icon-list.default"><span class="elementor-icon-list-text">Kleuradvies</span></div>'
        .'<div data-widget_type="heading.default"><h2>Hoe werkt het?</h2></div>'
        .'<div data-widget_type="text-editor.default"><div class="elementor-widget-container"><p>Ik kom bij je langs.</p></div></div>'
        .'<div data-widget_type="price-table.default"><div class="elementor-widget-container">'
        .'<h3 class="elementor-price-table__heading">Advies op kantoor</h3>'
        .'<span class="elementor-price-table__subheading">Twee uur</span>'
        .'<span class="elementor-price-table__integer-part">195</span>'
        .'<ul class="elementor-price-table__features-list"><li><span>Inclusief verslag</span></li></ul>'
        .'</div></div>'
        .'</div>';

    $this->portfolioOverview = Http::response('<div data-elementor-type="loop-item"><a class="elementor-cta" href="https://wp.test/keukenontwerp-lonneker/">'
        .'<h2 class="elementor-cta__title">Keuken</h2><span class="elementor-cta__description">Lonneker</span></a></div>');

    Http::fake([
        'wp.test/wp-json/wp/v2/categories*' => Http::response([
            ['id' => 1, 'name' => 'Uncategorized', 'slug' => 'uncategorized'],
            ['id' => 8, 'name' => 'Keukenontwerp', 'slug' => 'keukenontwerp'],
        ], headers: ['X-WP-TotalPages' => '1']),
        'wp.test/wp-json/wp/v2/posts*' => Http::response([[
            'id' => 4188,
            'slug' => 'keukenontwerp-lonneker',
            'link' => 'https://wp.test/keukenontwerp-lonneker/',
            'title' => ['rendered' => 'Keuken &#8211; Lonneker'],
            'date_gmt' => '2026-05-19T10:00:00',
            'categories' => [8],
            'featured_media' => 10,
        ]], headers: ['X-WP-TotalPages' => '1']),
        'wp.test/wp-json/wp/v2/pakket*' => Http::response([
            ['id' => 28, 'slug' => 'particulier'],
            ['id' => 29, 'slug' => 'zakelijk'],
        ], headers: ['X-WP-TotalPages' => '1']),
        'wp.test/wp-json/wp/v2/dienst*' => Http::response([[
            'id' => 4341,
            'slug' => 'advies-op-kantoor',
            'link' => 'https://wp.test/dienst/advies-op-kantoor/',
            'title' => ['rendered' => 'Advies op kantoor'],
            'pakket' => [29],
            'featured_media' => 0,
        ]], headers: ['X-WP-TotalPages' => '1']),
        'wp.test/wp-json/wp/v2/media/10*' => Http::response(['source_url' => 'https://wp.test/wp-content/uploads/2026/05/cover.jpg', 'alt_text' => 'Cover']),
        'wp.test/wp-json/wp/v2/media/11*' => Http::response(['source_url' => 'https://wp.test/wp-content/uploads/2026/05/keuken.jpg', 'alt_text' => '']),
        'wp.test/wp-content/uploads/*' => Http::response('image-bytes'),
        'wp.test/keukenontwerp-lonneker/' => Http::response($projectHtml),
        'wp.test/portfolio/' => fn () => $this->portfolioOverview,
        'wp.test/dienst/advies-op-kantoor/' => Http::response($serviceHtml),
    ]);
});

test('it imports categories, projects with images and services', function () {
    $this->artisan('wordpress:import')->assertSuccessful();

    expect(Category::query()->pluck('slug')->all())->toBe(['keukenontwerp']);

    $project = Project::query()->with(['categories', 'images'])->sole();
    expect($project->wordpress_id)->toBe(4188)
        ->and($project->title)->toBe('Keuken – Lonneker')
        ->and($project->location)->toBe('Lonneker')
        ->and($project->content)->toBe('<p>Een warm interieur.</p>')
        ->and($project->published_at?->toDateString())->toBe('2026-05-19')
        ->and($project->cover_image_path)->toBe('wordpress/2026/05/cover.jpg')
        ->and($project->categories->pluck('slug')->all())->toBe(['keukenontwerp'])
        ->and($project->images)->toHaveCount(1)
        ->and($project->images[0]->path)->toBe('wordpress/2026/05/keuken.jpg')
        ->and($project->images[0]->alt)->toBe('Keuken');

    Storage::disk('public')->assertExists(['wordpress/2026/05/cover.jpg', 'wordpress/2026/05/keuken.jpg']);

    $service = Service::query()->sole();
    expect($service->audience)->toBe(ServiceAudience::Business)
        ->and($service->description)->toBe('<p>Twee uur advies.</p>')
        ->and($service->features)->toBe(['Kleuradvies'])
        ->and($service->expectations)->toBe([])
        ->and($service->details_heading)->toBe('Hoe werkt het?')
        ->and($service->details)->toBe('<p>Ik kom bij je langs.</p>')
        ->and($service->price_title)->toBe('Advies op kantoor')
        ->and($service->price_subtitle)->toBe('Twee uur')
        ->and($service->price)->toBe('195.00')
        ->and($service->price_features)->toBe(['Inclusief verslag']);
});

test('running the import twice updates records instead of duplicating them', function () {
    $this->artisan('wordpress:import')->assertSuccessful();
    $this->artisan('wordpress:import')->assertSuccessful();

    expect(Project::query()->count())->toBe(1)
        ->and(Service::query()->count())->toBe(1)
        ->and(Project::query()->sole()->images()->count())->toBe(1);
});

test('it copies media from a local uploads folder instead of downloading it', function () {
    $uploads = sys_get_temp_dir().'/wp-uploads-'.uniqid();
    mkdir($uploads.'/2026/05', recursive: true);
    file_put_contents($uploads.'/2026/05/cover.jpg', 'local-cover');
    file_put_contents($uploads.'/2026/05/keuken.jpg', 'local-keuken');

    $this->artisan('wordpress:import', ['--uploads' => $uploads])->assertSuccessful();

    expect(Storage::disk('public')->get('wordpress/2026/05/cover.jpg'))->toBe('local-cover');
    Http::assertNotSent(fn ($request) => str_contains($request->url(), '/wp-content/uploads/'));

    File::deleteDirectory($uploads);
});

test('it skips images when importing without media', function () {
    $this->artisan('wordpress:import', ['--without-media' => true])->assertSuccessful();

    expect(Project::query()->sole()->cover_image_path)->toBeNull();
    Http::assertNotSent(fn ($request) => str_contains($request->url(), '/media/'));
});

test('it fails when the uploads folder does not exist', function () {
    $this->artisan('wordpress:import', ['--uploads' => '/niet/bestaand'])->assertFailed();
});

test('a missing portfolio overview leaves the project places empty instead of failing the import', function () {
    $this->portfolioOverview = Http::response('', 500);

    $this->artisan('wordpress:import', ['--without-media' => true])->assertSuccessful();

    expect(Project::query()->sole()->location)->toBeNull();
});
