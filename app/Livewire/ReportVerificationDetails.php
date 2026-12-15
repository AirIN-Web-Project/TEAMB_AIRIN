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
        abort_unless(auth()->check() && auth()->user()->role === 'officer' && auth()->user()->is_active, 403);
        $this->report = $report->load(['region', 'category', 'verifiedBy']);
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
