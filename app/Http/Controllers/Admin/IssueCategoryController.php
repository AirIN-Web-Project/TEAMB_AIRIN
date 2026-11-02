<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIssueCategoryRequest;
use App\Models\IssueCategory;
use Illuminate\Http\RedirectResponse;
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
            'name'             => $request->validated('name'),
            'description'      => $request->validated('description'),
            'default_priority' => $request->validated('default_priority'),
            'target_hours'     => $request->validated('target_hours'),
            'is_active'        => true,
        ]);

        return redirect()
            ->route('admin.issue-categories.index')
            ->with('success', 'Category added successfully.');
    }

    /**
     * Minimal placeholder index page (real list implemented in PBI-06).
     */
    public function index(): View
    {
        return view('admin.issue-categories.index');
    }
}
