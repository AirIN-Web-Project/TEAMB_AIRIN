<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $query = Report::with(['resident', 'region', 'category'])
            ->latest('created_at');

        if ($request->filled('region_id')) {
            $query->where('region_id', $request->input('region_id'));
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('q')) {
            $term = $request->input('q');

            $query->where(function ($search) use ($term) {
                $search->where('ticket_number', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhereHas('resident', function ($resident) use ($term) {
                        $resident->where('name', 'like', "%{$term}%");
                    });
            });
        }

        $reports = $query->paginate(8)->withQueryString();

        $pendingCount = Report::where(
            'status',
            ReportStatus::Pending->value
        )->count();

        $todayCount = Report::whereDate('created_at', today())->count();

        $totalCount = Report::count();

        $regions = Region::orderBy('name')->get(['id', 'name']);

        $categories = IssueCategory::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('reports.index', compact(
            'reports',
            'pendingCount',
            'todayCount',
            'totalCount',
            'regions',
            'categories'
        ));
    }

    public function show(Report $report): View
    {
        $report->load([
            'resident',
            'region',
            'category',
            'statusHistories.changedBy',
        ]);

        return view('reports.show', compact('report'));
    }

    public function accept(Request $request, Report $report): RedirectResponse
    {
        $validated = $request->validate([
            'priority' => ['required', 'in:low,medium,high,urgent'],
        ]);

        if (! in_array($report->status, [ReportStatus::Pending, ReportStatus::Reopened], true)) {
            return back()->with('error', 'This report has already been reviewed.');
        }

        $fromStatus = $report->status;

        DB::transaction(function () use ($report, $validated, $fromStatus) {
            $report->update([
                'status' => ReportStatus::Accepted,
                'priority' => $validated['priority'],
            ]);

            ReportStatusHistory::create([
                'report_id' => $report->id,
                'changed_by' => auth()->id(),
                'from_status' => $fromStatus,
                'to_status' => ReportStatus::Accepted,
                'note' => 'Report accepted with '.$validated['priority'].' priority.',
            ]);
        });

        return redirect()
            ->route('officer.reports.show', $report)
            ->with('success', 'Report accepted successfully.');
    }

    public function reject(Request $request, Report $report): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        if (! in_array($report->status, [ReportStatus::Pending, ReportStatus::Reopened], true)) {
            return back()->with('error', 'This report has already been reviewed.');
        }

        $fromStatus = $report->status;

        DB::transaction(function () use ($report, $validated, $fromStatus) {
            $report->update([
                'status' => ReportStatus::Rejected,
            ]);

            ReportStatusHistory::create([
                'report_id' => $report->id,
                'changed_by' => auth()->id(),
                'from_status' => $fromStatus,
                'to_status' => ReportStatus::Rejected,
                'note' => $validated['rejection_reason'],
            ]);
        });

        return redirect()
            ->route('officer.reports.show', $report)
            ->with('success', 'Report rejected successfully.');
    }
}
