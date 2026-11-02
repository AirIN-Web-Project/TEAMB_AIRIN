<x-layouts.admin
    title="Manage Issue Categories"
    topbarTitle="Issue Categories"
>
    <x-slot name="breadcrumb">Manage Issue Categories</x-slot>

    <x-slot name="topbarAction">
        <a href="{{ route('admin.issue-categories.create') }}" class="btn btn-primary"
           id="btn-add-category">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            Add Category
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

    {{-- Placeholder content — real list implemented in PBI-06 --}}
    <div class="card" style="text-align:center; padding: 60px 24px; color: #9ca3af;">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#d1d5db"
             stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
             style="margin: 0 auto 16px;">
            <path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/>
            <line x1="7" y1="7" x2="7.01" y2="7"/>
        </svg>
        <p style="font-size:1rem; font-weight:600; color:#374151; margin-bottom:6px;">Manage Issue Categories</p>
        <p style="font-size:0.84rem;">The category list will be available in PBI-06.</p>
    </div>
</x-layouts.admin>
