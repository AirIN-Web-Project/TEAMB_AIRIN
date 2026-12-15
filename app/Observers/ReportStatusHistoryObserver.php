<?php

namespace App\Observers;

use App\Enums\ReportStatus;
use App\Models\ReportNotification;
use App\Models\ReportStatusHistory;

class ReportStatusHistoryObserver
{
    public function created(ReportStatusHistory $history): void
    {
        $report = $history->report()->with('resident')->first();

        if (! $report?->resident_id) {
            return;
        }

        [$title, $message] = $this->content($history);

        ReportNotification::create([
            'user_id' => $report->resident_id,
            'report_id' => $report->id,
            'title' => $title,
            'message' => $message,
        ]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function content(ReportStatusHistory $history): array
    {
        $actorName = $history->changedBy?->name ?? 'An officer';

        return match ($history->to_status) {
            ReportStatus::Pending => [
                'Pending Verification',
                'Pending Verification: Your report was submitted. An officer will review it.',
            ],
            ReportStatus::Accepted => [
                'Accepted',
                'Accepted: The officer verified and accepted your report.',
            ],
            ReportStatus::Assigned => [
                'Assigned',
                "Assigned: {$actorName} assigned your report to a technician.",
            ],
            ReportStatus::InProgress => [
                'In Progress',
                "In Progress: {$actorName} started the repair and is working on your report.",
            ],
            ReportStatus::Completed => [
                'Repair Completed',
                "Repair Completed: {$actorName} completed the repair. Please review and confirm the resolution.",
            ],
            ReportStatus::Closed => [
                'Closed',
                'Closed: Your report resolution was confirmed.',
            ],
            ReportStatus::Rejected => [
                'Rejected',
                'Rejected: An officer rejected your report.',
            ],
            ReportStatus::Cancelled => [
                'Cancelled',
                'Cancelled: Your report was cancelled.',
            ],
        };
    }
}
