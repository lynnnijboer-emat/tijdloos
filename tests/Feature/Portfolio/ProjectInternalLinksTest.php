<?php

use App\Models\Category;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('related projects prefer shared categories, then the same location, then the newest', function () {
    [$keuken, $badkamer, $woonkamer] = Category::factory()->count(3)->create();

    $project = Project::factory()->create(['location' => 'Enschede']);
    $project->categories()->attach([$keuken->id, $badkamer->id]);

    $twoSharedOld = Project::factory()->create(['slug' => 'twee-gedeeld', 'location' => 'Almelo', 'published_at' => now()->subYears(2)]);
    $twoSharedOld->categories()->attach([$keuken->id, $badkamer->id]);

    $oneSharedSamePlace = Project::factory()->create(['slug' => 'een-gedeeld-zelfde-plaats', 'location' => 'enschede', 'published_at' => now()->subYear()]);
    $oneSharedSamePlace->categories()->attach([$keuken->id, $woonkamer->id]);

    $oneSharedNewest = Project::factory()->create(['slug' => 'een-gedeeld-nieuwst', 'location' => 'Hengelo', 'published_at' => now()->subHour()]);
    $oneSharedNewest->categories()->attach($badkamer->id);

    $samePlaceNoCategory = Project::factory()->create(['slug' => 'zelfde-plaats', 'location' => 'Enschede', 'published_at' => now()->subHour()]);
    $samePlaceNoCategory->categories()->attach($woonkamer->id);

    $this->get(route('portfolio.show', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio/Show')
            ->has('relatedProjects', 3)
            ->where('relatedProjects.0.slug', 'twee-gedeeld')
            ->where('relatedProjects.1.slug', 'een-gedeeld-zelfde-plaats')
            ->where('relatedProjects.2.slug', 'een-gedeeld-nieuwst')
            ->has('relatedProjects.0', fn (Assert $card) => $card
                ->where('title', $twoSharedOld->title)
                ->where('location', 'Almelo')
                ->where('cover_image_url', null)
                ->where('cover_image_srcset', '')
                ->has('categories', 2)
                ->etc()
            )
        );
});

test('without shared categories related projects in the same location come before newer ones', function () {
    $project = Project::factory()->create(['location' => 'Enschede']);

    Project::factory()->create(['slug' => 'nieuw-elders', 'location' => 'Hengelo', 'published_at' => now()->subHour()]);
    Project::factory()->create(['slug' => 'oud-zelfde-plaats', 'location' => 'Enschede', 'published_at' => now()->subYear()]);
    Project::factory()->create(['slug' => 'ouder-elders', 'location' => null, 'published_at' => now()->subYears(2)]);

    $this->get(route('portfolio.show', $project))
        ->assertInertia(fn (Assert $page) => $page
            ->where('relatedProjects.0.slug', 'oud-zelfde-plaats')
            ->where('relatedProjects.1.slug', 'nieuw-elders')
            ->where('relatedProjects.2.slug', 'ouder-elders')
        );
});

test('related projects exclude the current project and unpublished projects', function () {
    $category = Category::factory()->create();

    $project = Project::factory()->create(['slug' => 'huidig', 'location' => 'Enschede']);
    $project->categories()->attach($category);

    Project::factory()->create(['slug' => 'concept', 'published_at' => null])->categories()->attach($category);
    Project::factory()->create(['slug' => 'toekomst', 'published_at' => now()->addDay()])->categories()->attach($category);
    Project::factory()->create(['slug' => 'gepubliceerd']);

    $this->get(route('portfolio.show', $project))
        ->assertInertia(fn (Assert $page) => $page
            ->has('relatedProjects', 1)
            ->where('relatedProjects.0.slug', 'gepubliceerd')
        );
});

test('a project without other projects or services has empty blocks', function () {
    $project = Project::factory()->create();

    $this->get(route('portfolio.show', $project))
        ->assertInertia(fn (Assert $page) => $page
            ->where('relatedProjects', [])
            ->where('projectServices', [])
        );
});

test('a project page links to its services in service order', function () {
    $project = Project::factory()->create();
    $second = Service::factory()->create(['title' => 'Kleuradvies', 'slug' => 'kleuradvies', 'sort_order' => 2]);
    $first = Service::factory()->create(['title' => 'Advies aan huis', 'slug' => 'advies-aan-huis', 'sort_order' => 1]);
    Service::factory()->create(['slug' => 'niet-gekoppeld']);

    $project->services()->attach([$second->id, $first->id]);

    $this->get(route('portfolio.show', $project))
        ->assertInertia(fn (Assert $page) => $page
            ->has('projectServices', 2)
            ->where('projectServices.0', [
                'title' => 'Advies aan huis',
                'slug' => 'advies-aan-huis',
                'image_url' => null,
                'image_srcset' => '',
            ])
            ->where('projectServices.1.slug', 'kleuradvies')
        );
});

test('the number of queries does not grow with the number of related projects and services', function () {
    $category = Category::factory()->create();
    $project = Project::factory()->create();
    $project->categories()->attach($category);

    $addRelatedProjectAndService = function () use ($project, $category): void {
        Project::factory()->create()->categories()->attach([$category->id, Category::factory()->create()->id]);
        $project->services()->attach(Service::factory()->create());
    };

    $countQueries = function () use ($project): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('portfolio.show', $project))->assertOk();

        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $addRelatedProjectAndService();
    $queriesWithOne = $countQueries();

    $addRelatedProjectAndService();
    $addRelatedProjectAndService();
    $queriesWithThree = $countQueries();

    expect($queriesWithThree)->toBe($queriesWithOne);
});
