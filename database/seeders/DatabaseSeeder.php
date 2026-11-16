<?php

namespace Database\Seeders;

use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $dago = Region::firstOrCreate(
            ['code' => 'DGO'],
            ['name' => 'Dago', 'level' => 'district'],
        );

        Region::firstOrCreate(
            ['code' => 'DGO-RW03'],
            ['parent_id' => $dago->id, 'name' => 'RW 03', 'level' => 'neighborhood_unit'],
        );

        $sukmajaya = Region::firstOrCreate(
            ['code' => 'SKM'],
            ['name' => 'Sukmajaya', 'level' => 'district'],
        );

        Region::firstOrCreate(
            ['code' => 'SKM-RW01'],
            ['parent_id' => $sukmajaya->id, 'name' => 'RW 01', 'level' => 'neighborhood_unit'],
        );

        $categories = [
            ['name' => 'No Water Supply', 'description' => 'No water is flowing to the property', 'default_priority' => 'urgent', 'target_hours' => 6],
            ['name' => 'Turbid Water', 'description' => 'The water is cloudy or discolored', 'default_priority' => 'high', 'target_hours' => 12],
            ['name' => 'Odorous Water', 'description' => 'The water has an unusual smell', 'default_priority' => 'high', 'target_hours' => 12],
            ['name' => 'Pipe Leak', 'description' => 'Water is leaking from a pipe or meter', 'default_priority' => 'medium', 'target_hours' => 24],
        ];

        foreach ($categories as $category) {
            IssueCategory::firstOrCreate(['name' => $category['name']], $category + ['is_active' => true]);
        }
    }
}
