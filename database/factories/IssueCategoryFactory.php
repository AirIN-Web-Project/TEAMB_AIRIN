<?php

namespace Database\Factories;

use App\Models\IssueCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IssueCategory>
 */
class IssueCategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'default_priority' => 'medium',
            'target_hours' => 24,
            'is_active' => true,
        ];
    }
}
