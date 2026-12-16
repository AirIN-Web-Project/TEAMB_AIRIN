<?php

namespace App\Livewire;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use Carbon\Carbon;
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
        'appliedRegion' => ['except' => 'all'],
        'appliedCategory' => ['except' => 'all'],
        'page' => ['except' => 1],
    ];

    public function mount(): void
    {
        // By default, if Kebayoran Baru exists, set default filter to Kebayoran Baru matching mockup
        $defaultRegion = Region::where('name', 'Kebayoran Baru')->first();
        if ($defaultRegion && $this->appliedRegion === 'all' && ! request()->has('appliedRegion')) {
            $this->regionFilter = (string) $defaultRegion->id;
            $this->appliedRegion = (string) $defaultRegion->id;
        } else {
            $this->regionFilter = $this->appliedRegion;
        }

        $this->categoryFilter = $this->appliedCategory;
        $this->search = $this->appliedSearch;

        // Fetch officer region info
        if (auth()->check() && auth()->user()->region) {

        }
        $this->assignedCategoriesCount = IssueCategory::where('is_active', true)->count();
    }

    public function applyFilters(): void
    {
        $this->appliedRegion = $this->regionFilter;
        $this->appliedCategory = $this->categoryFilter;
        $this->appliedSearch = $this->search;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->regionFilter = 'all';
        $this->categoryFilter = 'all';
        $this->search = '';

        $this->appliedRegion = 'all';
        $this->appliedCategory = 'all';
        $this->appliedSearch = '';
        $this->resetPage();
    }

    public function refreshQueue(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $regions = Region::orderBy('name')->get();
        $categories = IssueCategory::where('is_active', true)->orderBy('name')->get();

        // Query reports matching PBI 21, plus reopened reports from resident feedback
        $query = Report::with(['region', 'category', 'resident'])
            ->whereIn('status', $this->queueStatuses());

        if ($this->appliedRegion !== 'all' && ! empty($this->appliedRegion)) {
            $query->where('region_id', $this->appliedRegion);
        }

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

        // Stats calculation
        $pendingRegionId = ($this->appliedRegion !== 'all') ? $this->appliedRegion : ($regions->firstWhere('name', 'Kebayoran Baru')->id ?? null);

        $pendingVerificationCount = Report::whereIn('status', $this->queueStatuses())
            ->when($pendingRegionId, fn ($q) => $q->where('region_id', $pendingRegionId))
            ->count();

        // Received today (based on current date or latest report date)
        $latestReportDate = Report::max('created_at');
        $referenceDate = $latestReportDate ? Carbon::parse($latestReportDate)->startOfDay() : Carbon::today();

        $receivedTodayCount = Report::whereDate('created_at', $referenceDate->toDateString())
            ->when($pendingRegionId, fn ($q) => $q->where('region_id', $pendingRegionId))
            ->count();

        $activeRegion = $regions->firstWhere('id', $this->appliedRegion)
            ?? $regions->firstWhere('name', 'Kebayoran Baru')
            ?? $regions->first();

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

    /**
     * Statuses that wait in the officer verification queue.
     *
     * @return array<int, string>
     */
    protected function queueStatuses(): array
    {
        return ['New', ReportStatus::Pending->value, ReportStatus::Reopened->value];
    }
}
