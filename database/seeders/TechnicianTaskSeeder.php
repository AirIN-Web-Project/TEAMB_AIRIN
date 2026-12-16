<?php

namespace Database\Seeders;

use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\Task;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TechnicianTaskSeeder extends Seeder
{
    public function run(): void
    {
        $region = Region::first() ?? Region::create([
            'code' => 'CLD-01-0302',
            'name' => 'RT 03/RW 02',
            'level' => 'neighborhood_unit',
        ]);

        $category = IssueCategory::first() ?? IssueCategory::create([
            'name' => 'Air berbau',
            'description' => 'Bau tidak normal pada air yang diterima',
            'default_priority' => 'urgent',
            'target_hours' => 6,
            'is_active' => true,
        ]);

        $resident = User::where('role', 'resident')->first() ?? User::create([
            'name' => 'Rudi Hartono',
            'email' => 'rudi.warga@airin.id',
            'phone' => '081234562741',
            'password' => Hash::make('password'),
            'role' => 'resident',
            'region_id' => $region->id,
            'is_active' => true,
        ]);

        $officer = User::where('role', 'officer')->first() ?? User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi.officer@airin.id',
            'password' => Hash::make('password'),
            'role' => 'officer',
            'is_active' => true,
        ]);

        $techUser = User::firstOrCreate(
            ['email' => 'andi.teknisi@airin.id'],
            [
                'name' => 'Andi Saputra',
                'password' => Hash::make('password'),
                'role' => 'technician',
                'is_active' => true,
            ]
        );

        $technician = Technician::firstOrCreate(
            ['user_id' => $techUser->id],
            [
                'name' => 'Andi Saputra',
                'email' => 'andi.teknisi@airin.id',
                'region_id' => $region->id,
                'is_active' => true,
                'is_available' => true,
                'availability' => 'available',
                'max_active_tasks' => 3,
            ]
        );

        // $technician = Technician::firstOrCreate(
        //     ['user_id' => $techUser->id],
        //     [
        //         'region_id' => $region->id,
        //         'availability' => 'available',
        //         'max_active_tasks' => 3,
        //     ]
        // );

        $samples = [
            ['ticket' => 'AIR-261010-021', 'status' => 'assigned', 'priority' => 'urgent', 'hours' => 3],
            ['ticket' => 'AIR-261008-012', 'status' => 'in_progress', 'priority' => 'medium', 'hours' => 17],
            ['ticket' => 'AIR-260928-021', 'status' => 'completed', 'priority' => 'high', 'hours' => -24],
        ];

        foreach ($samples as $sample) {
            $report = Report::firstOrCreate(
                ['ticket_number' => $sample['ticket']],
                [
                    'resident_id' => $resident->id,
                    'region_id' => $region->id,
                    'category_id' => $category->id,
                    'description' => 'Air dari keran berbau seperti karat dan sedikit amis sejak kemarin sore.',
                    'address' => 'Jl. Kenanga No. 5, RT 01/RW 04, Kel. Sukamaju',
                    'priority' => $sample['priority'],
                    'status' => $sample['status'],
                ]
            );

            ReportStatusHistory::firstOrCreate(
                ['report_id' => $report->id, 'to_status' => 'pending'],
                ['changed_by' => $resident->id, 'from_status' => null, 'note' => 'Laporan diajukan']
            );

            ReportStatusHistory::firstOrCreate(
                ['report_id' => $report->id, 'to_status' => 'assigned'],
                ['changed_by' => $officer->id, 'from_status' => 'accepted', 'note' => 'Ditugaskan kepada teknisi']
            );

            Task::firstOrCreate(
                ['report_id' => $report->id, 'technician_id' => $technician->id],
                [
                    'assigned_by' => $officer->id,
                    'deadline' => now()->addHours($sample['hours']),
                    'status' => $sample['status'],
                    'started_at' => in_array($sample['status'], ['in_progress', 'completed']) ? now()->subHours(2) : null,
                    'finished_at' => $sample['status'] === 'completed' ? now()->subHour() : null,
                ]
            );
        }
    }
}
