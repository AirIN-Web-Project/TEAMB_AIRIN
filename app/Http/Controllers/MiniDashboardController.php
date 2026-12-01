<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\View\View;

/**
 * Mini Dashboard for officers and admins (Feature 12, UC-17).
 */
class MiniDashboardController extends Controller
{
    /**
     * Order of the status cards, following the PG-12 mockup.
     *
     * @var list<ReportStatus>
     */
    private const CARD_ORDER = [
        ReportStatus::Pending,
        ReportStatus::Accepted,
        ReportStatus::Assigned,
        ReportStatus::InProgress,
        ReportStatus::Completed,
        ReportStatus::Closed,
        ReportStatus::Rejected,
        ReportStatus::Cancelled,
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
     * Show the number of reports per status (PBI-41).
     */
    public function index(): View
    {
        $statusCounts = $this->countReportsPerStatus();

        return view('mini-dashboard.index', [
            'statusCounts' => $statusCounts,
            'totalReports' => Report::count(),
        ]);
    }

    /**
     * Count the reports in each status. Every report is counted once, by its current status.
     *
     * @return array<string, array{status: ReportStatus, count: int}>
     */
    private function countReportsPerStatus(): array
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
}
