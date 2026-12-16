<?php

use App\Enums\ServiceAudience;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('the services index page renders', function () {
    $this->get('/admin/services')->assertOk()->assertSee('Diensten');
});

test('services are listed by sort order', function () {
    $last = Service::factory()->create(['sort_order' => 2]);
    $first = Service::factory()->create(['sort_order' => 1]);

    Livewire::test(ListServices::class)
        ->assertCanSeeTableRecords([$first, $last], inOrder: true);
});

test('services can be filtered by audience', function () {
    $private = Service::factory()->create(['audience' => ServiceAudience::Private]);
    $business = Service::factory()->create(['audience' => ServiceAudience::Business]);

    Livewire::test(ListServices::class)
        ->filterTable('audience', ServiceAudience::Business->value)
        ->assertCanSeeTableRecords([$business])
        ->assertCanNotSeeTableRecords([$private]);
});

test('imported wordpress images are shown in the table', function () {
    Storage::fake('public');
    Storage::disk('public')->put('wordpress/2023/05/keuken.jpg', 'image');
    $service = Service::factory()->create(['image_path' => 'wordpress/2023/05/keuken.jpg']);

    Livewire::test(ListServices::class)
        ->assertTableColumnStateSet('image_path', 'wordpress/2023/05/keuken.jpg', $service)
        ->assertSee(Storage::disk('public')->url('wordpress/2023/05/keuken.jpg'), escape: false);
});

test('services can be reordered', function () {
    $first = Service::factory()->create(['sort_order' => 1]);
    $second = Service::factory()->create(['sort_order' => 2]);
    $third = Service::factory()->create(['sort_order' => 3]);

    Livewire::test(ListServices::class)
        ->call('reorderTable', [(string) $third->id, (string) $first->id, (string) $second->id]);

    expect($third->fresh()->sort_order)->toBe(1)
        ->and($first->fresh()->sort_order)->toBe(2)
        ->and($second->fresh()->sort_order)->toBe(3);
});

test('a service can be created', function () {
    Storage::fake('public');
    Service::factory()->create(['sort_order' => 4]);

    Livewire::test(CreateService::class)
        ->fillForm([
            'title' => 'Interieuradvies aan huis',
            'audience' => ServiceAudience::Private->value,
            'description' => '<p>Persoonlijk advies.</p>',
            'expectations' => [['item' => 'Een huisbezoek'], ['item' => 'Een moodboard']],
            'features' => [['item' => '2 uur'], ['item' => 'Inclusief verslag']],
            'image_path' => UploadedFile::fake()->image('advies.jpg'),
        ])
        ->assertSchemaStateSet(['slug' => 'interieuradvies-aan-huis'])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified()
        ->assertRedirect();

    $service = Service::query()->where('slug', 'interieuradvies-aan-huis')->sole();

    expect($service->title)->toBe('Interieuradvies aan huis')
        ->and($service->audience)->toBe(ServiceAudience::Private)
        ->and($service->sort_order)->toBe(5)
        ->and($service->expectations)->toBe(['Een huisbezoek', 'Een moodboard'])
        ->and($service->features)->toBe(['2 uur', 'Inclusief verslag'])
        ->and($service->image_path)->toStartWith('services/');

    Storage::disk('public')->assertExists($service->image_path);
});

test('creating a service validates required fields and unique slug', function () {
    Service::factory()->create(['slug' => 'bestaande-dienst']);

    Livewire::test(CreateService::class)
        ->fillForm([
            'title' => null,
            'slug' => 'bestaande-dienst',
            'audience' => null,
        ])
        ->call('create')
        ->assertHasFormErrors([
            'title' => 'required',
            'slug' => 'unique',
            'audience' => 'required',
        ])
        ->assertNotNotified();
});

test('a service can be edited without changing its slug or imported image', function () {
    Storage::fake('public');
    Storage::disk('public')->put('wordpress/2023/05/keuken.jpg', 'image');
    $service = Service::factory()->create([
        'slug' => 'vaste-slug',
        'image_path' => 'wordpress/2023/05/keuken.jpg',
    ]);

    Livewire::test(EditService::class, ['record' => $service->id])
        ->fillForm([
            'title' => 'Nieuwe titel',
            'audience' => ServiceAudience::Business->value,
        ])
        ->assertSchemaStateSet(['slug' => 'vaste-slug'])
        ->call('save')
        ->assertNotified()
        ->assertHasNoFormErrors();

    $service->refresh();

    expect($service->title)->toBe('Nieuwe titel')
        ->and($service->slug)->toBe('vaste-slug')
        ->and($service->audience)->toBe(ServiceAudience::Business)
        ->and($service->image_path)->toBe('wordpress/2023/05/keuken.jpg');
});

