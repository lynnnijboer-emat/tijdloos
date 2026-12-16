<?php

use App\Filament\Resources\Regions\Pages\CreateRegion;
use App\Filament\Resources\Regions\Pages\EditRegion;
use App\Filament\Resources\Regions\Pages\ListRegions;
use App\Models\Project;
use App\Models\Region;
use App\Models\User;
use Database\Seeders\RegionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('the regions index page renders', function () {
    $this->get('/admin/regions')->assertOk()->assertSee("Regio's");
});

test('regions are listed and can be filtered on publication', function () {
    $published = Region::factory()->create();
    $draft = Region::factory()->unpublished()->create();

    Livewire::test(ListRegions::class)
        ->assertCanSeeTableRecords([$published, $draft])
        ->filterTable('is_published', true)
        ->assertCanSeeTableRecords([$published])
        ->assertCanNotSeeTableRecords([$draft]);
});

test('a region can be created with a generated slug', function () {
    Livewire::test(CreateRegion::class)
        ->fillForm([
            'name' => 'Oldenzaal',
            'intro' => '<p>Intro</p>',
            'seo_title' => 'Interieurontwerper Oldenzaal',
            'seo_description' => 'Omschrijving',
            'is_published' => true,
        ])
        ->assertSchemaStateSet(['slug' => 'oldenzaal'])
        ->call('create')
        ->assertNotified()
        ->assertHasNoFormErrors()
        ->assertRedirect();

    $this->assertDatabaseHas(Region::class, [
        'name' => 'Oldenzaal',
        'slug' => 'oldenzaal',
        'seo_title' => 'Interieurontwerper Oldenzaal',
        'seo_description' => 'Omschrijving',
        'is_published' => true,
    ]);
});

test('creating a region validates the name, slug and seo description', function () {
    Region::factory()->create(['name' => 'Oldenzaal', 'slug' => 'oldenzaal']);

    Livewire::test(CreateRegion::class)
        ->fillForm([
            'name' => 'Oldenzaal',
            'slug' => 'oldenzaal',
            'seo_description' => str_repeat('a', 156),
        ])
        ->call('create')
        ->assertHasFormErrors(['name' => 'unique', 'slug' => 'unique', 'seo_description' => 'max'])
        ->assertNotNotified();

    Livewire::test(CreateRegion::class)
        ->fillForm(['name' => null])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required']);
});

test('the regions table shows how many published projects match the place', function () {
    $region = Region::factory()->create(['name' => 'Oldenzaal']);
    Project::factory()->count(2)->create(['location' => 'Oldenzaal']);
    Project::factory()->create(['location' => 'Oldenzaal', 'published_at' => null]);

    Livewire::test(ListRegions::class)
        ->assertTableColumnStateSet('matching_projects_count', 2, $region);
});

test('a region can be edited and published without changing its slug', function () {
    $region = Region::factory()->unpublished()->create(['name' => 'Oldenzaal', 'slug' => 'oldenzaal']);

    Livewire::test(EditRegion::class, ['record' => $region->id])
        ->fillForm(['name' => 'Oldenzaal en omgeving', 'is_published' => true])
        ->call('save')
        ->assertNotified()
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(Region::class, [
        'id' => $region->id,
        'name' => 'Oldenzaal en omgeving',
        'slug' => 'oldenzaal',
        'is_published' => true,
    ]);
});

test('the seeder adds an unpublished example region without overwriting existing copy', function () {
    $this->seed(RegionSeeder::class);

    $region = Region::query()->where('slug', 'oldenzaal')->sole();
    expect($region->is_published)->toBeFalse()
        ->and($region->intro)->toContain('[PLACEHOLDER');

    $region->update(['intro' => '<p>Tekst van de klant</p>']);
    $this->seed(RegionSeeder::class);

    expect(Region::query()->where('slug', 'oldenzaal')->sole()->intro)->toBe('<p>Tekst van de klant</p>');
});

test('images in the region intro are stored on the public disk', function () {
    $source = (string) file_get_contents(app_path('Filament/Resources/Regions/Schemas/RegionForm.php'));

    expect($source)
        ->toContain("->fileAttachmentsDisk('public')")
        ->toContain("->fileAttachmentsVisibility('public')");
});
