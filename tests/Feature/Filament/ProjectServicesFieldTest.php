<?php

use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('services can be linked to a new project', function () {
    $services = Service::factory()->count(2)->create();

    Livewire::test(CreateProject::class)
        ->fillForm([
            'title' => 'Woonkamer Enschede',
            'slug' => 'woonkamer-enschede',
            'services' => $services->modelKeys(),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $project = Project::query()->where('slug', 'woonkamer-enschede')->sole();

    expect($project->services->modelKeys())->toEqualCanonicalizing($services->modelKeys());
});

test('the services of a project can be changed', function () {
    [$kept, $removed, $added] = Service::factory()->count(3)->create();
    $project = Project::factory()->create();
    $project->services()->attach([$kept->id, $removed->id]);

    Livewire::test(EditProject::class, ['record' => $project->id])
        ->assertSchemaStateSet(['services' => [$kept->id, $removed->id]])
        ->fillForm(['services' => [$kept->id, $added->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($project->services()->pluck('services.id')->all())->toEqualCanonicalizing([$kept->id, $added->id]);
});

test('the services field shows the audience next to the service title', function () {
    $service = Service::factory()->create(['title' => 'Advies aan huis', 'audience' => 'zakelijk']);

    Livewire::test(CreateProject::class)
        ->assertFormFieldExists('services', fn ($field): bool => $field->getLabel() === 'Diensten'
            && $field->getOptions() === [$service->id => 'Advies aan huis (Zakelijk)']);
});
