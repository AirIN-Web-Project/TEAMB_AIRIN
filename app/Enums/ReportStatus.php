<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case Postponed = 'postponed';
    case Completed = 'completed';
    case Closed = 'closed';
    case Reopened = 'reopened';
    case Cancelled = 'cancelled';

    /**
     * Get the label shown to users.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending Verification'),
            self::Accepted => __('Accepted'),
            self::Rejected => __('Rejected'),
            self::Assigned => __('Assigned'),
            self::InProgress => __('In Progress'),
            self::Postponed => __('Postponed'),
            self::Completed => __('Repair Completed'),
            self::Closed => __('Closed'),
            self::Reopened => __('Reopened'),
            self::Cancelled => __('Cancelled'),
        };
    }

    /**
     * Get the step name shown on the report progress timeline.
     */
    public function progressLabel(): string
    {
        return match ($this) {
            self::Pending => __('Report submitted'),
            self::Accepted => __('Accepted by officer'),
            self::Rejected => __('Rejected by officer'),
            self::Assigned => __('Assigned to technician'),
            self::InProgress => __('Repair in progress'),
            self::Postponed => __('Repair postponed'),
            self::Completed => __('Repair completed'),
            self::Closed => __('Report closed'),
            self::Reopened => __('Report reopened'),
            self::Cancelled => __('Report cancelled'),
        };
    }

    /**
     * Get the Flux badge color for the status.
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Accepted => 'blue',
            self::Rejected => 'red',
            self::Assigned => 'purple',
            self::InProgress => 'sky',
            self::Postponed => 'orange',
            self::Completed => 'green',
            self::Closed => 'emerald',
            self::Reopened => 'rose',
            self::Cancelled => 'zinc',
        };
    }
}
