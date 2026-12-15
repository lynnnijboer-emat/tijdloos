<?php

use App\Enums\ServiceAudience;
use App\Models\Service;
use Inertia\Testing\AssertableInertia as Assert;

test('the services overview groups services per package ordered by sort order', function () {
    Service::factory()->create(['title' => 'Tweede', 'slug' => 'tweede', 'sort_order' => 2]);
    Service::factory()->create(['title' => 'Eerste', 'slug' => 'eerste', 'sort_order' => 1]);
    Service::factory()->create([
        'title' => 'Zakelijk advies',
        'slug' => 'zakelijk-advies',
        'audience' => ServiceAudience::Business,
        'image_path' => 'wordpress/zakelijk.jpg',
    ]);

    $this->get(route('services.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Services/Index')
            ->has('packages', 2)
            ->where('packages.0.audience', 'particulier')
            ->where('packages.0.label', 'Particulier')
            ->has('packages.0.services', 2)
            ->where('packages.0.services.0.slug', 'eerste')
            ->where('packages.0.services.1.slug', 'tweede')
            ->where('packages.1.audience', 'zakelijk')
            ->where('packages.1.label', 'Zakelijk')
            ->has('packages.1.services', 1, fn (Assert $service) => $service
                ->where('title', 'Zakelijk advies')
                ->where('slug', 'zakelijk-advies')
                ->where('image_url', fn (string $url): bool => str_ends_with($url, '/storage/wordpress/zakelijk.jpg'))
                ->where('image_srcset', '')
            )
        );
});

test('the services overview renders empty packages', function () {
    $this->get(route('services.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('packages', 2)
            ->has('packages.0.services', 0)
            ->has('packages.1.services', 0)
        );
});
