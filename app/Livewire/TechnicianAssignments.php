<?php

namespace App\Livewire;

use App\Enums\ReportStatus;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportAssignment;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class TechnicianAssignments extends Component
{
    use WithPagination;

    public string $regionFilter = 'all';

    public string $statusFilter = 'all';

    public string $search = '';

    public string $appliedRegion = 'all';

    public string $appliedStatus = 'all';

    public string $appliedSearch = '';

    protected $queryString = [
        'appliedRegion' => ['except' => 'all'],
        'appliedStatus' => ['except' => 'all'],
        'appliedSearch' => ['except' => ''],
        'page' => ['except' => 1],
    ];

    public function mount(): void
    {
        $this->regionFilter = $this->appliedRegion;
        $this->statusFilter = $this->appliedStatus;
        $this->search = $this->appliedSearch;
    }

    public function applyFilters(): void
    {
        $this->appliedRegion = $this->regionFilter;
        $this->appliedStatus = $this->statusFilter;
        $this->appliedSearch = trim($this->search);
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->regionFilter = 'all';
        $this->statusFilter = 'all';
        $this->search = '';

        $this->appliedRegion = 'all';
        $this->appliedStatus = 'all';
        $this->appliedSearch = '';
        $this->resetPage();
    }

    public function refreshList(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $regions = Region::query()->orderBy('name')->get(['id', 'name']);

        $query = Report::query()
            ->with(['region', 'category', 'resident', 'activeAssignment.technician.user'])
            ->whereIn('status', [
                ReportStatus::Accepted->value,
                ReportStatus::Postponed->value,
                ReportStatus::Assigned->value,
                ReportStatus::InProgress->value,
            ]);

        if ($this->appliedRegion !== 'all' && $this->appliedRegion !== '') {
            $query->where('region_id', $this->appliedRegion);
        }

        if ($this->appliedStatus === 'unassigned') {
            $query->whereIn('status', [ReportStatus::Accepted->value, ReportStatus::Postponed->value])
                ->whereDoesntHave('activeAssignment');
        } elseif ($this->appliedStatus === 'assigned') {
            $query->whereHas('activeAssignment');
        } elseif ($this->appliedStatus === 'needs_replacement') {
            $query->whereHas('activeAssignment.technician', function (Builder $techQuery) {
                $techQuery->where('is_active', false)
                    ->orWhere('is_available', false)
                    ->orWhere('availability', '!=', 'available')
                    ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('is_active', false));
            });
        }

        if ($this->appliedSearch !== '') {
            $term = $this->appliedSearch;
            $query->where(function (Builder $q) use ($term) {
                $q->where('ticket_number', 'like', "%{$term}%")
                    ->orWhere('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhereHas('activeAssignment.technician', fn (Builder $t) => $t->where('name', 'like', "%{$term}%"));
            });
        }

        $reports = $query->latest('updated_at')->latest('id')->paginate(8);

        $readyCount = Report::query()
            ->whereIn('status', [ReportStatus::Accepted->value, ReportStatus::Postponed->value])
            ->whereDoesntHave('activeAssignment')
            ->count();

        $activeAssignmentsCount = ReportAssignment::query()
            ->where('status', ReportAssignment::STATUS_ACTIVE)
            ->count();

        $unavailableAlertsCount = ReportAssignment::query()
            ->where('status', ReportAssignment::STATUS_ACTIVE)
            ->whereHas('technician', function (Builder $techQuery) {
                $techQuery->where('is_active', false)
                    ->orWhere('is_available', false)
                    ->orWhere('availability', '!=', 'available')
                    ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('is_active', false));
            })
            ->count();

        return view('livewire.technician-assignments', [
            'reports' => $reports,
            'regions' => $regions,
            'readyCount' => $readyCount,
            'activeAssignmentsCount' => $activeAssignmentsCount,
            'unavailableAlertsCount' => $unavailableAlertsCount,
        ])->layout('layouts.airin', ['title' => 'Technician Assignments']);
    }
}
