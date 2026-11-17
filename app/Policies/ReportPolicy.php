<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    /**
     * Residents may only see their own reports.
     */
    public function view(User $user, Report $report): bool
    {
        return $report->resident()->is($user);
    }

    /**
     * Residents may edit their report until an officer verifies it.
     */
    public function update(User $user, Report $report): bool
    {
        return $this->view($user, $report) && $report->isAwaitingVerification();
    }

    /**
     * Residents may cancel their report until an officer verifies it.
     */
    public function cancel(User $user, Report $report): bool
    {
        return $this->update($user, $report);
    }
}
