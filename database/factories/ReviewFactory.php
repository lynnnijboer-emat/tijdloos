<?php

namespace Database\Factories;

use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'author_name' => fake()->name(),
            'rating' => fake()->numberBetween(Review::MinRating, Review::MaxRating),
            'body' => fake()->paragraph(),
            'reviewed_at' => fake()->dateTimeBetween('-2 years')->format('Y-m-d'),
            'is_visible' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * A review that is hidden from the website.
     */
    public function hidden(): static
    {
        return $this->state(fn (): array => ['is_visible' => false]);
    }
}
