<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\ReportStatusHistory;
use App\Models\Technician;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TechnicianAssignmentService
{
    /**
     * PBI 25: Get technicians in the report's region with active task counts.
     *
     * @return Collection<int, Technician>
     */
    public function getRegionalTechnicians(Report $report, bool $onlyAvailable = false): Collection
    {
        $query = Technician::query()
            ->with(['user', 'region'])
            ->withCount(['assignments as active_assignments_count' => function ($q) {
                $q->where('status', ReportAssignment::STATUS_ACTIVE);
            }])
            ->where('region_id', $report->region_id)
            ->orderByDesc('is_available')
            ->orderBy('active_assignments_count')
            ->orderBy('name');

        if ($onlyAvailable) {
            $query->where('is_active', true)
                ->where('is_available', true)
                ->where('availability', 'available')
                ->whereHas('user', fn ($q) => $q->where('is_active', true)->where('role', 'technician'));
        }

        return $query->get();
    }

    /**
     * PBI 26 & PBI 28: Assign an available technician to an accepted report with a handling deadline.
     *
     * @throws ValidationException
     */
    public function assignTechnician(
        Report $report,
        int $technicianId,
        CarbonInterface $deadline,
        int $officerId
    ): ReportAssignment {
        if ($deadline->isPast()) {
            throw ValidationException::withMessages([
                'deadline' => 'The handling deadline must be in the future.',
            ]);
        }

        return DB::transaction(function () use ($report, $technicianId, $deadline, $officerId) {
            $lockedReport = Report::query()->lockForUpdate()->findOrFail($report->id);
            $currentStatus = $lockedReport->status instanceof ReportStatus
                ? $lockedReport->status
                : ReportStatus::tryFrom((string) $lockedReport->status);

            if ($lockedReport->activeAssignment()->exists()) {
                throw ValidationException::withMessages([
                    'technician_id' => 'This report already has an active technician assignment. Use Replace Technician instead.',
                ]);
            }

            if (! in_array($currentStatus, [ReportStatus::Accepted, ReportStatus::Postponed], true)) {
                throw ValidationException::withMessages([
                    'report' => 'Only accepted or postponed reports can be assigned to a technician.',
                ]);
            }

            $technician = Technician::query()->with('user')->lockForUpdate()->findOrFail($technicianId);

            $this->validateTechnicianEligibility($lockedReport, $technician);

            $assignment = ReportAssignment::create([
                'report_id' => $lockedReport->id,
                'technician_id' => $technician->id,
                'assigned_by' => $officerId,
                'deadline' => $deadline,
                'status' => ReportAssignment::STATUS_ACTIVE,
                'assigned_at' => now(),
            ]);

            $this->createTask($assignment, ReportStatus::Assigned->value);

            $lockedReport->update([
                'status' => ReportStatus::Assigned->value,
                'technician_id' => $technician->user_id,
            ]);

            ReportStatusHistory::create([
                'report_id' => $lockedReport->id,
                'changed_by' => $officerId,
                'from_status' => $currentStatus?->value ?? ReportStatus::Accepted->value,
                'to_status' => ReportStatus::Assigned->value,
                'note' => sprintf(
                    'Assigned to %s (Deadline: %s).',
                    $technician->name,
                    $deadline->format('d M Y H:i')
                ),
            ]);

            return $assignment;
        });
    }

    /**
     * PBI 27 & PBI 28: Replace the currently assigned technician when unavailable (or reassigned).
     *
     * @throws ValidationException
     */
    public function replaceTechnician(
        Report $report,
        int $newTechnicianId,
        string $reason,
        CarbonInterface $deadline,
        int $officerId
    ): ReportAssignment {
        if ($deadline->isPast()) {
            throw ValidationException::withMessages([
                'deadline' => 'The handling deadline must be in the future.',
            ]);
        }

        return DB::transaction(function () use ($report, $newTechnicianId, $reason, $deadline, $officerId) {
            $lockedReport = Report::query()->lockForUpdate()->findOrFail($report->id);
            $currentAssignment = $lockedReport->activeAssignment()->with('technician')->lockForUpdate()->first();

            if (! $currentAssignment) {
                throw ValidationException::withMessages([
                    'report' => 'No active technician assignment found to replace.',
                ]);
            }

            if ($currentAssignment->technician_id === $newTechnicianId) {
                throw ValidationException::withMessages([
                    'new_technician_id' => 'Please select a different technician to replace the current one.',
                ]);
            }

            $newTechnician = Technician::query()->with('user')->lockForUpdate()->findOrFail($newTechnicianId);

            $this->validateTechnicianEligibility($lockedReport, $newTechnician, 'new_technician_id');

            $newAssignment = ReportAssignment::create([
                'report_id' => $lockedReport->id,
                'technician_id' => $newTechnician->id,
                'assigned_by' => $officerId,
                'deadline' => $deadline,
                'status' => ReportAssignment::STATUS_ACTIVE,
                'assigned_at' => now(),
            ]);

            $currentAssignment->update([
                'status' => ReportAssignment::STATUS_REPLACED,
                'replacement_reason' => $reason,
                'replaced_by_assignment_id' => $newAssignment->id,
            ]);

            $currentStatus = $lockedReport->status instanceof ReportStatus
                ? $lockedReport->status->value
                : (string) $lockedReport->status;

            $currentAssignment->task()->update(['status' => 'cancelled']);
            $nextStatus = $currentStatus === ReportStatus::InProgress->value ? ReportStatus::InProgress->value : ReportStatus::Assigned->value;
            $this->createTask($newAssignment, $nextStatus);

            $reportUpdates = [
                'technician_id' => $newTechnician->user_id,
            ];

            if ($currentStatus !== ReportStatus::Assigned->value && $currentStatus !== ReportStatus::InProgress->value) {
                $reportUpdates['status'] = ReportStatus::Assigned->value;
            }

            $lockedReport->update($reportUpdates);

            ReportStatusHistory::create([
                'report_id' => $lockedReport->id,
                'changed_by' => $officerId,
                'from_status' => $currentStatus ?: ReportStatus::Assigned->value,
                'to_status' => $nextStatus,
                'note' => sprintf(
                    'Technician replaced from %s to %s. Reason: %s',
                    $currentAssignment->technician?->name ?? 'Unknown',
                    $newTechnician->name,
                    $reason
                ),
            ]);

            return $newAssignment;
        });
    }

    private function createTask(ReportAssignment $assignment, string $status): void
    {
        $assignment->task()->create([
            'report_id' => $assignment->report_id,
            'technician_id' => $assignment->technician_id,
            'assigned_by' => $assignment->assigned_by,
            'deadline' => $assignment->deadline,
            'status' => $status,
            'started_at' => $status === ReportStatus::InProgress->value ? now() : null,
        ]);
    }

    /**
     * Validate regional match, availability, and active task limit (PBI 25 & PBI 28).
     *
     * @throws ValidationException
     */
    private function validateTechnicianEligibility(
        Report $report,
        Technician $technician,
        string $field = 'technician_id'
    ): void {
        if ((int) $technician->region_id !== (int) $report->region_id) {
            throw ValidationException::withMessages([
                $field => 'Selected technician is not assigned to this report\'s region.',
            ]);
        }

        if (! $technician->isAvailableForAssignment()) {
            throw ValidationException::withMessages([
                $field => "Technician {$technician->name} is currently unavailable or inactive.",
            ]);
        }

        $activeCount = ReportAssignment::query()
            ->where('technician_id', $technician->id)
            ->where('status', ReportAssignment::STATUS_ACTIVE)
            ->count();

        $maxTasks = $technician->maxActiveTasks();

        if ($activeCount >= $maxTasks) {
            throw ValidationException::withMessages([
                $field => "Technician {$technician->name} has reached the active task limit ({$activeCount}/{$maxTasks}) and cannot receive conflicting assignments.",
            ]);
        }
    }
}
