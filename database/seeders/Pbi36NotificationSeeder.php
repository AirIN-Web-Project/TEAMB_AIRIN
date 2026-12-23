<?php

namespace Database\Seeders;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportNotification;
use Illuminate\Database\Seeder;

class Pbi36NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $report = Report::where('ticket_number', 'AIR-261008-012')->first();

        if (! $report?->resident_id) {
            $this->command?->warn('Run Pbi35StatusTimelineSeeder first.');

            return;
        }

        $notifications = [
            [ReportStatus::Pending, 'Pending Verification', 'Pending Verification: Your report was submitted. An officer will review it.', '2026-10-08 00:45:00'],
            [ReportStatus::Accepted, 'Accepted', 'Accepted: The officer verified and accepted your report.', '2026-10-08 02:10:00'],
            [ReportStatus::Assigned, 'Assigned', 'Assigned: Arif Hidayat assigned your report to Budi Santoso.', '2026-10-08 03:00:00'],
            [ReportStatus::InProgress, 'In Progress', 'In Progress: Budi Santoso started the repair and is working on your report.', '2026-10-09 01:30:00'],
            [ReportStatus::Completed, 'Repair Completed', 'Repair Completed: Budi Santoso completed the repair. Please review and confirm the resolution.', '2026-10-12 05:22:00'],
        ];

        foreach ($notifications as [$status, $title, $message, $createdAt]) {
            ReportNotification::updateOrCreate(
                [
                    'user_id' => $report->resident_id,
                    'report_id' => $report->id,
                    'title' => $title,
                ],
                [
                    'message' => $message,
                    'read_at' => null,
                    'created_at' => $createdAt,
                ]
            );
        }
    }
}
