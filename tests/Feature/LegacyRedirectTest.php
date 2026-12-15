<?php

use App\Enums\ServiceAudience;
use App\Models\Category;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * Send a request to the application without the test client's trimming of trailing slashes.
 */
function requestRawUri(string $uri, string $method = 'GET'): TestResponse
{
    $request = Request::create('http://localhost'.$uri, $method);

    return TestResponse::fromBaseResponse(app(Kernel::class)->handle($request), $request);
}

test('an old project url redirects to the portfolio detail page', function (string $url) {
    Project::factory()->create(['slug' => 'verbouwing-oldenzaal']);

    requestRawUri($url)
        ->assertStatus(301)
        ->assertRedirect(route('portfolio.show', 'verbouwing-oldenzaal'));
})->with([
    'with trailing slash' => '/verbouwing-oldenzaal/',
    'without trailing slash' => '/verbouwing-oldenzaal',
]);

test('an unknown old url gives a 404', function (string $url) {
    requestRawUri($url)->assertNotFound();
})->with([
    'unknown slug' => '/bestaat-niet/',
    'unknown nested path' => '/wp-content/uploads/foto.jpg',
    'unknown package' => '/pakket/onbekend/',
    'unknown category' => '/category/onbekend/',
]);

test('an unpublished project does not get a redirect', function () {
    Project::factory()->create(['slug' => 'concept-project', 'published_at' => null]);

    requestRawUri('/concept-project/')->assertNotFound();
});

test('a project slug equal to a real route does not hijack that route', function () {
    Project::factory()->create(['slug' => 'contact']);
    Project::factory()->create(['slug' => 'portfolio']);

    $this->get('/contact')->assertOk();
    $this->get('/portfolio')->assertOk();
});

test('an old package url redirects to the audience page', function (string $audience) {
    requestRawUri("/pakket/{$audience}/")
        ->assertStatus(301)
        ->assertRedirect(route('services.audience', $audience));
})->with(['particulier', 'zakelijk']);

test('an old category url redirects to the filtered portfolio', function () {
    Category::factory()
        ->hasAttached(Project::factory())
        ->create(['slug' => 'woonkamer']);

    requestRawUri('/category/woonkamer/')
        ->assertStatus(301)
        ->assertRedirect(route('portfolio.index', ['categorie' => 'woonkamer']));
});

test('an old category url without published projects gives a 404', function () {
    Category::factory()
        ->hasAttached(Project::factory()->state(['published_at' => null]))
        ->create(['slug' => 'leeg']);

    requestRawUri('/category/leeg/')->assertNotFound();
});

test('an old standalone service page redirects to the particulier service', function (string $url, string $serviceSlug) {
    Service::factory()->create(['slug' => $serviceSlug, 'audience' => ServiceAudience::Private]);
    Service::factory()->create(['slug' => "{$serviceSlug}-2", 'audience' => ServiceAudience::Business]);

    requestRawUri($url)
        ->assertStatus(301)
        ->assertRedirect(route('services.show', $serviceSlug));
})->with([
    'totaal advies' => ['/totaal-advies/', 'totaal-advies'],
    'basis advies' => ['/basis-advies/', 'basis-advies'],
    'afstyling' => ['/afstyling/', 'afstylen'],
]);

test('an old standalone service page gives a 404 when the service is missing', function () {
    Service::factory()->create(['slug' => 'afstylen', 'audience' => ServiceAudience::Business]);

    requestRawUri('/afstyling/')->assertNotFound();
});

test('a trailing slash on an existing route redirects to the url without slash', function (string $url, string $target) {
    Service::factory()->create(['slug' => 'advies-aan-huis']);

    requestRawUri($url)
        ->assertStatus(301)
        ->assertRedirect($target);
})->with([
    'portfolio' => ['/portfolio/', '/portfolio'],
    'contact' => ['/contact/', '/contact'],
    'services overview' => ['/diensten/', '/diensten'],
    'service detail' => ['/dienst/advies-aan-huis/', '/dienst/advies-aan-huis'],
    'query string is kept' => ['/portfolio/?categorie=woonkamer', '/portfolio?categorie=woonkamer'],
]);

test('the home page is not redirected', function () {
    $this->get('/')->assertOk();
});

test('a trailing slash on a post request is not redirected', function () {
    requestRawUri('/portfolio/', 'POST')->assertNotFound();
});

test('a non-get request to an unknown or old url gives a 404', function (string $url) {
    requestRawUri($url, 'POST')->assertNotFound();
})->with([
    'unknown url' => '/bestaat-niet',
    'old project url' => '/verbouwing-oldenzaal/',
]);