test('expectations and features stay a list of strings after an edit round trip', function () {
    $service = Service::factory()->create([
        'expectations' => ['Eerste punt', 'Tweede punt'],
        'features' => ['Eigenschap'],
    ]);

    Livewire::test(EditService::class, ['record' => $service->id])
        ->fillForm([
            'expectations' => [['item' => 'Eerste punt'], ['item' => 'Tweede punt'], ['item' => 'Derde punt']],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $raw = DB::table('services')->where('id', $service->id)->first();

    expect(json_decode($raw->expectations, true))->toBe(['Eerste punt', 'Tweede punt', 'Derde punt'])
        ->and(json_decode($raw->features, true))->toBe(['Eigenschap'])
        ->and($service->fresh()->expectations)->toBeList();
});

test('editing keeps an imported image path even when the file is missing from the disk', function () {
    Storage::fake('public');
    $service = Service::factory()->create(['image_path' => 'wordpress/2023/05/ontbreekt.jpg']);

    Livewire::test(EditService::class, ['record' => $service->id])
        ->fillForm(['title' => 'Nieuwe titel'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($service->fresh()->image_path)->toBe('wordpress/2023/05/ontbreekt.jpg');
});

test('imported services with long list items and encoded slugs can be saved', function () {
    $longItem = str_repeat('Lange omschrijving ', 20);
    $service = Service::factory()->create([
        'slug' => 'woonkamer-%c3%a9n-keuken',
        'expectations' => [$longItem],
    ]);

    Livewire::test(EditService::class, ['record' => $service->id])
        ->fillForm(['title' => 'Nieuwe titel'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($service->fresh()->expectations)->toBe([$longItem])
        ->and($service->fresh()->slug)->toBe('woonkamer-%c3%a9n-keuken');
});

test('the details section and price card can be edited', function () {
    $service = Service::factory()->create();

    Livewire::test(EditService::class, ['record' => $service->id])
        ->fillForm([
            'details_heading' => 'Hoe werkt het?',
            'details' => '<p>Ik kom langs.</p>',
            'price_title' => 'Plattegrond scan',
            'price_subtitle' => 'Eenmalige check',
            'price' => '125.50',
            'price_features' => [['item' => 'Persoonlijk advies'], ['item' => 'Inclusief verslag']],
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $service->refresh();

    expect($service->details_heading)->toBe('Hoe werkt het?')
        ->and($service->details)->toContain('Ik kom langs.')
        ->and($service->price_title)->toBe('Plattegrond scan')
        ->and($service->price_subtitle)->toBe('Eenmalige check')
        ->and($service->price)->toBe('125.50')
        ->and($service->price_features)->toBe(['Persoonlijk advies', 'Inclusief verslag']);
});

test('a negative price is rejected', function () {
    $service = Service::factory()->create();

    Livewire::test(EditService::class, ['record' => $service->id])
        ->fillForm(['price' => '-5'])
        ->call('save')
        ->assertHasFormErrors(['price' => 'min']);
});

test('the seo title, meta description and share image of a service can be edited', function () {
    Storage::fake('public');
    $service = Service::factory()->create();

    Livewire::test(EditService::class, ['record' => $service->id])
        ->fillForm([
            'seo_title' => 'Interieuradvies aan huis in Twente',
            'seo_description' => 'Persoonlijk interieuradvies bij jou thuis, met een helder verslag.',
            'seo_image' => [UploadedFile::fake()->image('delen.jpg', 1200, 630)],
        ])
        ->call('save')
        ->assertNotified()
        ->assertHasNoFormErrors();

    $service->refresh();

    expect($service->seo_title)->toBe('Interieuradvies aan huis in Twente')
        ->and($service->seo_description)->toBe('Persoonlijk interieuradvies bij jou thuis, met een helder verslag.')
        ->and($service->seo_image)->toStartWith('services/seo/');

    Storage::disk('public')->assertExists((string) $service->seo_image);
});

test('the meta description of a service is at most 160 characters', function () {
    $service = Service::factory()->create();

    Livewire::test(EditService::class, ['record' => $service->id])
        ->fillForm(['seo_description' => str_repeat('a', 161)])
        ->call('save')
        ->assertHasFormErrors(['seo_description' => 'max'])
        ->assertNotNotified();
});

test('line breaks and extra spaces in the meta description are collapsed when saving', function () {
    $service = Service::factory()->create();

    Livewire::test(EditService::class, ['record' => $service->id])
        ->fillForm(['seo_description' => "  Persoonlijk advies\n\nbij jou   thuis.  "])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($service->fresh()?->seo_description)->toBe('Persoonlijk advies bij jou thuis.');
});
