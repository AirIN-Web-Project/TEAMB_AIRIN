<x-layouts.admin
    title="Manage Issue Categories"
    topbarTitle="Manage Issue Categories"
    topbarSubtitle="Manage the types of issues in the clean water service."
>
    {{-- Top bar action button --}}
    <x-slot name="topbarAction">
        <a href="{{ route('admin.issue-categories.create') }}" class="btn btn-primary" id="btn-add-category">
            + Add category
        </a>
    </x-slot>

    {{-- Success flash message --}}
    @if (session('success'))
        <div class="alert-success" role="alert" id="alert-success">
            <svg class="alert-icon" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd"
                      d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                      clip-rule="evenodd"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- Feature badge + page heading + count badge --}}
    <div class="feature-badge" id="feature-label">FEATURE 2 / ADMIN • FR-02</div>
    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 4px; flex-wrap: wrap;">
        <h1 class="page-heading" style="margin: 0;">Manage Issue Categories</h1>
        <span class="badge-categories-count" style="display: inline-flex; align-items: center; gap: 6px; padding: 3px 12px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe;">
            <span style="width: 6px; height: 6px; border-radius: 50%; background: #2563eb;"></span>
            {{ $categories->total() }} {{ \Illuminate\Support\Str::plural('category', $categories->total()) }}
        </span>
    </div>
    <p class="page-subtitle">Manage the types of issues in the clean water service.</p>

    {{-- Filter card --}}
    <div class="card" style="margin-top: 22px; margin-bottom: 24px; padding: 20px 24px;">
        <form method="GET" action="{{ route('admin.issue-categories.index') }}" id="form-filter-categories" style="display: grid; grid-template-columns: minmax(180px, 1.8fr) minmax(140px, 1.2fr) minmax(140px, 1.2fr) auto; gap: 16px; align-items: flex-end;">
            {{-- Search category --}}
            <div class="form-group" style="margin-bottom: 0;">
                <label for="search" class="form-label">Search category</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    class="form-control"
                    placeholder="Search category name..."
                    value="{{ request('search') }}"
                    autocomplete="off"
                >
            </div>

            {{-- Priority filter --}}
            <div class="form-group" style="margin-bottom: 0;">
                <label for="priority" class="form-label">Priority</label>
                <div class="select-wrapper">
                    <select id="priority" name="priority" class="form-control">
                        <option value="">All priorities</option>
                        <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                        <option value="high"   {{ request('priority') === 'high'   ? 'selected' : '' }}>High</option>
                        <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>Medium</option>
                        <option value="low"    {{ request('priority') === 'low'    ? 'selected' : '' }}>Low</option>
                    </select>
                </div>
            </div>

            {{-- Status filter --}}
            <div class="form-group" style="margin-bottom: 0;">
                <label for="status" class="form-label">Status</label>
                <div class="select-wrapper">
                    <select id="status" name="status" class="form-control">
                        <option value="">All statuses</option>
                        <option value="active"   {{ request('status') === 'active'   ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
            </div>

            {{-- Search & Reset buttons --}}
            <div style="display: flex; align-items: center; gap: 12px;">
                <button type="submit" class="btn btn-primary" id="btn-search" style="padding: 9px 18px; display: inline-flex; align-items: center; gap: 6px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    Search
                </button>
                <a href="{{ route('admin.issue-categories.index') }}" class="btn-reset" id="btn-reset" style="color: #2563eb; font-size: 0.88rem; font-weight: 500; text-decoration: none; padding: 8px 4px;">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Category list card --}}
    <div class="card" style="padding: 0; overflow: hidden;">
        <div class="card-header" style="padding: 20px 24px; margin-bottom: 0; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center;">
            <span class="card-title" style="font-size: 1rem; font-weight: 700; color: #0d1b2e;">Category list</span>
            <span style="font-size: 0.84rem; color: #6b7280; font-weight: 500;">
                {{ $activeCount }} active • {{ $inactiveCount }} inactive
            </span>
        </div>

        <div style="overflow-x: auto;">
            <table class="ai-table" style="width: 100%; border-collapse: collapse; text-align: left;">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                        <th style="padding: 12px 24px; font-size: 0.8rem; font-weight: 600; color: #475569;">Issue category</th>
                        <th style="padding: 12px 20px; font-size: 0.8rem; font-weight: 600; color: #475569;">Priority</th>
                        <th style="padding: 12px 20px; font-size: 0.8rem; font-weight: 600; color: #475569;">Target handling time</th>
                        <th style="padding: 12px 20px; font-size: 0.8rem; font-weight: 600; color: #475569;">Status</th>
                        <th style="padding: 12px 24px; font-size: 0.8rem; font-weight: 600; color: #475569;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            {{-- Issue category --}}
                            <td style="padding: 16px 24px;">
                                <div style="font-weight: 600; color: #0f172a; font-size: 0.9rem;">{{ $category->name }}</div>
                                @if(filled($category->description))
                                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 3px;">{{ $category->description }}</div>
                                @endif
                            </td>

                            {{-- Priority --}}
                            <td style="padding: 16px 20px;">
                                <x-priority-badge :priority="$category->default_priority" />
                            </td>

                            {{-- Target handling time --}}
                            <td style="padding: 16px 20px; font-size: 0.875rem; color: #334155;">
                                {{ $category->target_hours }} {{ \Illuminate\Support\Str::plural('hour', $category->target_hours) }}
                            </td>

                            {{-- Status --}}
                            <td style="padding: 16px 20px;">
                                <x-status-badge :active="$category->is_active" />
                            </td>

                            {{-- Actions --}}
                            <td style="padding: 16px 24px;">
                                <div style="display: flex; align-items: center; gap: 14px;">
                                    <a href="{{ route('admin.issue-categories.edit', $category) }}" class="action-link" id="btn-edit-{{ $category->id }}" style="color: #2563eb; font-size: 0.85rem; font-weight: 500; text-decoration: none;">Edit</a>
                                    @if ($category->is_active)
                                        <a href="#" class="action-link" style="color: #dc2626; font-size: 0.85rem; font-weight: 500; text-decoration: none;">Deactivate</a>
                                    @else
                                        <span style="color: #9ca3af; font-size: 0.85rem; font-weight: 500; cursor: not-allowed;">Inactive</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 48px 24px; color: #64748b; font-size: 0.9rem;">
                                No categories found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Table footer --}}
        @if ($categories->isNotEmpty())
            <div style="padding: 16px 24px; border-top: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; font-size: 0.84rem; color: #64748b; flex-wrap: wrap; gap: 12px;">
                <div>
                    Showing {{ $categories->firstItem() }}–{{ $categories->lastItem() }} of {{ $categories->total() }} {{ \Illuminate\Support\Str::plural('category', $categories->total()) }}
                </div>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span>Page {{ $categories->currentPage() }} of {{ $categories->lastPage() }}</span>
                    @if ($categories->hasPages())
                        <div style="display: flex; gap: 6px;">
                            @if ($categories->onFirstPage())
                                <span style="padding: 4px 10px; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 0.78rem; color: #cbd5e1; cursor: not-allowed;">Previous</span>
                            @else
                                <a href="{{ $categories->previousPageUrl() }}" style="padding: 4px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.78rem; color: #334155; text-decoration: none;">Previous</a>
                            @endif

                            @if ($categories->hasMorePages())
                                <a href="{{ $categories->nextPageUrl() }}" style="padding: 4px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.78rem; color: #334155; text-decoration: none;">Next</a>
                            @else
                                <span style="padding: 4px 10px; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 0.78rem; color: #cbd5e1; cursor: not-allowed;">Next</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- Small note at bottom --}}
    <div style="margin-top: 14px; font-size: 0.8rem; color: #94a3b8;">
        Inactive categories are not available for new reports. Categories on previous reports remain stored.
    </div>

</x-layouts.admin>
