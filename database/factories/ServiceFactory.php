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
            'image_path' => null,
            'sort_order' => 0,
        ];
    }
}
