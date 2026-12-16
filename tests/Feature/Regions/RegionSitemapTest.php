<?php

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
