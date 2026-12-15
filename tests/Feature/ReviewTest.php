<?php

use App\Models\Review;
use Carbon\CarbonImmutable;

test('the factory creates a visible review with a valid rating', function () {
    $review = Review::factory()->create();

    expect($review->is_visible)->toBeTrue()
        ->and($review->rating)->toBeInt()->toBeBetween(Review::MinRating, Review::MaxRating)
        ->and($review->reviewed_at)->toBeInstanceOf(CarbonImmutable::class)
        ->and($review->author_name)->not->toBeEmpty()
        ->and($review->body)->not->toBeEmpty();
});

test('the hidden factory state hides the review', function () {
    expect(Review::factory()->hidden()->create()->is_visible)->toBeFalse();
});

test('the visible scope only returns visible reviews', function () {
    $visible = Review::factory()->create();
    Review::factory()->hidden()->create();

    expect(Review::query()->visible()->pluck('id')->all())->toBe([$visible->id]);
});

test('the ordered scope sorts by sort order first and newest review second', function () {
    $older = Review::factory()->create(['sort_order' => 1, 'reviewed_at' => '2024-01-01']);
    $newer = Review::factory()->create(['sort_order' => 1, 'reviewed_at' => '2025-06-01']);
    $first = Review::factory()->create(['sort_order' => 0, 'reviewed_at' => '2023-01-01']);

    expect(Review::query()->ordered()->pluck('id')->all())
        ->toBe([$first->id, $newer->id, $older->id]);
});

test('a review is converted to a card for the website', function () {
    $review = Review::factory()->create([
        'author_name' => 'Anne de Vries',
        'rating' => 5,
        'body' => 'Fijne samenwerking!',
        'reviewed_at' => '2025-03-14',
    ]);

    expect($review->toCard())->toBe([
        'author_name' => 'Anne de Vries',
        'rating' => 5,
        'body' => 'Fijne samenwerking!',
        'reviewed_at' => '2025-03-14',
    ]);
});
