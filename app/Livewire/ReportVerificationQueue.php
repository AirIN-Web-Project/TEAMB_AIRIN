<?php

namespace App\Livewire;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ReportVerificationQueue extends Component
{
    use WithPagination;

    public $regionFilter = 'all';

    public $categoryFilter = 'all';

    public $search = '';

    // Applied state (applied when clicking 'Apply filters')
    public $appliedRegion = 'all';

    public $appliedCategory = 'all';

    public $appliedSearch = '';

    public $assignedCategoriesCount = 3;

    protected $queryString = [
        'appliedCategory' => ['except' => 'all'],
        'page' => ['except' => 1],
    ];

    public function mount(): void
    {
        $this->authorizeOfficer();
        $assignedRegion = auth()->user()->region_id;
        $this->regionFilter = $assignedRegion ? (string) $assignedRegion : '';
        $this->appliedRegion = $this->regionFilter;

        $this->categoryFilter = $this->appliedCategory;
        $this->search = $this->appliedSearch;
        $this->assignedCategoriesCount = IssueCategory::where('is_active', true)->count();
    }

    public function applyFilters(): void
    {
        $officer = $this->authorizeOfficer();
        $this->regionFilter = $officer->region_id ? (string) $officer->region_id : '';
        $this->appliedRegion = $this->regionFilter;
        $this->appliedCategory = $this->categoryFilter;
        $this->appliedSearch = $this->search;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $officer = $this->authorizeOfficer();
        $this->regionFilter = $officer->region_id ? (string) $officer->region_id : '';
        $this->categoryFilter = 'all';
        $this->search = '';

        $this->appliedRegion = $this->regionFilter;
        $this->appliedCategory = 'all';
        $this->appliedSearch = '';
        $this->resetPage();
    }

    public function refreshQueue(): void
    {
        $this->authorizeOfficer();
        $this->resetPage();
    }

    public function render()
    {
        $officer = $this->authorizeOfficer();
        $regions = Region::query()->whereKey($officer->region_id)->get();
        $categories = IssueCategory::where('is_active', true)->orderBy('name')->get();

        $query = Report::with(['region', 'category'])
            ->whereIn('status', [ReportStatus::Pending->value, 'New'])
            ->where('region_id', $officer->region_id ?? 0);

        if ($this->appliedCategory !== 'all' && ! empty($this->appliedCategory)) {
            $query->where('category_id', $this->appliedCategory);
        }

        if (! empty($this->appliedSearch)) {
            $query->where(function ($q) {
                $q->where('title', 'like', '%'.$this->appliedSearch.'%')
                    ->orWhere('ticket_number', 'like', '%'.$this->appliedSearch.'%')
                    ->orWhere('reporter_name', 'like', '%'.$this->appliedSearch.'%');
            });
        }

        // Must be newest first per user story
        $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');

        $reports = $query->paginate(6);

        $pendingVerificationCount = Report::whereIn('status', [ReportStatus::Pending->value, 'New'])
            ->where('region_id', $officer->region_id ?? 0)
            ->count();

        $referenceDate = Carbon::today();

        $receivedTodayCount = Report::whereDate('created_at', $referenceDate->toDateString())
            ->where('region_id', $officer->region_id ?? 0)
            ->count();

        $activeRegion = $regions->first();

        return view('livewire.report-verification-queue', [
            'reports' => $reports,
            'regions' => $regions,
            'categories' => $categories,
            'pendingCount' => $pendingVerificationCount,
            'receivedTodayCount' => $receivedTodayCount,
            'referenceDate' => $referenceDate,
            'activeRegion' => $activeRegion,
        ])->layout('layouts.airin', ['title' => 'Verify Reports']);
    }

    private function authorizeOfficer(): \App\Models\User
    {
        $officer = auth()->user();
        abort_unless($officer && $officer->role === 'officer' && $officer->is_active, 403);

        return $officer;
    }
}
