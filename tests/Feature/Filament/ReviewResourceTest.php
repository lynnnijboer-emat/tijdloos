<?php

use App\Filament\Resources\Reviews\Pages\CreateReview;
use App\Filament\Resources\Reviews\Pages\EditReview;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('the reviews index page renders', function () {
    $this->get('/admin/reviews')->assertOk()->assertSee('Recensies');
});

test('reviews are listed by sort order', function () {
    $last = Review::factory()->create(['sort_order' => 2]);
    $first = Review::factory()->create(['sort_order' => 1]);

    Livewire::test(ListReviews::class)
        ->assertCanSeeTableRecords([$first, $last], inOrder: true);
});

test('reviews can be filtered by visibility', function () {
    $visible = Review::factory()->create();
    $hidden = Review::factory()->hidden()->create();

    Livewire::test(ListReviews::class)
        ->filterTable('is_visible', false)
        ->assertCanSeeTableRecords([$hidden])
        ->assertCanNotSeeTableRecords([$visible]);
});

test('reviews can be searched by author name', function () {
    $anne = Review::factory()->create(['author_name' => 'Anne de Vries']);
    $bram = Review::factory()->create(['author_name' => 'Bram Jansen']);

    Livewire::test(ListReviews::class)
        ->searchTable('Anne')
        ->assertCanSeeTableRecords([$anne])
        ->assertCanNotSeeTableRecords([$bram]);
});

test('reviews can be hidden from the table', function () {
    $review = Review::factory()->create();

    Livewire::test(ListReviews::class)
        ->call('updateTableColumnState', 'is_visible', (string) $review->id, false);

    expect($review->fresh()->is_visible)->toBeFalse();
});

test('reviews can be reordered', function () {
    $first = Review::factory()->create(['sort_order' => 1]);
    $second = Review::factory()->create(['sort_order' => 2]);

    Livewire::test(ListReviews::class)
        ->call('reorderTable', [(string) $second->id, (string) $first->id]);

    expect($second->fresh()->sort_order)->toBe(1)
        ->and($first->fresh()->sort_order)->toBe(2);
});

test('a review can be created', function () {
    Livewire::test(CreateReview::class)
        ->fillForm([
            'author_name' => 'Anne de Vries',
            'rating' => 4,
            'body' => 'Mooi advies en een fijne samenwerking.',
            'reviewed_at' => '2025-03-14',
            'is_visible' => true,
        ])
        ->call('create')
        ->assertNotified()
        ->assertHasNoFormErrors()
        ->assertRedirect();

    $review = Review::query()->sole();

    expect($review->author_name)->toBe('Anne de Vries')
        ->and($review->rating)->toBe(4)
        ->and($review->body)->toBe('Mooi advies en een fijne samenwerking.')
        ->and($review->reviewed_at->toDateString())->toBe('2025-03-14')
        ->and($review->is_visible)->toBeTrue();
});

test('a new review defaults to five stars, today and visible', function () {
    Livewire::test(CreateReview::class)
        ->assertSchemaStateSet([
            'rating' => Review::MaxRating,
            'reviewed_at' => now()->toDateString(),
            'is_visible' => true,
        ]);
});

test('creating a review validates its fields', function () {
    Livewire::test(CreateReview::class)
        ->fillForm([
            'author_name' => null,
            'rating' => 6,
            'body' => null,
            'reviewed_at' => now()->addWeek()->toDateString(),
        ])
        ->call('create')
        ->assertHasFormErrors([
            'author_name' => 'required',
            'rating' => 'in',
            'body' => 'required',
            'reviewed_at' => 'before_or_equal',
        ])
        ->assertNotNotified();

    expect(Review::query()->count())->toBe(0);
});

test('a review can be edited', function () {
    $review = Review::factory()->create(['rating' => 5, 'is_visible' => true]);

    Livewire::test(EditReview::class, ['record' => $review->id])
        ->fillForm([
            'author_name' => 'Bram Jansen',
            'rating' => 3,
            'is_visible' => false,
        ])
        ->call('save')
        ->assertNotified()
        ->assertHasNoFormErrors();

    $review->refresh();

    expect($review->author_name)->toBe('Bram Jansen')
        ->and($review->rating)->toBe(3)
        ->and($review->is_visible)->toBeFalse();
});

test('an out of range rating does not break the reviews table', function () {
    $review = Review::factory()->create();
    DB::table('reviews')->where('id', $review->id)->update(['rating' => 7]);

    Livewire::test(ListReviews::class)
        ->assertCanSeeTableRecords([$review])
        ->assertSee('★★★★★');
});
