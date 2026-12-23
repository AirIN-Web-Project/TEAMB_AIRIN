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

    /**
     * Technicians may complete only their own tasks that are still in progress.
     */
    public function complete(User $user, Report $report): bool
    {
        return $user->hasRole('technician')
            && $report->technician()->is($user)
            && $report->isInProgress();
    }

    /**
     * Technicians may postpone the same tasks they could complete.
     */
    public function postpone(User $user, Report $report): bool
    {
        return $this->complete($user, $report);
    }

    /**
     * Technicians may look back at the result of a repair they completed.
     */
    public function viewRepairResult(User $user, Report $report): bool
    {
        return $user->hasRole('technician')
            && $report->technician()->is($user)
            && $report->isCompleted();
    }

    /**
     * The proof photo is visible to the technician, the resident and the office.
     */
    public function viewRepairPhoto(User $user, Report $report): bool
    {
        return $report->technician()->is($user)
            || $report->resident()->is($user)
            || in_array($user->role, ['officer', 'admin'], true);
    }
}
