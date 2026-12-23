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
        $query = Report::query()
            ->select('reports.*')
            ->with(['resident', 'region', 'category'])
            ->leftJoin('issue_categories', 'issue_categories.id', '=', 'reports.category_id')
            ->where('reports.region_id', auth()->user()->region_id ?? 0)
            ->orderByRaw("CASE COALESCE(reports.priority, issue_categories.default_priority)
                WHEN 'urgent' THEN 1
                WHEN 'high' THEN 2
                WHEN 'medium' THEN 3
                WHEN 'low' THEN 4
                ELSE 5
            END ASC")
            ->orderBy('reports.created_at', 'asc')
            ->orderBy('reports.id', 'asc');

        if ($request->filled('region_id') && (int) $request->input('region_id') === (int) auth()->user()->region_id) {
            $query->where('reports.region_id', $request->input('region_id'));
        }

        if ($request->filled('category_id')) {
            $query->where('reports.category_id', $request->input('category_id'));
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

        $pendingCount = Report::whereIn('status', Report::VERIFICATION_STATUSES)
            ->where('region_id', auth()->user()->region_id ?? 0)
            ->count();

        $todayCount = Report::whereDate('created_at', today())
            ->where('region_id', auth()->user()->region_id ?? 0)
            ->count();

        $totalCount = Report::where('region_id', auth()->user()->region_id ?? 0)->count();

        $regions = Region::whereKey(auth()->user()->region_id)->get(['id', 'name']);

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
        $this->ensureOfficerOwnsReport($report);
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
        $this->ensureOfficerOwnsReport($report);

        $validated = $request->validate([
            'priority' => ['required', 'in:low,medium,high,urgent'],
        ]);

        if (! $report->canBeVerified()) {
            return back()->with('error', 'This report has already been reviewed.');
        }

        $fromStatus = $report->status;

        DB::transaction(function () use ($report, $validated, $fromStatus) {
            $report->update([
                'status' => ReportStatus::Accepted,
                'priority' => $validated['priority'],
                'verified_by' => auth()->id(),
                'verified_at' => now(),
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
        $this->ensureOfficerOwnsReport($report);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        if (! $report->canBeVerified()) {
            return back()->with('error', 'This report has already been reviewed.');
        }

        $fromStatus = $report->status;

        DB::transaction(function () use ($report, $validated, $fromStatus) {
            $report->update([
                'status' => ReportStatus::Rejected,
                'rejection_reason' => $validated['rejection_reason'],
                'verified_by' => auth()->id(),
                'verified_at' => now(),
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

    private function ensureOfficerOwnsReport(Report $report): void
    {
        $officer = auth()->user();
        abort_unless($officer && $officer->role === 'officer' && $officer->is_active, 403);
        abort_unless($officer->region_id && (int) $report->region_id === (int) $officer->region_id, 404);
    }
}
