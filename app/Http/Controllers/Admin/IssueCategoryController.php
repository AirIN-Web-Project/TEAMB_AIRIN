<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIssueCategoryRequest;
use App\Http\Requests\UpdateIssueCategoryRequest;
use App\Models\IssueCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IssueCategoryController extends Controller
{
    /**
     * Show the form to create a new issue category.
     */
    public function create(): View
    {
        return view('admin.issue-categories.create');
    }

    /**
     * Store a newly created issue category in the database.
     * New categories are always created with is_active = true.
     */
    public function store(StoreIssueCategoryRequest $request): RedirectResponse
    {
        IssueCategory::create([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'default_priority' => $request->validated('default_priority'),
            'target_hours' => $request->validated('target_hours'),
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.issue-categories.index')
            ->with('success', 'Category added successfully.');
    }

    /**
     * Display a listing of issue categories with search, filter, and pagination (PBI-06).
     */
    public function index(Request $request): View
    {
        $query = IssueCategory::query();

        // Search: matches name or description (case-insensitive)
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Priority filter: urgent, high, medium, low
        if ($request->filled('priority')) {
            $query->where('default_priority', $request->input('priority'));
        }

        // Status filter: active, inactive
        if ($request->filled('status')) {
            $status = $request->input('status');
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $categories = $query->orderBy('id', 'asc')
            ->paginate(10)
            ->withQueryString();

        $activeCount = IssueCategory::where('is_active', true)->count();
        $inactiveCount = IssueCategory::where('is_active', false)->count();

        return view('admin.issue-categories.index', compact('categories', 'activeCount', 'inactiveCount'));
    }

    /**
     * Show the form for editing the specified issue category (PBI-07).
     */
    public function edit(IssueCategory $issueCategory): View
    {
        return view('admin.issue-categories.edit', [
            'category' => $issueCategory,
            'issueCategory' => $issueCategory,
        ]);
    }

    /**
     * Update the specified issue category in the database (PBI-07).
     * Edit does NOT change the is_active status.
     */
    public function update(UpdateIssueCategoryRequest $request, IssueCategory $issueCategory): RedirectResponse
    {
        $issueCategory->update([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'default_priority' => $request->validated('default_priority'),
            'target_hours' => $request->validated('target_hours'),
        ]);

        return redirect()
            ->route('admin.issue-categories.index')
            ->with('success', 'Category updated successfully.');
    }

    /**
     * Deactivate the specified issue category (PBI-08).
     * Only flips is_active to false; the record is never deleted, so categories
     * recorded on previous reports stay intact. Calling it on an already
     * inactive category is a safe no-op.
     */
    public function deactivate(IssueCategory $issueCategory): RedirectResponse
    {
        if (! $issueCategory->is_active) {
            return redirect()
                ->route('admin.issue-categories.index')
                ->with('success', 'Category is already inactive.');
        }

        $issueCategory->update(['is_active' => false]);

        return redirect()
            ->route('admin.issue-categories.index')
            ->with('success', 'Category deactivated successfully.');
    }
}
