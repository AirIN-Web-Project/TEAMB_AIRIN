<?php

namespace Database\Seeders;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class Pbi35StatusTimelineSeeder extends Seeder
{
    public function run(): void
    {
        $region = Region::firstOrCreate(
            ['name' => 'Cilodong'],
            [
                'code' => 'CLD-DEMO',
                'level' => 'district',
            ]
        );

        $category = IssueCategory::firstOrCreate(
            ['name' => 'Pipe Leak'],
            [
                'description' => 'Leakage on a water distribution pipe',
                'default_priority' => 'urgent',
                'target_hours' => 6,
                'is_active' => true,
            ]
        );

        $resident = User::firstOrCreate(
            ['email' => 'dina.pratiwi@airin.demo'],
            [
                'name' => 'Dina Pratiwi',
                'password' => Hash::make('password'),
                'region_id' => $region->id,
                'role' => 'resident',
                'is_active' => true,
            ]
        );

        $officer = User::firstOrCreate(
            ['email' => 'ari.hidayat@airin.demo'],
            [
                'name' => 'Arif Hidayat',
                'password' => Hash::make('password'),
                'role' => 'officer',
                'is_active' => true,
            ]
        );

        $technician = User::firstOrCreate(
            ['email' => 'budi.santoso@airin.demo'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'region_id' => $region->id,
                'role' => 'technician',
                'is_active' => true,
            ]
        );

        $report = Report::updateOrCreate(
            ['ticket_number' => 'AIR-261008-012'],
            [
                'resident_id' => $resident->id,
                'region_id' => $region->id,
                'category_id' => $category->id,
                'address' => 'Jl. Melati No. 18, RT 03/RW 02',
                'detailed_address' => 'Jl. Melati No. 18, RT 03/RW 02',
                'reporter_name' => $resident->name,
                'description' => 'Pipe connection leak and low water pressure.',
                'status' => ReportStatus::Completed,
                'priority' => 'urgent',
                'created_at' => '2026-10-08 00:45:00',
            ]
        );

        $changes = [
            [null, ReportStatus::Pending, $resident->id, '2026-10-08 00:45:00', 'Report submitted.'],
            [ReportStatus::Pending, ReportStatus::Accepted, $officer->id, '2026-10-08 02:10:00', 'Report verified and accepted.'],
            [ReportStatus::Accepted, ReportStatus::Assigned, $officer->id, '2026-10-08 03:00:00', 'Assigned to Budi Santoso, Cilodong repair team.'],
            [ReportStatus::Assigned, ReportStatus::InProgress, $technician->id, '2026-10-09 01:30:00', 'Pipe connection inspection and repair started.'],
            [ReportStatus::InProgress, ReportStatus::Completed, $technician->id, '2026-10-12 05:22:00', 'Pipe connection repaired and water pressure checked.'],
        ];

        foreach ($changes as [$from, $to, $changedBy, $createdAt, $note]) {
            $report->statusHistories()->updateOrCreate(
                ['from_status' => $from, 'to_status' => $to],
                [
                    'changed_by' => $changedBy,
                    'note' => $note,
                    'created_at' => $createdAt,
                ]
            );
        }
    }
}
