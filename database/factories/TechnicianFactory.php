<?php

namespace Database\Factories;

use App\Models\Region;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Technician>
 */
class TechnicianFactory extends Factory
{
    protected $model = Technician::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'technician']),
            'name' => fn (array $attributes) => User::find($attributes['user_id'])->name ?? fake()->name(),
            'email' => fn (array $attributes) => User::find($attributes['user_id'])->email ?? fake()->unique()->safeEmail(),
            'region_id' => Region::query()->first()->id ?? 1,
            'is_active' => true,
            'is_available' => true,
            'availability' => 'available',
            'max_active_tasks' => 3,
        ];
    }

    public function unavailable(): static
    {
        return $this->state(fn () => [
            'is_available' => false,
            'availability' => 'unavailable',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
            'is_available' => false,
            'availability' => 'unavailable',
        ]);
    }
}
