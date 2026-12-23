<?php

namespace Database\Seeders;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TechnicianAssignmentSeeder extends Seeder
{
    public function run(): void
    {
        $kebayoran = Region::firstWhere('name', 'Kebayoran Baru')
            ?? Region::first();

        $cilandak = Region::firstWhere('name', 'Cilandak');

        if (! $kebayoran) {
            return;
        }

        $category = IssueCategory::where('is_active', true)->first();
        if (! $category) {
            return;
        }

        $officer = User::firstWhere('role', 'officer')
            ?? User::firstOrCreate(
                ['email' => 'budi@airin.id'],
                [
                    'name' => 'Budi',
                    'password' => Hash::make('password'),
                    'role' => 'officer',
                    'region_id' => $kebayoran->id,
                    'is_active' => true,
                ]
            );

        // Available technicians in Kebayoran Baru
        $techAndi = $this->createTechnician('Andi Wijaya', 'andi.tech@airin.id', $kebayoran->id, true, 3);
        $techRizky = $this->createTechnician('Rizky Pratama', 'rizky.tech@airin.id', $kebayoran->id, true, 3);

        // Unavailable technician in Kebayoran Baru (for PBI 25 & PBI 27 demo)
        $techDika = $this->createTechnician('Dika Saputra', 'dika.tech@airin.id', $kebayoran->id, false, 3);

        // Technician in another region (must NOT appear in Kebayoran Baru report's regional list)
        if ($cilandak) {
            $this->createTechnician('Fajar Cilandak', 'fajar.tech@airin.id', $cilandak->id, true, 3);
        }

        // Accepted report ready for assignment (PBI 25 & PBI 26)
        Report::firstOrCreate(
            ['ticket_number' => 'AIR-261222-101'],
            [
                'region_id' => $kebayoran->id,
                'category_id' => $category->id,
                'title' => 'Main distribution valve leak on Jl. Senopati',
                'description' => 'Accepted by officer. Needs regional technician assignment and deadline.',
                'detailed_address' => 'Jl. Senopati No. 18, Kebayoran Baru',
                'reporter_name' => 'Hendra Kusuma',
                'reporter_phone' => '081299887701',
                'priority' => 'high',
                'status' => ReportStatus::Accepted->value,
            ]
        );

        // Assigned report whose technician is now unavailable (PBI 27 demo)
        $assignedReport = Report::firstOrCreate(
            ['ticket_number' => 'AIR-261222-102'],
            [
                'region_id' => $kebayoran->id,
                'category_id' => $category->id,
                'title' => 'Broken water meter pipe on Jl. Gunawarman',
                'description' => 'Previously assigned to Dika Saputra, who is now unavailable.',
                'detailed_address' => 'Jl. Gunawarman No. 32, Kebayoran Baru',
                'reporter_name' => 'Maya Sari',
                'reporter_phone' => '081299887702',
                'priority' => 'urgent',
                'status' => ReportStatus::Assigned->value,
                'technician_id' => $techDika->user_id,
            ]
        );

        if (! $assignedReport->activeAssignment()->exists()) {
            $assignment = ReportAssignment::create([
                'report_id' => $assignedReport->id,
                'technician_id' => $techDika->id,
                'assigned_by' => $officer->id,
                'deadline' => now()->addHours(12),
                'status' => ReportAssignment::STATUS_ACTIVE,
                'assigned_at' => now()->subHours(2),
            ]);
            $assignment->task()->create([
                'report_id' => $assignment->report_id,
                'technician_id' => $assignment->technician_id,
                'assigned_by' => $assignment->assigned_by,
                'deadline' => $assignment->deadline,
                'status' => ReportStatus::Assigned->value,
            ]);
        }

        // Give techRizky 1 active task so capacity badge shows 1/3
        $rizkyReport = Report::firstOrCreate(
            ['ticket_number' => 'AIR-261222-103'],
            [
                'region_id' => $kebayoran->id,
                'category_id' => $category->id,
                'title' => 'Low pressure check on Jl. Suryo',
                'description' => 'Routine pressure inspection.',
                'detailed_address' => 'Jl. Suryo No. 9, Kebayoran Baru',
                'reporter_name' => 'Tono',
                'reporter_phone' => '081299887703',
                'priority' => 'medium',
                'status' => ReportStatus::Assigned->value,
                'technician_id' => $techRizky->user_id,
            ]
        );

        if (! $rizkyReport->activeAssignment()->exists()) {
            $assignment = ReportAssignment::create([
                'report_id' => $rizkyReport->id,
                'technician_id' => $techRizky->id,
                'assigned_by' => $officer->id,
                'deadline' => now()->addHours(24),
                'status' => ReportAssignment::STATUS_ACTIVE,
                'assigned_at' => now()->subHour(),
            ]);
            $assignment->task()->create([
                'report_id' => $assignment->report_id,
                'technician_id' => $assignment->technician_id,
                'assigned_by' => $assignment->assigned_by,
                'deadline' => $assignment->deadline,
                'status' => ReportStatus::Assigned->value,
            ]);
        }
    }

    private function createTechnician(
        string $name,
        string $email,
        int $regionId,
        bool $isAvailable,
        int $maxActiveTasks
    ): Technician {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('password'),
                'role' => 'technician',
                'region_id' => $regionId,
                'is_active' => true,
            ]
        );

        return Technician::firstOrCreate(
            ['user_id' => $user->id],
            [
                'name' => $name,
                'email' => $email,
                'region_id' => $regionId,
                'is_active' => true,
                'is_available' => $isAvailable,
                'availability' => $isAvailable ? 'available' : 'unavailable',
                'max_active_tasks' => $maxActiveTasks,
            ]
        );
    }
}
