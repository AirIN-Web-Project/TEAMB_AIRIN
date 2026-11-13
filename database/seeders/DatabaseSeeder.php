<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Regular test user (unchanged).
        User::factory()->create([
            'name'  => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Admin demo account for PBI-05+. Password: password
        User::firstOrCreate(
            ['email' => 'admin@airin.test'],
            [
                'name'              => 'Siti Nabila',
                'password'          => Hash::make('password'),
                'role'              => 'admin',
                'email_verified_at' => now(),
            ]
        );

        // Seed initial issue categories for demo/testing (PBI-06)
        $categories = [
            [
                'name'             => 'No water',
                'description'      => 'Water supply stopped in service area',
                'default_priority' => 'high',
                'target_hours'     => 12,
                'is_active'        => true,
            ],
            [
                'name'             => 'Turbid water',
                'description'      => 'Water is discolored or contains sediment',
                'default_priority' => 'medium',
                'target_hours'     => 24,
                'is_active'        => true,
            ],
            [
                'name'             => 'Smelly water',
                'description'      => 'Unusual odor in received water',
                'default_priority' => 'low',
                'target_hours'     => 48,
                'is_active'        => false,
            ],
            [
                'name'             => 'Pipe leak',
                'description'      => 'Leakage on joint or distribution pipe',
                'default_priority' => 'urgent',
                'target_hours'     => 6,
                'is_active'        => true,
            ],
        ];

        foreach ($categories as $cat) {
            \App\Models\IssueCategory::firstOrCreate(
                ['name' => $cat['name']],
                $cat
            );
        }
    }
}
