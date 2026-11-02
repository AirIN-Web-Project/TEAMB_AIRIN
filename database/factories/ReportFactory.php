<?php

namespace Database\Factories;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_number' => 'AIR-'.now()->format('ymd').'-'.fake()->unique()->numerify('###'),
            'resident_id' => User::factory(),
            'region_id' => Region::factory(),
            'category_id' => IssueCategory::factory(),
            'description' => fake()->sentence(),
            'address' => fake()->address(),
            'status' => ReportStatus::Pending,
        ];
    }
}
