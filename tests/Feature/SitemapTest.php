<?php

use App\Enums\ServiceAudience;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Support\Carbon;

/**
 * Parse the sitemap into a map of URL => lastmod.
 *
 * @return array<string, string|null>
 */
function parsedSitemapEntries(string $xml): array
{
    $document = simplexml_load_string($xml);
    expect($document)->not->toBeFalse();

    $entries = [];

    foreach ($document->url as $url) {
        $entries[(string) $url->loc] = isset($url->lastmod) ? (string) $url->lastmod : null;
    }

    return $entries;
}

test('the sitemap lists public pages, published projects and services with lastmod', function () {
    $project = Project::factory()->create(['slug' => 'woning-delden', 'updated_at' => Carbon::parse('2026-03-01 10:00:00')]);
    $olderProject = Project::factory()->create(['slug' => 'kantoor-almelo', 'updated_at' => Carbon::parse('2026-01-15 08:30:00')]);
    $privateService = Service::factory()->create(['slug' => 'advies-aan-huis', 'updated_at' => Carbon::parse('2026-02-01 12:00:00')]);
    $businessService = Service::factory()->create([
        'slug' => 'zakelijk-ontwerp',
        'audience' => ServiceAudience::Business,
        'updated_at' => Carbon::parse('2026-04-01 09:00:00'),
    ]);

    $response = $this->get(route('sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    expect(parsedSitemapEntries($response->getContent()))->toBe([
        route('home') => Carbon::parse('2026-04-01 09:00:00')->toAtomString(),
        route('portfolio.index') => $project->updated_at->toAtomString(),
        route('portfolio.show', $project) => $project->updated_at->toAtomString(),
        route('portfolio.show', $olderProject) => $olderProject->updated_at->toAtomString(),
        route('services.index') => $businessService->updated_at->toAtomString(),
        route('services.audience', ['audience' => ServiceAudience::Private]) => $privateService->updated_at->toAtomString(),
        route('services.audience', ['audience' => ServiceAudience::Business]) => $businessService->updated_at->toAtomString(),
        route('services.show', $privateService) => $privateService->updated_at->toAtomString(),
        route('services.show', $businessService) => $businessService->updated_at->toAtomString(),
        route('contact') => null,
        route('partners') => null,
        route('magazine') => null,
    ]);
});

test('the sitemap excludes unpublished and scheduled projects', function () {
    $published = Project::factory()->create(['slug' => 'gepubliceerd']);
    Project::factory()->create(['slug' => 'concept', 'published_at' => null]);
    Project::factory()->create(['slug' => 'ingepland', 'published_at' => now()->addWeek()]);

    $entries = parsedSitemapEntries($this->get(route('sitemap'))->getContent());

    expect($entries)->toHaveKey(route('portfolio.show', $published))
        ->not->toHaveKey(route('portfolio.show', ['project' => 'concept']))
        ->not->toHaveKey(route('portfolio.show', ['project' => 'ingepland']));
});

test('the sitemap is valid without any projects or services', function () {
    $entries = parsedSitemapEntries($this->get(route('sitemap'))->assertOk()->getContent());

    expect($entries)->toHaveKeys([route('home'), route('portfolio.index'), route('services.index'), route('contact')])
        ->and($entries[route('home')])->toBeNull();
});

test('robots.txt allows crawling, keeps the admin out and points to the sitemap', function () {
    $response = $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

    expect($response->getContent())
        ->toContain("User-agent: *\n")
        ->toContain("Disallow: /admin\n")
        ->toContain('Sitemap: '.route('sitemap'));
});
