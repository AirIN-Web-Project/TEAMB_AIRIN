<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $query = Report::query()->latest('received_at');
        if ($request->filled('region')) {
            $query->where('region', $request->string('region')->toString());
        }
        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }
        if ($request->filled('q')) {
            $term = $request->string('q')->toString();
            $query->where(fn ($q) => $q->where('title', 'like', "%{$term}%")
                ->orWhere('report_code', 'like', "%{$term}%")
                ->orWhere('reporter_name', 'like', "%{$term}%"));
        }

        $reports = $query->paginate(8)->withQueryString();
        $pendingCount = Report::where('status', 'New')->count();
        $todayCount = Report::whereDate('received_at', today())->count();
        $regions = Report::query()->select('region')->distinct()->orderBy('region')->pluck('region');
        $categories = Report::query()->select('category')->distinct()->orderBy('category')->pluck('category');

        return view('reports.index', compact('reports', 'pendingCount', 'todayCount', 'regions', 'categories'));
    }

    public function show(Report $report): View
    {
        return view('reports.show', compact('report'));
    }

    public function accept(Request $request, Report $report): RedirectResponse
    {
        $validated = $request->validate([
            'priority' => ['required', 'in:High,Medium,Low'],
        ]);

        if ($report->status !== 'New') {
            return back()->with('error', 'This report has already been reviewed.');
        }

        $report->update([
            'status' => 'Accepted',
            'priority' => $validated['priority'],
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        return redirect()->route('reports.show', $report)->with('success', 'Report accepted successfully.');
    }

    public function reject(Request $request, Report $report): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        if ($report->status !== 'New') {
            return back()->with('error', 'This report has already been reviewed.');
        }

        $report->update([
            'status' => 'Rejected',
            'rejection_reason' => $validated['rejection_reason'],
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        return redirect()->route('reports.show', $report)->with('success', 'Report rejected. The reason has been recorded.');
    }
}
