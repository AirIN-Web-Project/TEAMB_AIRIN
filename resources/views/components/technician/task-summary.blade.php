@props([
    'report',
    'heading' => null,
    'note' => 'Only your own tasks that are In progress can be completed.',
])

@php
    [$priorityText, $priorityClass] = match (strtolower((string) $report->priority)) {
        'urgent' => ['Urgent', 'border-[#fecaca] bg-[#fef2f2] text-[#dc2626]'],
        'high' => ['High', 'border-[#fed7aa] bg-[#fff7ed] text-[#ea580c]'],
        'medium' => ['Medium', 'border-[#fde68a] bg-[#fffbeb] text-[#b45309]'],
        default => ['Low', 'border-[#e2e8f0] bg-[#f8fafc] text-[#475569]'],
    };

    [$statusText, $statusClass] = match ($report->status) {
        \App\Enums\ReportStatus::Completed, \App\Enums\ReportStatus::Closed => ['Repair completed', 'border-[#bbf7d0] bg-[#f0fdf4] text-[#15803d]'],
        \App\Enums\ReportStatus::Postponed => ['Postponed', 'border-[#fde68a] bg-[#fffbeb] text-[#b45309]'],
        default => ['In progress', 'border-[#bfdbfe] bg-[#eff6ff] text-[#1d4ed8]'],
    };

    $location = collect([$report->region?->parent?->name, $report->region?->name, $report->locationAddress()])->filter()->implode(' / ');
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border border-[#e8edf5] bg-white p-5 shadow-[0_1px_3px_rgba(17,24,43,0.04)]']) }} data-test="task-summary">
    @if ($heading)
        <h2 class="mb-4 text-[15px] font-bold">{{ $heading }}</h2>
    @endif

    <div class="flex items-center justify-between gap-3">
        <span class="text-[12px] font-semibold text-[#2563eb]">{{ $report->ticket_number }}</span>
        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-medium {{ $priorityClass }}">
            <span class="size-1.5 rounded-full bg-current"></span>{{ $priorityText }}
        </span>
    </div>

    <h3 class="mt-3 text-[20px] font-bold">{{ $report->title ?: $report->category?->name }}</h3>

    <span class="mt-3 inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-medium {{ $statusClass }}">
        <span class="size-1.5 rounded-full bg-current"></span>{{ $statusText }}
    </span>

    <ul class="mt-4 space-y-3 text-[12px] text-[#5b6b85]">
        <li class="flex items-start gap-2.5">
            <svg class="mt-px size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/></svg>
            {{ $location }}
        </li>
        <li class="flex items-start gap-2.5">
            <svg class="mt-px size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            Assigned to {{ $report->technician?->name ?? auth()->user()->name }} • My task
        </li>
    </ul>

    @if ($note)
        <p class="mt-4 text-[11px] leading-relaxed text-[#8791a4]">{{ $note }}</p>
    @endif
</div>
