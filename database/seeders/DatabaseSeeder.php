<?php

namespace Database\Seeders;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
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

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $region = Region::factory()->create(['code' => 'CLD', 'name' => 'Cilodong']);

        $categories = collect(['No Water Supply', 'Turbid Water', 'Odorous Water', 'Pipe Leak'])
            ->map(fn (string $name) => IssueCategory::factory()->create(['name' => $name]));

        foreach (ReportStatus::cases() as $daysAgo => $status) {
            Report::factory()
                ->for($user, 'resident')
                ->for($region)
                ->for($categories->random(), 'category')
                ->create(['status' => $status, 'created_at' => now()->subDays($daysAgo)]);
        }
    }
}
