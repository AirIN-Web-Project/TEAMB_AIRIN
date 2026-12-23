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

        ReportNotification::create([
            'user_id' => $report->resident_id,
            'report_id' => $report->id,
            'title' => $this->titleFor($history->to_status),
            'message' => $this->messageFor($history),
        ]);
    }

    private function titleFor(ReportStatus $status): string
    {
        return match ($status) {
            ReportStatus::Pending => 'Pending Verification',
            ReportStatus::Accepted => 'Accepted',
            ReportStatus::Assigned => 'Assigned',
            ReportStatus::InProgress => 'In Progress',
            ReportStatus::Completed => 'Repair Completed',
            ReportStatus::Closed => 'Closed',
            ReportStatus::Postponed => 'Repair Postponed',
            ReportStatus::Reopened => 'Reopened',
            ReportStatus::Rejected => 'Rejected',
            ReportStatus::Cancelled => 'Cancelled',
        };
    }

    private function messageFor(ReportStatusHistory $history): string
    {
        return match ($history->to_status) {
            ReportStatus::Pending => 'Pending Verification: Your report was submitted. An officer will review it.',
            ReportStatus::Accepted => 'Accepted: The officer verified and accepted your report.',
            ReportStatus::Assigned => "Assigned: {$this->actorName($history)} assigned your report to a technician.",
            ReportStatus::InProgress => "In Progress: {$this->actorName($history)} started the repair and is working on your report.",
            ReportStatus::Completed => "Repair Completed: {$this->actorName($history)} completed the repair. Please review and confirm the resolution.",
            ReportStatus::Closed => 'Closed: Your report resolution was confirmed.',
            ReportStatus::Postponed => 'Repair Postponed: The technician postponed the repair.',
            ReportStatus::Reopened => 'Reopened: An officer will review your report again.',
            ReportStatus::Rejected => 'Rejected: An officer rejected your report.',
            ReportStatus::Cancelled => 'Cancelled: Your report was cancelled.',
        };
    }

    private function actorName(ReportStatusHistory $history): string
    {
        return $history->changedBy?->name ?? 'An officer';
    }
}
