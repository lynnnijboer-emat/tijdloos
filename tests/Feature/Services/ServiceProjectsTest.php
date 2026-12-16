<?php

use App\Models\Category;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('a service page shows up to three of the newest published projects with this service', function () {
    $service = Service::factory()->create();
    $category = Category::factory()->create(['name' => 'Keuken', 'slug' => 'keuken']);

    $oldest = Project::factory()->create(['slug' => 'oudste', 'published_at' => now()->subYears(3)]);
    $newest = Project::factory()->create(['slug' => 'nieuwste', 'location' => 'Enschede', 'published_at' => now()->subDay()]);
    $middle = Project::factory()->create(['slug' => 'midden', 'published_at' => now()->subYear()]);
    $older = Project::factory()->create(['slug' => 'ouder', 'published_at' => now()->subYears(2)]);
    $concept = Project::factory()->create(['slug' => 'concept', 'published_at' => null]);
    $otherServiceProject = Project::factory()->create(['slug' => 'andere-dienst']);

    $newest->categories()->attach($category);
    $service->projects()->attach([$oldest->id, $newest->id, $middle->id, $older->id, $concept->id]);
    $otherServiceProject->services()->attach(Service::factory()->create());

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Services/Show')
            ->has('serviceProjects', 3)
            ->where('serviceProjects.0', [
                'title' => $newest->title,
                'slug' => 'nieuwste',
                'location' => 'Enschede',
                'cover_image_url' => null,
                'cover_image_srcset' => '',
                'categories' => [['name' => 'Keuken', 'slug' => 'keuken']],
            ])
            ->where('serviceProjects.1.slug', 'midden')
            ->where('serviceProjects.2.slug', 'ouder')
        );
});

test('a service without published projects has an empty project block', function () {
    $service = Service::factory()->create();
    $service->projects()->attach(Project::factory()->create(['published_at' => null]));

    $this->get(route('services.show', $service))
        ->assertInertia(fn (Assert $page) => $page->where('serviceProjects', []));
});

test('the number of queries does not grow with the number of service projects', function () {
    $service = Service::factory()->create();

    $addProject = function () use ($service): void {
        $project = Project::factory()->create();
        $project->categories()->attach(Category::factory()->count(2)->create());
        $service->projects()->attach($project);
    };

    $countQueries = function () use ($service): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('services.show', $service))->assertOk();

        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $addProject();
    $queriesWithOne = $countQueries();

    $addProject();
    $addProject();
    $queriesWithThree = $countQueries();

    expect($queriesWithThree)->toBe($queriesWithOne);
});
