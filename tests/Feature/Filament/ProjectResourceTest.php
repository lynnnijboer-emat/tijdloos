<?php

use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Models\Category;
use App\Models\Project;
use App\Models\ProjectComparison;
use App\Models\ProjectImage;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;

beforeEach(function () {
    Storage::fake('public');

    $this->actingAs(User::factory()->create());
});

test('the project index lists projects', function () {
    $projects = Project::factory()->count(3)->create();

    Livewire::test(ListProjects::class)
        ->assertOk()
        ->assertCanSeeTableRecords($projects);
});

test('the project index is sorted by publication date, newest first', function () {
    $oldest = Project::factory()->create(['published_at' => now()->subYear()]);
    $newest = Project::factory()->create(['published_at' => now()->subDay()]);

    Livewire::test(ListProjects::class)
        ->assertCanSeeTableRecords([$newest, $oldest], inOrder: true);
});

test('the project index can be searched by title', function () {
    $keuken = Project::factory()->create(['title' => 'Landelijke keuken']);
    $badkamer = Project::factory()->create(['title' => 'Moderne badkamer']);

    Livewire::test(ListProjects::class)
        ->searchTable('keuken')
        ->assertCanSeeTableRecords([$keuken])
        ->assertCanNotSeeTableRecords([$badkamer]);
});

test('the project index can be filtered by category', function () {
    $category = Category::factory()->create();
    $inCategory = Project::factory()->hasAttached($category)->create();
    $otherProject = Project::factory()->create();

    Livewire::test(ListProjects::class)
        ->filterTable('categories', [$category->id])
        ->assertCanSeeTableRecords([$inCategory])
        ->assertCanNotSeeTableRecords([$otherProject]);
});

test('the project index can be filtered by published and concept status', function () {
    $published = Project::factory()->create(['published_at' => now()->subDay()]);
    $concept = Project::factory()->create(['published_at' => null]);

    Livewire::test(ListProjects::class)
        ->filterTable('published', true)
        ->assertCanSeeTableRecords([$published])
        ->assertCanNotSeeTableRecords([$concept])
        ->filterTable('published', false)
        ->assertCanSeeTableRecords([$concept])
        ->assertCanNotSeeTableRecords([$published])
        ->assertTableColumnStateSet('status', 'Concept', $concept);
});

test('the project index shows the status and imported cover images', function () {
    Storage::disk('public')->put('wordpress/2023/05/keuken.jpg', 'image');

    $project = Project::factory()->create([
        'cover_image_path' => 'wordpress/2023/05/keuken.jpg',
        'published_at' => now()->subDay(),
    ]);

    Livewire::test(ListProjects::class)
        ->assertTableColumnStateSet('status', 'Gepubliceerd', $project)
        ->assertSee(Storage::disk('public')->url('wordpress/2023/05/keuken.jpg'));
});

test('a project can be created with categories and a gallery', function () {
    $category = Category::factory()->create();
    $undoRepeaterFake = Repeater::fake();

    try {
        Livewire::test(CreateProject::class)
            ->fillForm([
                'title' => 'Landelijke keuken',
                'location' => 'Lonneker',
                'content' => '<p>Een warme keuken.</p>',
                'cover_image_path' => [UploadedFile::fake()->image('cover.jpg')],
                'published_at' => '2026-01-01 10:00:00',
                'categories' => [$category->id],
                'images' => [
                    ['path' => [UploadedFile::fake()->image('een.jpg')], 'alt' => 'Eerste foto'],
                    ['path' => [UploadedFile::fake()->image('twee.jpg')], 'alt' => 'Tweede foto'],
                ],
            ])
            ->assertSchemaStateSet(['slug' => 'landelijke-keuken'])
            ->call('create')
            ->assertNotified()
            ->assertHasNoFormErrors()
            ->assertRedirect();
    } finally {
        $undoRepeaterFake();
    }

    $project = Project::query()->where('slug', 'landelijke-keuken')->firstOrFail();

    expect($project->title)->toBe('Landelijke keuken')
        ->and($project->location)->toBe('Lonneker')
        ->and($project->published_at?->toDateTimeString())->toBe('2026-01-01 10:00:00')
        ->and($project->cover_image_path)->toStartWith('projects/')
        ->and($project->categories->pluck('id')->all())->toBe([$category->id])
        ->and($project->images->pluck('alt')->all())->toBe(['Eerste foto', 'Tweede foto'])
        ->and($project->images->pluck('sort_order')->all())->toBe([1, 2]);

    Storage::disk('public')->assertExists($project->cover_image_path);
    $project->images->each(function (ProjectImage $image): void {
        expect($image->path)->toStartWith('projects/gallery/');
        Storage::disk('public')->assertExists($image->path);
    });
});

