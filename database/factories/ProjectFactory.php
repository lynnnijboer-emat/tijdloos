<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'wordpress_id' => null,
            'title' => rtrim($title, '.'),
            'slug' => Str::slug($title),
            'content' => '<p>'.fake()->paragraph().'</p>',
            'cover_image_path' => null,
            'seo_title' => null,
            'seo_description' => null,
            'seo_image' => null,
            'published_at' => now()->subDay(),
        ];
    }
}
