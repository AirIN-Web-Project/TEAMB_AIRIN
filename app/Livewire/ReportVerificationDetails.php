<?php

namespace App\Livewire;

use App\Models\Report;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ReportVerificationDetails extends Component
{
    #[Locked]
    public Report $report;

    public bool $showPhotoModal = false;

    public function mount(Report $report): void
    {
        $this->authorizeOfficerForReport($report);
        $this->report = $report->load(['region', 'category', 'verifiedBy', 'resident']);
    }

    public function openPhotoModal(): void
    {
        $this->authorizeOfficerForReport($this->report);
        $this->showPhotoModal = true;
    }

    public function closePhotoModal(): void
    {
        $this->authorizeOfficerForReport($this->report);
        $this->showPhotoModal = false;
    }

    public function render()
    {
        $this->authorizeOfficerForReport($this->report);

        return view('livewire.report-verification-details', [
            'report' => $this->report,
        ])->layout('layouts.airin', [
            'title' => 'Report Details - '.$this->report->ticket_number,
        ]);
    }

    private function authorizeOfficerForReport(Report $report): void
    {
        $officer = auth()->user();
        abort_unless($officer && $officer->role === 'officer' && $officer->is_active, 403);
        abort_unless($officer->region_id && (int) $report->region_id === (int) $officer->region_id, 404);
    }
}
