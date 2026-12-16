<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectComparison;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectComparison>
 */
class ProjectComparisonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'before_path' => 'projects/comparisons/'.fake()->uuid().'.jpg',
            'after_path' => 'projects/comparisons/'.fake()->uuid().'.jpg',
            'caption' => fake()->randomElement(['Woonkamer', 'Keuken', 'Slaapkamer', null]),
            'sort_order' => 0,
        ];
    }
}