test('a project without publication date is saved as concept', function () {
    Livewire::test(CreateProject::class)
        ->fillForm([
            'title' => 'Concept project',
            'published_at' => null,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas(Project::class, [
        'slug' => 'concept-project',
        'published_at' => null,
    ]);
});

test('a project with imported images can be edited', function () {
    Storage::disk('public')->put('wordpress/2023/05/keuken.jpg', 'image');
    Storage::disk('public')->put('wordpress/2023/05/foto.jpg', 'image');

    $project = Project::factory()->create([
        'title' => 'Oude titel',
        'slug' => 'oude-titel',
        'cover_image_path' => 'wordpress/2023/05/keuken.jpg',
    ]);
    ProjectImage::factory()->for($project)->create(['path' => 'wordpress/2023/05/foto.jpg']);

    Livewire::test(EditProject::class, ['record' => $project->id])
        ->assertOk()
        ->assertSchemaStateSet(function (array $state): array {
            expect($state['cover_image_path'])->toContain('wordpress/2023/05/keuken.jpg')
                ->and(collect($state['images'])->pluck('path')->flatten()->all())->toContain('wordpress/2023/05/foto.jpg');

            return [];
        })
        ->fillForm(['title' => 'Nieuwe titel'])
        ->call('save')
        ->assertNotified()
        ->assertHasNoFormErrors();

    assertDatabaseHas(Project::class, [
        'id' => $project->id,
        'title' => 'Nieuwe titel',
        'slug' => 'oude-titel',
        'cover_image_path' => 'wordpress/2023/05/keuken.jpg',
    ]);
    assertDatabaseHas(ProjectImage::class, [
        'project_id' => $project->id,
        'path' => 'wordpress/2023/05/foto.jpg',
    ]);
});

test('a manually entered slug is kept when the title changes', function () {
    Livewire::test(CreateProject::class)
        ->fillForm(['title' => 'Keuken'])
        ->assertSchemaStateSet(['slug' => 'keuken'])
        ->fillForm(['slug' => 'landelijke-keuken-ede'])
        ->fillForm(['title' => 'Keuken Ede'])
        ->assertSchemaStateSet(['slug' => 'landelijke-keuken-ede']);
});

test('the slug follows the title while it has not been changed by hand', function () {
    Livewire::test(CreateProject::class)
        ->fillForm(['title' => 'Keuken'])
        ->fillForm(['title' => 'Keuken Ede'])
        ->assertSchemaStateSet(['slug' => 'keuken-ede']);
});

test('gallery images can be reordered', function () {
    $project = Project::factory()->create();
    $first = ProjectImage::factory()->for($project)->create(['path' => 'wordpress/een.jpg', 'sort_order' => 1]);
    $second = ProjectImage::factory()->for($project)->create(['path' => 'wordpress/twee.jpg', 'sort_order' => 2]);
    Storage::disk('public')->put('wordpress/een.jpg', 'image');
    Storage::disk('public')->put('wordpress/twee.jpg', 'image');

    Livewire::test(EditProject::class, ['record' => $project->id])
        ->call('mountAction', 'reorder', ['items' => ["record-{$second->id}", "record-{$first->id}"]], ['schemaComponent' => 'form.images'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($first->fresh()?->sort_order)->toBe(2)
        ->and($second->fresh()?->sort_order)->toBe(1);
});

test('title and slug are required', function () {
    Livewire::test(CreateProject::class)
        ->fillForm([
            'title' => null,
            'slug' => null,
        ])
        ->call('create')
        ->assertHasFormErrors([
            'title' => 'required',
            'slug' => 'required',
        ])
        ->assertNotNotified();
});

test('the slug must be unique', function () {
    Project::factory()->create(['slug' => 'bestaand-project']);

    Livewire::test(CreateProject::class)
        ->fillForm([
            'title' => 'Nieuw project',
            'slug' => 'bestaand-project',
        ])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'unique'])
        ->assertNotNotified();

    assertDatabaseMissing(Project::class, ['title' => 'Nieuw project']);
});

test('a project keeps its own slug when edited', function () {
    $project = Project::factory()->create(['slug' => 'mijn-project']);

    Livewire::test(EditProject::class, ['record' => $project->id])
        ->fillForm(['slug' => 'mijn-project'])
        ->call('save')
        ->assertHasNoFormErrors();
});

test('a project can be created with before/after photo pairs', function () {
    $undoRepeaterFake = Repeater::fake();

    try {
        Livewire::test(CreateProject::class)
            ->fillForm([
                'title' => 'Woonkamer Hengelo',
                'comparisons' => [
                    [
                        'before_path' => [UploadedFile::fake()->image('voor.jpg')],
                        'after_path' => [UploadedFile::fake()->image('na.jpg')],
                        'caption' => 'Woonkamer',
                    ],
                    [
                        'before_path' => [UploadedFile::fake()->image('voor-2.jpg')],
                        'after_path' => [UploadedFile::fake()->image('na-2.jpg')],
                        'caption' => null,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();
    } finally {
        $undoRepeaterFake();
    }

    $project = Project::query()->where('slug', 'woonkamer-hengelo')->firstOrFail();

    expect($project->comparisons)->toHaveCount(2)
        ->and($project->comparisons->pluck('caption')->all())->toBe(['Woonkamer', null])
        ->and($project->comparisons->pluck('sort_order')->all())->toBe([1, 2]);

    $project->comparisons->each(function (ProjectComparison $comparison): void {
        expect($comparison->before_path)->toStartWith('projects/comparisons/')
            ->and($comparison->after_path)->toStartWith('projects/comparisons/');
        Storage::disk('public')->assertExists([$comparison->before_path, $comparison->after_path]);
    });
});

test('a before/after pair needs both photos', function () {
    $undoRepeaterFake = Repeater::fake();

    try {
        Livewire::test(CreateProject::class)
            ->fillForm([
                'title' => 'Half paar',
                'comparisons' => [
                    ['before_path' => [UploadedFile::fake()->image('voor.jpg')], 'after_path' => null, 'caption' => null],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors(['comparisons.0.after_path' => 'required']);
    } finally {
        $undoRepeaterFake();
    }

    assertDatabaseMissing(Project::class, ['slug' => 'half-paar']);
});

test('a project can be created with seo title, meta description and share image', function () {
    Livewire::test(CreateProject::class)
        ->fillForm([
            'title' => 'Landelijke keuken',
            'seo_title' => 'Landelijke keuken in Lonneker',
            'seo_description' => 'Een warme, landelijke keuken met veel hout en natuursteen.',
            'seo_image' => [UploadedFile::fake()->image('delen.jpg', 1200, 630)],
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $project = Project::query()->where('slug', 'landelijke-keuken')->firstOrFail();

    expect($project->seo_title)->toBe('Landelijke keuken in Lonneker')
        ->and($project->seo_description)->toBe('Een warme, landelijke keuken met veel hout en natuursteen.')
        ->and($project->seo_image)->toStartWith('projects/seo/');

    Storage::disk('public')->assertExists((string) $project->seo_image);
});

test('the seo fields of a project can be cleared', function () {
    Storage::disk('public')->put('projects/seo/delen.jpg', 'image');
    $project = Project::factory()->create([
        'seo_title' => 'Oude SEO-titel',
        'seo_description' => 'Oude omschrijving.',
        'seo_image' => 'projects/seo/delen.jpg',
    ]);

    Livewire::test(EditProject::class, ['record' => $project->id])
        ->assertSchemaStateSet(['seo_title' => 'Oude SEO-titel', 'seo_description' => 'Oude omschrijving.'])
        ->fillForm([
            'seo_title' => '',
            'seo_description' => '',
            'seo_image' => null,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas(Project::class, [
        'id' => $project->id,
        'seo_title' => null,
        'seo_description' => null,
        'seo_image' => null,
    ]);
});

test('the meta description of a project is at most 160 characters', function () {
    Livewire::test(CreateProject::class)
        ->fillForm([
            'title' => 'Landelijke keuken',
            'seo_description' => str_repeat('a', 161),
        ])
        ->call('create')
        ->assertHasFormErrors(['seo_description' => 'max'])
        ->assertNotNotified();
});

test('the seo title is saved without surrounding or double spaces', function () {
    Livewire::test(CreateProject::class)
        ->fillForm([
            'title' => 'Woonkamer Oldenzaal',
            'seo_title' => '  Woonkamer   in Oldenzaal ',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Project::query()->where('slug', 'woonkamer-oldenzaal')->value('seo_title'))->toBe('Woonkamer in Oldenzaal');
});
