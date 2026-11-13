<x-layouts.admin
    title="Edit Category"
    topbarTitle="Edit category"
>
    {{-- Breadcrumb slot --}}
    <x-slot name="breadcrumb">
        <a href="{{ route('admin.issue-categories.index') }}">Manage Issue Categories</a>
        <span>/</span>
        {{ $category->name }}
    </x-slot>

    {{-- "Back to categories" button in the top bar --}}
    <x-slot name="topbarAction">
        <a href="{{ route('admin.issue-categories.index') }}" class="btn-back" id="btn-back-to-categories">
            <span aria-hidden="true" style="font-size: 1rem; line-height: 1;">&larr;</span> Back to categories
        </a>
    </x-slot>

    {{-- Feature badge + page heading + status badge --}}
    <div class="feature-badge" id="feature-label">FEATURE 2 / ADMIN • FR-02</div>
    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 4px; flex-wrap: wrap;">
        <h1 class="page-heading" style="margin: 0;">Edit issue category</h1>
        <x-status-badge :active="$category->is_active" id="title-status-badge" />
    </div>
    <p class="page-subtitle">Update the category name, priority, and target handling time.</p>

    {{-- Two-column card grid --}}
    <div class="card-grid">

        {{-- ── Left: Detail form card ── --}}
        <div class="card">
            <div class="card-header">
                <span class="card-title">Category details</span>
                <span class="card-required">* Required</span>
            </div>

            {{-- General error banner --}}
            @if ($errors->any())
                <div class="alert-error" role="alert" id="alert-validation-error">
                    <svg class="alert-icon" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd"
                              d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                              clip-rule="evenodd"/>
                    </svg>
                    Category was not updated. Please check the highlighted fields.
                </div>
            @endif

            <form method="POST" action="{{ route('admin.issue-categories.update', $category) }}" id="form-edit-category" novalidate>
                @csrf
                @method('PUT')

                {{-- Category Name --}}
                <div class="form-group">
                    <label for="name" class="form-label">Category name *</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}"
                        value="{{ old('name', $category->name) }}"
                        placeholder="e.g. Pipe Leak"
                        maxlength="100"
                        autocomplete="off"
                    >
                    <p class="form-hint">Use a unique category name.</p>
                    @error('name')
                        <p class="form-error" id="error-name">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Priority & Target handling time row --}}
                <div class="form-row-2">
                    {{-- Priority --}}
                    <div class="form-group">
                        <label for="default_priority" class="form-label">Priority *</label>
                        <div class="select-wrapper">
                            <select
                                id="default_priority"
                                name="default_priority"
                                class="form-control {{ $errors->has('default_priority') ? 'is-invalid' : '' }}"
                            >
                                @php $currentPriority = old('default_priority', $category->default_priority); @endphp
                                <option value="urgent" {{ $currentPriority === 'urgent' ? 'selected' : '' }}>Urgent</option>
                                <option value="high"   {{ $currentPriority === 'high'   ? 'selected' : '' }}>High</option>
                                <option value="medium" {{ $currentPriority === 'medium' ? 'selected' : '' }}>Medium</option>
                                <option value="low"    {{ $currentPriority === 'low'    ? 'selected' : '' }}>Low</option>
                            </select>
                        </div>
                        <p class="form-hint">Initial priority for reports in this category.</p>
                        @error('default_priority')
                            <p class="form-error" id="error-priority">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Target handling time --}}
                    <div class="form-group">
                        <label for="target_hours" class="form-label">Target handling time (hours) *</label>
                        <input
                            type="number"
                            id="target_hours"
                            name="target_hours"
                            class="form-control {{ $errors->has('target_hours') ? 'is-invalid' : '' }}"
                            value="{{ old('target_hours', $category->target_hours) }}"
                            min="1"
                            step="1"
                        >
                        <p class="form-hint">Must be greater than 0 hours.</p>
                        @error('target_hours')
                            <p class="form-error" id="error-target-hours">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Description (optional) --}}
                <div class="form-group">
                    <label for="description" class="form-label">Description (optional)</label>
                    <textarea
                        id="description"
                        name="description"
                        class="form-control {{ $errors->has('description') ? 'is-invalid' : '' }}"
                        maxlength="255"
                        placeholder="Short description of this category..."
                    >{{ old('description', $category->description) }}</textarea>
                    @error('description')
                        <p class="form-error" id="error-description">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Blue Info Box --}}
                <div class="info-box-blue" style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 14px 18px; margin-top: 20px; display: flex; gap: 12px; align-items: flex-start;">
                    <svg class="info-box-icon" style="flex-shrink: 0; width: 18px; height: 18px; color: #2563eb; margin-top: 2px;" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                    </svg>
                    <div>
                        @if ($category->is_active)
                            <div style="font-size: .88rem; font-weight: 600; color: #1e40af; margin-bottom: 4px;">Category stays active</div>
                            <div style="font-size: .8rem; color: #1e3a8a; line-height: 1.5;">Changes are saved after you select Save changes. To hide the category from new reports, use Deactivate in the category list.</div>
                        @else
                            <div style="font-size: .88rem; font-weight: 600; color: #1e40af; margin-bottom: 4px;">Category is inactive</div>
                            <div style="font-size: .8rem; color: #1e3a8a; line-height: 1.5;">Changes are saved after you select Save changes. Inactive categories remain hidden from new reports.</div>
                        @endif
                    </div>
                </div>

                {{-- Form action buttons --}}
                <div class="form-actions">
                    <a href="{{ route('admin.issue-categories.index') }}"
                       class="btn btn-secondary"
                       id="btn-cancel">Cancel</a>
                    <button type="submit" class="btn btn-primary" id="btn-save-category">
                        Save changes
                    </button>
                </div>
            </form>
        </div>

        {{-- ── Right: Category summary card ── --}}
        <div class="card" style="align-self: start;">
            <div class="card-title" style="margin-bottom: 16px; font-size: 1rem; font-weight: 700; color: #0d1b2e;">Category summary</div>

            {{-- Category name --}}
            <div style="font-size: 1.1rem; font-weight: 700; color: #0f172a; margin-bottom: 8px;" id="summary-category-name">
                {{ $category->name }}
            </div>

            {{-- Status badge --}}
            <div style="margin-bottom: 10px;">
                <x-status-badge :active="$category->is_active" id="summary-status-badge" />
            </div>

            {{-- Availability note --}}
            <p style="font-size: .8rem; color: #64748b; line-height: 1.5; margin-bottom: 16px;">
                @if ($category->is_active)
                    Available to residents when creating new reports.
                @else
                    Not available for new reports.
                @endif
            </p>

            <hr class="info-divider" style="border: none; border-top: 1px solid #f1f5f9; margin: 16px 0;">

            {{-- Current Priority and Target --}}
            <div class="info-section">
                <div class="info-title" style="font-size: .8rem; font-weight: 600; color: #334155; margin-bottom: 8px;">
                    Current priority and target
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <x-priority-badge :priority="$category->default_priority" id="summary-priority-badge" />
                    <span style="font-size: .84rem; color: #475569;">
                        {{ $category->target_hours }} {{ \Illuminate\Support\Str::plural('hour', $category->target_hours) }}
                    </span>
                </div>
            </div>

            <hr class="info-divider" style="border: none; border-top: 1px solid #f1f5f9; margin: 16px 0;">

            {{-- History is preserved --}}
            <div class="info-section" style="margin-bottom: 0;">
                <div class="info-title" style="font-size: .8rem; font-weight: 600; color: #334155; margin-bottom: 6px;">
                    History is preserved
                </div>
                <p class="info-text">
                    Deactivating a category does not delete categories recorded on previous reports.
                </p>
            </div>
        </div>

    </div>{{-- /.card-grid --}}

</x-layouts.admin>

