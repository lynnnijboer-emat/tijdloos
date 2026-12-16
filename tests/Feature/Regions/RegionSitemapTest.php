<?php

use App\Models\Project;
use App\Models\Region;
use Illuminate\Support\Carbon;

test('the sitemap lists published regions with lastmod and leaves unpublished ones out', function () {
    $region = Region::factory()->create(['slug' => 'oldenzaal', 'updated_at' => Carbon::parse('2026-05-01 10:00:00')]);
    Region::factory()->unpublished()->create(['slug' => 'losser']);

    $document = simplexml_load_string($this->get(route('sitemap'))->assertOk()->getContent());
    expect($document)->not->toBeFalse();

    $entries = [];

    foreach ($document->url as $url) {
        $entries[(string) $url->loc] = isset($url->lastmod) ? (string) $url->lastmod : null;
    }

    expect($entries)
        ->toHaveKey(route('regions.show', $region), $region->updated_at->toAtomString())
        ->not->toHaveKey(route('regions.show', ['region' => 'losser']));
});

test('a region lastmod follows the latest update of its matching projects', function () {
    $region = Region::factory()->create(['name' => 'Oldenzaal', 'updated_at' => Carbon::parse('2026-05-01 10:00:00')]);
    $project = Project::factory()->create(['location' => 'Oldenzaal', 'updated_at' => Carbon::parse('2026-06-01 09:00:00')]);
    Project::factory()->create(['location' => 'Losser', 'updated_at' => Carbon::parse('2026-07-01 09:00:00')]);

    $document = simplexml_load_string($this->get(route('sitemap'))->assertOk()->getContent());
    $lastmod = null;

    foreach ($document->url as $url) {
        if ((string) $url->loc === route('regions.show', $region)) {
            $lastmod = (string) $url->lastmod;
        }
    }

    expect($lastmod)->toBe($project->updated_at->toAtomString());
});
