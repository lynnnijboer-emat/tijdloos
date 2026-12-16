<?php

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('the categories index page renders', function () {
    $this->get('/admin/categories')->assertOk()->assertSee('Categorieën');
});

test('categories are listed with their project count', function () {
    $category = Category::factory()->create();
    $category->projects()->attach(Project::factory()->count(3)->create());
    $other = Category::factory()->create();

    Livewire::test(ListCategories::class)
        ->assertCanSeeTableRecords([$category, $other])
        ->assertTableColumnStateSet('projects_count', 3, $category)
        ->assertTableColumnStateSet('projects_count', 0, $other);
});

test('categories can be searched by name', function () {
    $keuken = Category::factory()->create(['name' => 'Keukens']);
    $badkamer = Category::factory()->create(['name' => 'Badkamers']);

    Livewire::test(ListCategories::class)
        ->searchTable('Keuk')
        ->assertCanSeeTableRecords([$keuken])
        ->assertCanNotSeeTableRecords([$badkamer]);
});

test('a category can be created with a generated slug', function () {
    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'Woonkamers en suites'])
        ->assertSchemaStateSet(['slug' => 'woonkamers-en-suites'])
        ->call('create')
        ->assertNotified()
        ->assertHasNoFormErrors()
        ->assertRedirect();

    $this->assertDatabaseHas(Category::class, [
        'name' => 'Woonkamers en suites',
        'slug' => 'woonkamers-en-suites',
    ]);
});

test('creating a category validates required name and unique slug', function () {
    Category::factory()->create(['slug' => 'keukens']);

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => null, 'slug' => 'keukens'])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required', 'slug' => 'unique'])
        ->assertNotNotified();
});

test('a category can be edited', function () {
    $category = Category::factory()->create(['slug' => 'keukens']);

    Livewire::test(EditCategory::class, ['record' => $category->id])
        ->fillForm(['name' => 'Keukens & bijkeukens'])
        ->call('save')
        ->assertNotified()
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(Category::class, [
        'id' => $category->id,
        'name' => 'Keukens & bijkeukens',
        'slug' => 'keukens',
    ]);
});

test('an imported category with an encoded slug can be saved', function () {
    $category = Category::factory()->create(['slug' => 'categorie%c3%abn']);

    Livewire::test(EditCategory::class, ['record' => $category->id])
        ->fillForm(['name' => 'Categorieën'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($category->fresh()->slug)->toBe('categorie%c3%abn');
});
