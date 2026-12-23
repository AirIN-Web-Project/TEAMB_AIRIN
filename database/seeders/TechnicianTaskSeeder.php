<?php

namespace Database\Seeders;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data for PBI-32 to PBI-34: a technician with repair tasks in progress.
 */
class TechnicianTaskSeeder extends Seeder
{
    public function run(): void
    {
        $technician = User::firstOrCreate(
            ['email' => 'andi@airin.test'],
            [
                'name' => 'Andi',
                'password' => Hash::make('password'),
                'role' => 'technician',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $resident = User::where('role', 'resident')->first()
            ?? User::factory()->create(['role' => 'resident']);

        $region = Region::where('code', 'CLD-01-0302')->first() ?? Region::first();

        $tasks = [
            ['AIR-261011-018', 'Pipe leak', 'Pipe leak', 'urgent', 'Water has been seeping from the pipe joint in front of the house since this morning.'],
            ['AIR-261011-021', 'Turbid water', 'Turbid water', 'medium', 'The water coming out of the tap is brownish.'],
        ];

        foreach ($tasks as [$ticket, $categoryName, $title, $priority, $description]) {
            $category = IssueCategory::where('name', $categoryName)->first() ?? IssueCategory::first();

            Report::updateOrCreate(
                ['ticket_number' => $ticket],
                [
                    'resident_id' => $resident->id,
                    'region_id' => $region->id,
                    'category_id' => $category->id,
                    'title' => $title,
                    'description' => $description,
                    'address' => 'Jl. Sukamaju No. 12',
                    'priority' => $priority,
                    'status' => ReportStatus::InProgress->value,
                    'technician_id' => $technician->id,
                    'repair_notes' => null,
                    'repair_photo_path' => null,
                    'repair_photo_name' => null,
                    'completed_at' => null,
                    'postpone_reason' => null,
                    'postponed_at' => null,
                ]
            );
        }
    }
}
