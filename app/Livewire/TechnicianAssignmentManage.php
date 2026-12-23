<?php

namespace App\Livewire;

use App\Models\Report;
use App\Services\TechnicianAssignmentService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class TechnicianAssignmentManage extends Component
{
    public Report $report;

    public bool $onlyAvailable = true;

    public ?int $selectedTechnicianId = null;

    public string $deadline = '';

    public ?int $replacementTechnicianId = null;

    public string $replacementReason = '';

    public string $replacementDeadline = '';

    public function mount(Report $report): void
    {
        $this->report = $report->load([
            'region',
            'category',
            'resident',
            'activeAssignment.technician.user',
            'assignments.technician',
            'assignments.assignedBy',
        ]);

        $targetHours = (int) ($this->report->category?->target_hours
            ?? $this->report->category?->target_handling_hours
            ?? 24);

        $defaultDeadline = now()->addHours(max(1, $targetHours))->format('Y-m-d\TH:i');
        $this->deadline = $defaultDeadline;

        $activeAssignment = $this->report->activeAssignment;
        $this->replacementDeadline = $activeAssignment && $activeAssignment->deadline->isFuture()
            ? $activeAssignment->deadline->format('Y-m-d\TH:i')
            : $defaultDeadline;
    }

    public function selectTechnician(int $technicianId): void
    {
        if ($this->report->activeAssignment) {
            $this->replacementTechnicianId = $technicianId;
        } else {
            $this->selectedTechnicianId = $technicianId;
        }

        $this->resetValidation();
    }

    public function assignTechnician(TechnicianAssignmentService $service): void
    {
        $this->validate([
            'selectedTechnicianId' => ['required', 'integer', 'exists:technicians,id'],
            'deadline' => ['required', 'date', 'after:now'],
        ], [
            'selectedTechnicianId.required' => 'Please select an available technician in this region.',
            'deadline.required' => 'Please set a handling deadline.',
            'deadline.after' => 'The handling deadline must be in the future.',
        ]);

        try {
            $service->assignTechnician(
                $this->report,
                (int) $this->selectedTechnicianId,
                Carbon::parse($this->deadline),
                (int) Auth::id()
            );

            $this->report->refresh()->load([
                'region',
                'category',
                'resident',
                'activeAssignment.technician.user',
                'assignments.technician',
                'assignments.assignedBy',
            ]);

            $this->selectedTechnicianId = null;
            $this->replacementDeadline = $this->report->activeAssignment?->deadline?->format('Y-m-d\TH:i') ?? $this->deadline;

            session()->flash('success', 'Technician assigned successfully with handling deadline.');
        } catch (ValidationException $e) {
            $this->setErrorBag($e->errors());
        }
    }

    public function replaceTechnician(TechnicianAssignmentService $service): void
    {
        $this->validate([
            'replacementTechnicianId' => ['required', 'integer', 'exists:technicians,id'],
            'replacementReason' => ['required', 'string', 'min:5', 'max:255'],
            'replacementDeadline' => ['required', 'date', 'after:now'],
        ], [
            'replacementTechnicianId.required' => 'Please select a replacement technician.',
            'replacementReason.required' => 'Please provide a reason for replacing the technician.',
            'replacementReason.min' => 'Replacement reason must be at least 5 characters.',
            'replacementDeadline.required' => 'Please set a handling deadline.',
            'replacementDeadline.after' => 'The handling deadline must be in the future.',
        ]);

        try {
            $service->replaceTechnician(
                $this->report,
                (int) $this->replacementTechnicianId,
                trim($this->replacementReason),
                Carbon::parse($this->replacementDeadline),
                (int) Auth::id()
            );

            $this->report->refresh()->load([
                'region',
                'category',
                'resident',
                'activeAssignment.technician.user',
                'assignments.technician',
                'assignments.assignedBy',
            ]);

            $this->replacementTechnicianId = null;
            $this->replacementReason = '';

            session()->flash('success', 'Technician replaced successfully.');
        } catch (ValidationException $e) {
            $this->setErrorBag($e->errors());
        }
    }

    public function render(TechnicianAssignmentService $service)
    {
        $technicians = $service->getRegionalTechnicians($this->report, $this->onlyAvailable);
        $activeAssignment = $this->report->activeAssignment;
        $currentTechnician = $activeAssignment?->technician;
        $isCurrentTechUnavailable = $currentTechnician ? ! $currentTechnician->isAvailableForAssignment() : false;

        return view('livewire.technician-assignment-manage', [
            'technicians' => $technicians,
            'activeAssignment' => $activeAssignment,
            'currentTechnician' => $currentTechnician,
            'isCurrentTechUnavailable' => $isCurrentTechUnavailable,
        ])->layout('layouts.airin', [
            'title' => 'Assign Technician - '.$this->report->ticket_number,
        ]);
    }
}
