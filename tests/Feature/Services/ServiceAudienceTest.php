<?php

use App\Enums\ServiceAudience;
use App\Models\Service;
use Inertia\Testing\AssertableInertia as Assert;

test('a package page lists only services of that audience ordered by sort order', function () {
    Service::factory()->create(['audience' => ServiceAudience::Business, 'slug' => 'zakelijk-b', 'sort_order' => 5]);
    Service::factory()->create(['audience' => ServiceAudience::Business, 'slug' => 'zakelijk-a', 'sort_order' => 1]);
    Service::factory()->create(['audience' => ServiceAudience::Private, 'slug' => 'particulier-a']);

    $this->get(route('services.audience', ['audience' => 'zakelijk']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Services/Audience')
            ->where('audience', ['value' => 'zakelijk', 'label' => 'Zakelijk'])
            ->has('services', 2)
            ->where('services.0.slug', 'zakelijk-a')
            ->where('services.1.slug', 'zakelijk-b')
            ->has('services.0', fn (Assert $service) => $service
                ->hasAll(['title', 'slug', 'image_url', 'image_srcset'])
            )
        );
});

test('the particulier package page is available', function () {
    Service::factory()->create(['slug' => 'advies-aan-huis']);

    $this->get('/diensten/particulier')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('audience.label', 'Particulier')
            ->where('services.0.slug', 'advies-aan-huis')
        );
});

test('an unknown package returns a 404', function () {
    $this->get('/diensten/onbekend')->assertNotFound();
});
