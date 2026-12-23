<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Figures shown on the Mini Dashboard (Feature 12, UC-17).
 */
class MiniDashboardStats
{
    /**
     * Order of the status cards, following the PG-12 mockup.
     *
     * @var list<ReportStatus>
     */
    public const CARD_ORDER = [
        ReportStatus::Pending,
        ReportStatus::Accepted,
        ReportStatus::Assigned,
        ReportStatus::InProgress,
        ReportStatus::Postponed,
        ReportStatus::Completed,
        ReportStatus::Closed,
        ReportStatus::Reopened,
        ReportStatus::Rejected,
        ReportStatus::Cancelled,
    ];

    /**
     * Statuses in which a report is still being handled, so it can run past its deadline.
     *
     * @var list<ReportStatus>
     */
    public const HANDLING_STATUSES = [
        ReportStatus::Accepted,
        ReportStatus::Assigned,
        ReportStatus::InProgress,
    ];

    /**
     * Status values stored by older seeders that mean the same as a current status.
     *
     * @var array<string, ReportStatus>
     */
    private const LEGACY_STATUSES = [
        'New' => ReportStatus::Pending,
    ];

    /**
     * Count the reports in each status. Every report is counted once, by its current status (PBI-41).
     *
     * @return array<string, array{status: ReportStatus, count: int}>
     */
    public function statusCounts(): array
    {
        $counts = [];

        foreach (self::CARD_ORDER as $status) {
            $counts[$status->value] = ['status' => $status, 'count' => 0];
        }

        $rows = Report::query()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        foreach ($rows as $value => $total) {
            $status = ReportStatus::tryFrom($value) ?? self::LEGACY_STATUSES[$value] ?? null;

            if ($status !== null) {
                $counts[$status->value]['count'] += (int) $total;
            }
        }

        return $counts;
    }

    public function totalReports(): int
    {
        return Report::count();
    }

    /**
     * Count the reports in each region, most reports first (PBI-42).
     *
     * @return Collection<int, array{name: string, count: int}>
     */
    public function regionCounts(): Collection
    {
        $counts = $this->countBy('region_id');

        return Region::with('parent')
            ->whereIn('id', $counts->keys())
            ->get()
            ->map(fn (Region $region) => [
                'name' => $region->label(),
                'count' => (int) $counts[$region->id],
            ])
            ->sortBy([['count', 'desc'], ['name', 'asc']])
            ->values();
    }

    /**
     * Count the reports in each issue category, most reports first (PBI-42).
     *
     * @return Collection<int, array{name: string, count: int}>
     */
    public function categoryCounts(): Collection
    {
        $counts = $this->countBy('category_id');

        return IssueCategory::query()
            ->whereIn('id', $counts->keys())
            ->get()
            ->map(fn (IssueCategory $category) => [
                'name' => $category->name,
                'count' => (int) $counts[$category->id],
            ])
            ->sortBy([['count', 'desc'], ['name', 'asc']])
            ->values();
    }

    /**
     * Reports still being handled after their handling deadline, most overdue first (PBI-43).
     *
     * @return Collection<int, array{report: Report, deadline: CarbonInterface, hours_overdue: float}>
     */
    public function overdueReports(?CarbonInterface $now = null): Collection
    {
        $now ??= now();

        $reports = Report::query()
            ->with(['region', 'category'])
            ->whereIn('status', array_map(fn (ReportStatus $status) => $status->value, self::HANDLING_STATUSES))
            ->get();

        $acceptedAt = $this->firstStatusChangeTimes($reports->pluck('id'), ReportStatus::Accepted);

        return $reports
            ->map(function (Report $report) use ($acceptedAt, $now) {
                $deadline = $this->handlingDeadline($report, $acceptedAt[$report->id] ?? null);

                return [
                    'report' => $report,
                    'deadline' => $deadline,
                    'hours_overdue' => $deadline !== null && $now->greaterThan($deadline)
                        ? round($deadline->diffInMinutes($now) / 60, 1)
                        : null,
                ];
            })
            ->filter(fn (array $row) => $row['hours_overdue'] !== null)
            ->sortByDesc('hours_overdue')
            ->values();
    }

    /**
     * Average hours from acceptance to repair completion, over reports that reached Repair Completed (PBI-43).
     *
     * @return array{hours: float|null, reports: int}
     */
    public function averageHandlingTime(): array
    {
        $completedAt = $this->firstStatusChangeTimes(null, ReportStatus::Completed);

        if ($completedAt->isEmpty()) {
            return ['hours' => null, 'reports' => 0];
        }

        $reports = Report::query()->whereIn('id', $completedAt->keys())->get()->keyBy('id');
        $acceptedAt = $this->firstStatusChangeTimes($completedAt->keys(), ReportStatus::Accepted);

        $durations = $completedAt
            ->map(function (CarbonInterface $completed, int $reportId) use ($reports, $acceptedAt) {
                $report = $reports->get($reportId);

                if ($report === null) {
                    return null;
                }

                $started = $this->handlingStartedAt($report, $acceptedAt[$reportId] ?? null);

                return $completed->greaterThanOrEqualTo($started)
                    ? $started->diffInMinutes($completed) / 60
                    : null;
            })
            ->filter(fn (?float $hours) => $hours !== null);

        return [
            'hours' => $durations->isEmpty() ? null : round($durations->avg(), 1),
            'reports' => $durations->count(),
        ];
    }

    /**
     * The time by which a report should be handled: the category's target handling hours,
     * counted from when the officer accepted the report.
     *
     * Replace this with the technician task deadline once technician assignment (PBI-26) is merged.
     */
    public function handlingDeadline(Report $report, ?CarbonInterface $acceptedAt = null): ?CarbonInterface
    {
        $targetHours = $report->category?->target_hours;

        if (! $targetHours) {
            return null;
        }

        return $this->handlingStartedAt($report, $acceptedAt)->copy()->addHours($targetHours);
    }

    /**
     * When handling started: the first change to Accepted, else the verification time, else the submission time.
     */
    private function handlingStartedAt(Report $report, ?CarbonInterface $acceptedAt): CarbonInterface
    {
        return $acceptedAt ?? $report->verified_at ?? $report->created_at;
    }

    /**
     * @return Collection<int|string, int>
     */
    private function countBy(string $column): Collection
    {
        return Report::query()
            ->toBase()
            ->selectRaw("{$column}, count(*) as aggregate")
            ->whereNotNull($column)
            ->groupBy($column)
            ->pluck('aggregate', $column);
    }

    /**
     * The first time each report moved into the given status, keyed by report id.
     *
     * @param  Collection<int, int>|null  $reportIds  null for every report
     * @return Collection<int, CarbonInterface>
     */
    private function firstStatusChangeTimes(?Collection $reportIds, ReportStatus $status): Collection
    {
        if ($reportIds !== null && $reportIds->isEmpty()) {
            return collect();
        }

        return ReportStatusHistory::query()
            ->where('to_status', $status->value)
            ->when($reportIds !== null, fn ($query) => $query->whereIn('report_id', $reportIds))
            ->orderBy('created_at')
            ->get(['report_id', 'created_at'])
            ->groupBy('report_id')
            ->map(fn (Collection $changes) => $changes->first()->created_at);
    }
}
