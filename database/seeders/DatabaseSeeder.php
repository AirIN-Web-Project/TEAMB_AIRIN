<?php

namespace Database\Seeders;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $cilodong = Region::create([
            'parent_id' => null,
            'code' => 'CLD',
            'name' => 'Cilodong',
            'level' => 'district',
        ]);

        $sukamaju = Region::create([
            'parent_id' => $cilodong->id,
            'code' => 'CLD-01',
            'name' => 'Sukamaju',
            'level' => 'sub_district',
        ]);

        Region::create([
            'parent_id' => $sukamaju->id,
            'code' => 'CLD-01-0302',
            'name' => 'RT 03/RW 02',
            'level' => 'neighborhood_unit',
        ]);

        Region::create([
            'parent_id' => $sukamaju->id,
            'code' => 'CLD-01-0504',
            'name' => 'RT 05/RW 04',
            'level' => 'neighborhood_unit',
        ]);

        User::create([
            'region_id' => null,
            'name' => 'Siti Nabila',
            'email' => 'admin@airin.id',
            'phone' => '081234567890',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Admin demo account for PBI-05+. Password: password
        User::firstOrCreate(
            ['email' => 'admin@airin.test'],
            [
                'name' => 'Siti Nabila',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        // Seed initial issue categories for demo/testing (PBI-06)
        $categories = [
            [
                'name' => 'No water',
                'description' => 'Water supply stopped in service area',
                'default_priority' => 'high',
                'target_hours' => 12,
                'is_active' => true,
            ],
            [
                'name' => 'Turbid water',
                'description' => 'Water is discolored or contains sediment',
                'default_priority' => 'medium',
                'target_hours' => 24,
                'is_active' => true,
            ],
            [
                'name' => 'Smelly water',
                'description' => 'Unusual odor in received water',
                'default_priority' => 'low',
                'target_hours' => 48,
                'is_active' => false,
            ],
            [
                'name' => 'Pipe leak',
                'description' => 'Leakage on joint or distribution pipe',
                'default_priority' => 'urgent',
                'target_hours' => 6,
                'is_active' => true,
            ],
        ];

        foreach ($categories as $cat) {
            IssueCategory::firstOrCreate(
                ['name' => $cat['name']],
                $cat
            );
        }

        // Resident with one sample report in every status (PBI-17 to PBI-20).
        $resident = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'region_id' => $sukamaju->id,
            'role' => 'resident',
        ]);

        $officer = User::factory()->create([
            'name' => 'Sample Officer',
            'email' => 'officer@example.com',
            'role' => 'officer',
        ]);

        $activeCategories = IssueCategory::where('is_active', true)->get();

        foreach (ReportStatus::cases() as $daysAgo => $status) {
            $report = Report::factory()
                ->for($resident, 'resident')
                ->for($sukamaju)
                ->for($activeCategories->random(), 'category')
                ->create(['status' => $status, 'created_at' => now()->subDays($daysAgo)]);

            $this->seedProgress($report, $resident, $officer);
        }
    }

    /**
     * Record the status changes that lead to the report's current status.
     */
    protected function seedProgress(Report $report, User $resident, User $officer): void
    {
        $steps = match ($report->status) {
            ReportStatus::Pending => [],
            ReportStatus::Accepted, ReportStatus::Rejected, ReportStatus::Cancelled => [$report->status],
            ReportStatus::Assigned => [ReportStatus::Accepted, ReportStatus::Assigned],
            ReportStatus::InProgress => [ReportStatus::Accepted, ReportStatus::Assigned, ReportStatus::InProgress],
            ReportStatus::Completed => [ReportStatus::Accepted, ReportStatus::Assigned, ReportStatus::InProgress, ReportStatus::Completed],
            ReportStatus::Closed => [ReportStatus::Accepted, ReportStatus::Assigned, ReportStatus::InProgress, ReportStatus::Completed, ReportStatus::Closed],
        };

        $report->statusHistories()->forceCreate([
            'changed_by' => $resident->id,
            'to_status' => ReportStatus::Pending,
            'created_at' => $report->created_at,
        ]);

        $from = ReportStatus::Pending;

        foreach ($steps as $hours => $to) {
            $report->statusHistories()->forceCreate([
                'changed_by' => $to === ReportStatus::Cancelled ? $resident->id : $officer->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $to === ReportStatus::Rejected ? 'The location is outside the service area.' : null,
                'created_at' => $report->created_at->addHours($hours + 1),
            ]);

            $from = $to;
        }
    }
}
