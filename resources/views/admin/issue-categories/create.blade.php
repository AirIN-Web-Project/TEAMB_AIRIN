<x-layouts.admin
    title="Add Category"
    topbarTitle="Add Category"
>
    {{-- Breadcrumb slot --}}
    <x-slot name="breadcrumb">
        <a href="{{ route('admin.issue-categories.index') }}">Manage Issue Categories</a>
        <span>/</span>
        Add Category
    </x-slot>

    {{-- "Back to Categories" button in the top bar --}}
    <x-slot name="topbarAction">
        <a href="{{ route('admin.issue-categories.index') }}" class="btn-back" id="btn-back-to-categories">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 18 9 12 15 6"/>
            </svg>
            Back to Categories
        </a>
    </x-slot>

    {{-- Feature badge + page heading --}}
    <div class="feature-badge" id="feature-label">FEATURE 2 / ADMIN • FR-02</div>
    <h1 class="page-heading">Add Issue Category</h1>
    <p class="page-subtitle">Create a new category to help officers decide how to handle reports.</p>

    {{-- Two-column card grid --}}
    <div class="card-grid">

        {{-- ── Left: Detail form card ── --}}
        <div class="card">
            <div class="card-header">
                <span class="card-title">Category Details</span>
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
                    Category was not added. Please check the highlighted fields.
                </div>
            @endif

            <form method="POST" action="{{ route('admin.issue-categories.store') }}" id="form-add-category" novalidate>
                @csrf

                {{-- Category Name --}}
                <div class="form-group">
                    <label for="name" class="form-label">Category Name *</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}"
                        value="{{ old('name') }}"
                        placeholder="e.g. No Water"
                        maxlength="100"
                        autocomplete="off"
                    >
                    @error('name')
                        <p class="form-error" id="error-name">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Priority --}}
                <div class="form-group">
                    <label for="default_priority" class="form-label">Priority *</label>
                    <div class="select-wrapper">
                        <select
                            id="default_priority"
                            name="default_priority"
                            class="form-control {{ $errors->has('default_priority') ? 'is-invalid' : '' }}"
                        >
                            <option value="" disabled {{ old('default_priority') ? '' : 'selected' }}>Select priority</option>
                            <option value="low"    {{ old('default_priority') === 'low'    ? 'selected' : '' }}>Low</option>
                            <option value="medium" {{ old('default_priority') === 'medium' ? 'selected' : '' }}>Medium</option>
                            <option value="high"   {{ old('default_priority') === 'high'   ? 'selected' : '' }}>High</option>
                            <option value="urgent" {{ old('default_priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                        </select>
                    </div>
                    @error('default_priority')
                        <p class="form-error" id="error-priority">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Target handling time --}}
                <div class="form-group">
                    <label for="target_hours" class="form-label">Target Handling Time (hours) *</label>
                    <input
                        type="number"
                        id="target_hours"
                        name="target_hours"
                        class="form-control {{ $errors->has('target_hours') ? 'is-invalid' : '' }}"
                        value="{{ old('target_hours') }}"
                        placeholder="e.g. 24"
                        min="1"
                        step="1"
                    >
                    @error('target_hours')
                        <p class="form-error" id="error-target-hours">{{ $message }}</p>
                    @enderror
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
                    >{{ old('description') }}</textarea>
                    @error('description')
                        <p class="form-error" id="error-description">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Form action buttons --}}
                <div class="form-actions">
                    <a href="{{ route('admin.issue-categories.index') }}"
                       class="btn btn-secondary"
                       id="btn-cancel">Cancel</a>
                    <button type="submit" class="btn btn-primary" id="btn-submit-category">
                        Add Category
                    </button>
                </div>
            </form>
        </div>

        {{-- ── Right: Category rules info card ── --}}
        <div class="card" style="align-self: start;">
            <div class="card-title" style="margin-bottom:12px;">Category Rules</div>

            <div class="info-section">
                <p class="info-text">
                    Name, priority, and target time are required. The category name must be unique
                    and cannot be empty.
                </p>
            </div>

            <hr class="info-divider">

            <div class="info-section">
                <div class="info-title">Priority Options</div>
                <div class="pill-row">
                    <span class="pill pill-low">
                        <span class="pill-dot"></span> Low
                    </span>
                    <span class="pill pill-medium">
                        <span class="pill-dot"></span> Medium
                    </span>
                    <span class="pill pill-high">
                        <span class="pill-dot"></span> High
                    </span>
                    <span class="pill pill-urgent">
                        <span class="pill-dot"></span> Urgent
                    </span>
                </div>
                <p class="info-text" style="margin-top:8px;">
                    Target handling time is stated in hours and must be a positive number,
                    for example 6, 12, or 24 hours.
                </p>
            </div>

            <hr class="info-divider">

            <div class="info-section">
                <div class="info-title">Status after creation</div>
                <div class="pill-row">
                    <span class="pill pill-active">
                        <span class="pill-dot"></span> Active
                    </span>
                </div>
                <p class="info-text" style="margin-top:8px;">
                    Active categories are available in the new report form.
                </p>
            </div>
        </div>

    </div>{{-- /.card-grid --}}

</x-layouts.admin>
