<?php

namespace Database\Factories;

use App\Enums\ServiceAudience;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->words(2, true);

        return [
            'wordpress_id' => null,
            'title' => ucfirst($title),
            'slug' => Str::slug($title),
            'audience' => ServiceAudience::Private,
            'description' => '<p>'.fake()->paragraph().'</p>',
            'expectations' => [fake()->sentence(), fake()->sentence()],
            'features' => [fake()->sentence(), fake()->sentence()],
            'details_heading' => null,
            'details' => null,
            'price_title' => null,
            'price_subtitle' => null,
            'price' => null,
            'price_features' => null,
            'faqs' => null,
            'image_path' => null,
            'seo_title' => null,
            'seo_description' => null,
            'seo_image' => null,
            'sort_order' => 0,
        ];
    }

    /**
     * A service with an extra explanatory section below the intro.
     */
    public function withDetails(): static
    {
        return $this->state(fn (): array => [
            'details_heading' => 'Wat houdt het in?',
            'details' => '<p>'.fake()->paragraph().'</p>',
        ]);
    }

    /**
     * A service with a price card.
     */
    public function withPriceCard(): static
    {
        return $this->state(fn (): array => [
            'price_title' => 'Plattegrond scan',
            'price_subtitle' => 'Eenmalige check, blijvend resultaat',
            'price' => '125.00',
            'price_features' => ['Persoonlijk en eerlijk advies', 'Inzicht in verbeterpunten en kansen'],
        ]);
    }

    /**
     * A service with frequently asked questions.
     */
    public function withFaqs(): static
    {
        return $this->state(fn (): array => [
            'faqs' => [
                ['question' => 'Hoe lang duurt een adviesgesprek?', 'answer' => 'Een gesprek duurt ongeveer twee uur.'],
                ['question' => 'Kom je ook bij mij thuis?', 'answer' => 'Ja, ik kom bij je langs.'],
            ],
        ]);
    }
}
