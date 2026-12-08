<?php

namespace App\Http\Controllers;

use App\Services\MiniDashboardStats;
use Illuminate\View\View;

/**
 * Mini Dashboard for officers and admins (Feature 12, UC-17).
 */
class MiniDashboardController extends Controller
{
    /**
     * Number of overdue reports listed in the table.
     */
    private const OVERDUE_LIST_LIMIT = 10;

    /**
     * Show reports per status (PBI-41), per region and category (PBI-42),
     * and overdue reports with the average handling time (PBI-43).
     */
    public function index(MiniDashboardStats $stats): View
    {
        $overdueReports = $stats->overdueReports();

        return view('mini-dashboard.index', [
            'statusCounts' => $stats->statusCounts(),
            'totalReports' => $stats->totalReports(),
            'regionCounts' => $stats->regionCounts(),
            'categoryCounts' => $stats->categoryCounts(),
            'overdueCount' => $overdueReports->count(),
            'overdueReports' => $overdueReports->take(self::OVERDUE_LIST_LIMIT),
            'averageHandling' => $stats->averageHandlingTime(),
        ]);
    }
}
