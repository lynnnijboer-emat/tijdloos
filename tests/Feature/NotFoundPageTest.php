<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Project;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('an unknown url shows the Dutch 404 page in the public layout', function (string $url) {
    $this->get($url)
        ->assertNotFound()
        ->assertSee('<html lang="nl"', escape: false)
        ->assertSee('<title data-inertia>Pagina niet gevonden - Tijdloos Thuis</title>', escape: false)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Errors/NotFound')
            ->where('title', 'Pagina niet gevonden')
            ->has('site.name'));
})->with([
    'unknown page' => '/bestaat-niet',
    'unknown nested path' => '/iets/dat/niet/bestaat',
    'unknown project' => '/portfolio/bestaat-niet',
    'unknown audience' => '/diensten/onbekend',
]);

test('an Inertia visit to an unknown url gets the 404 page as an Inertia response', function () {
    $this->get('/bestaat-niet', [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
    ])
        ->assertNotFound()
        ->assertHeader('X-Inertia', 'true')
        ->assertJsonPath('component', 'Errors/NotFound');
});

test('a json request to an unknown url keeps the plain json 404', function () {
    $this->getJson('/bestaat-niet')
        ->assertNotFound()
        ->assertHeaderMissing('X-Inertia')
        ->assertJsonStructure(['message']);
});

test('an unknown admin url keeps the default 404 instead of the public page', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin/bestaat-niet')
        ->assertNotFound()
        ->assertHeaderMissing('X-Inertia')
        ->assertDontSee('Errors/NotFound');
});

test('old urls are still redirected by the fallback route', function () {
    Project::factory()->create(['slug' => 'verbouwing-oldenzaal']);

    $this->get('/verbouwing-oldenzaal')
        ->assertStatus(301)
        ->assertRedirect(route('portfolio.show', 'verbouwing-oldenzaal'));
});

test('the 404 page links to home, portfolio and contact', function () {
    $pageSource = file_get_contents(resource_path('js/pages/Errors/NotFound.vue'));

    expect($pageSource)
        ->toContain('<PublicLayout')
        ->toContain(':href="home.url()"')
        ->toContain(':href="portfolioIndex.url()"')
        ->toContain(':href="contact.url()"');
});
