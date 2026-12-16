<?php

namespace App\Livewire;

use App\Models\Report;
use Livewire\Component;

class ReportVerificationDetails extends Component
{
    public Report $report;

    public bool $showPhotoModal = false;

    public function mount(Report $report): void
    {
        $this->report = $report->load(['region', 'category', 'verifiedBy', 'resident']);
    }

    public function openPhotoModal(): void
    {
        $this->showPhotoModal = true;
    }

    public function closePhotoModal(): void
    {
        $this->showPhotoModal = false;
    }

    public function render()
    {
        return view('livewire.report-verification-details', [
            'report' => $this->report,
        ])->layout('layouts.airin', [
            'title' => 'Report Details - '.$this->report->ticket_number,
        ]);
    }
}
