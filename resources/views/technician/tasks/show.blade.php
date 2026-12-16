@extends('layouts.technician')

@section('title', 'Task Details ' . $task->report->ticket_number)
@section('top-title', 'Task details')
@section('top-subtitle', 'My tasks / ' . $task->report->ticket_number)

@section('header-actions')
    <div class="flex items-center gap-2.5">
        <a href="{{ route('technician.tasks.index') }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
            &larr; Back to tasks
        </a>

        @if($task->status === 'assigned')
            {{-- PBI-31 action button (activated in PBI-31) --}}
            <button type="button" disabled
                    title="Start Task action will be enabled in PBI-31"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 text-white text-xs font-semibold opacity-95 cursor-not-allowed">
                &#9655; Start task
            </button>
        @elseif($task->status === 'in_progress')
            {{-- Handoff to PBI-32 --}}
            <a href="#complete-task"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700 transition">
                &#10003; Complete task
            </a>
        @endif
    </div>
@endsection

@section('content')
    @php
        $priorityMap = [
            'urgent' => ['label' => 'Urgent', 'text' => 'text-rose-600'],
            'high'   => ['label' => 'High',   'text' => 'text-amber-600'],
            'medium' => ['label' => 'Medium', 'text' => 'text-blue-600'],
            'low'    => ['label' => 'Low',    'text' => 'text-slate-600'],
        ];
        $statusBadge = [
            'assigned'    => ['label' => 'Assigned',    'class' => 'bg-purple-50 text-purple-600 border-purple-200'],
            'in_progress' => ['label' => 'In progress', 'class' => 'bg-sky-50 text-sky-600 border-sky-200'],
            'completed'   => ['label' => 'Completed',   'class' => 'bg-emerald-50 text-emerald-600 border-emerald-200'],
            'postponed'   => ['label' => 'Postponed',   'class' => 'bg-orange-50 text-orange-600 border-orange-200'],
        ];
        $prio = $priorityMap[$task->report->priority ?? 'medium'] ?? $priorityMap['medium'];
        $stat = $statusBadge[$task->status] ?? $statusBadge['assigned'];

        // Mask resident phone number (e.g., 0812-****-2741)
        $rawPhone = $task->report->resident->phone ?? null;
        $maskedPhone = $rawPhone && strlen($rawPhone) >= 8
            ? substr($rawPhone, 0, 4) . '-****-' . substr($rawPhone, -4)
            : ($rawPhone ?? 'Phone number unavailable');

        $histories = $task->report->statusHistories;
        $submittedHistory = $histories->firstWhere('to_status', 'pending') ?? $histories->first();
        $acceptedHistory  = $histories->firstWhere('to_status', 'accepted');
        $assignedHistory  = $histories->where('to_status', 'assigned')->last();
        $startedHistory   = $histories->where('to_status', 'in_progress')->last();
        $completedHistory = $histories->where('to_status', 'completed')->last();
    @endphp

    <div class="max-w-6xl mx-auto space-y-6">
        {{-- Page Title & Status Badge --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-blue-600">FEATURE 8 / TECHNICIAN</p>
                <h2 class="text-2xl font-bold text-slate-900 mt-0.5">
                    {{ $task->report->category->name ?? 'Water Issue' }} in {{ $task->report->region->name ?? '-' }}
                </h2>
                <p class="text-sm text-slate-500 mt-0.5">
                    @if($task->status === 'in_progress')
                        Complete the repair, then fill in notes and upload proof photo before the deadline.
                    @else
                        Review location, photo, priority, and deadline before starting work.
                    @endif
                </p>
            </div>
            <span class="inline-flex items-center self-start px-3 py-1 rounded-full text-xs font-semibold border {{ $stat['class'] }}">
                &bull; {{ $stat['label'] }}
            </span>
        </div>

        {{-- Status Banner --}}
        @if($task->status === 'assigned')
            <div class="rounded-xl border border-amber-200 bg-amber-50/80 px-5 py-3.5 flex items-start gap-3">
                <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    <p class="text-sm font-semibold text-amber-900">
                        Deadline: {{ $task->deadline->format('d M Y, H:i') }} WIB
                        ({{ $task->deadline->isPast() ? 'overdue' : $task->deadline->locale('en')->diffForHumans(null, true) . ' left' }})
                    </p>
                    <p class="text-xs text-amber-800 mt-0.5">
                        {{ $prio['label'] }} priority was set by the officer during verification. Mark the task as In progress when you begin work on site.
                    </p>
                </div>
            </div>
        @elseif($task->status === 'in_progress')
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/80 px-5 py-3.5 flex items-start gap-3">
                <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    <p class="text-sm font-semibold text-emerald-900">Task marked as in progress</p>
                    <p class="text-xs text-emerald-800 mt-0.5">
                        Report status changed to In progress{{ $task->started_at ? ' on ' . $task->started_at->format('d M Y, H:i') . ' WIB' : '' }}, and the resident has been notified. Deadline remains {{ $task->deadline->format('d M Y, H:i') }} WIB.
                    </p>
                </div>
            </div>
        @endif

        {{-- Two-Column Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Left Column: Task Information --}}
            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 shadow-xs space-y-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <h3 class="text-base font-bold text-slate-900">Task information</h3>
                    <span class="text-xs font-semibold text-blue-600">{{ $task->report->ticket_number }}</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                    <div>
                        <p class="text-xs text-slate-400">Category</p>
                        <p class="font-semibold text-slate-900 mt-0.5">{{ $task->report->category->name ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400">Priority</p>
                        <p class="font-semibold mt-0.5 {{ $prio['text'] }}">{{ $prio['label'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400">Region</p>
                        <p class="font-semibold text-slate-900 mt-0.5">{{ $task->report->region->name ?? '-' }}</p>
                    </div>
                </div>

                <div class="text-sm">
                    <p class="text-xs text-slate-400">Full address</p>
                    <p class="font-medium text-slate-800 mt-0.5">{{ $task->report->address }}</p>
                </div>

                <div class="text-sm">
                    <p class="text-xs text-slate-400">Resident description</p>
                    <p class="text-slate-700 mt-0.5 leading-relaxed">{{ $task->report->description }}</p>
                </div>

                {{-- Resident Photo --}}
                <div class="text-sm">
                    <p class="text-xs text-slate-400 mb-2">Photo from resident</p>
                    @if($task->report->photo_path)
                        <div class="rounded-lg border border-slate-200 p-3 flex items-center justify-between bg-slate-50/50">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-md bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-slate-800 truncate">{{ basename($task->report->photo_path) }}</p>
                                    <p class="text-[11px] text-slate-400">Resident report photo attachment</p>
                                </div>
                            </div>
                            <a href="{{ asset('storage/' . $task->report->photo_path) }}"
                               target="_blank"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">
                                View photo
                            </a>
                        </div>
                    @else
                        <div class="rounded-lg border border-dashed border-slate-200 p-3 text-xs text-slate-400">
                            No photo was attached by the resident for this report.
                        </div>
                    @endif
                </div>

                {{-- Card Footer Action Buttons --}}
                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-3">
                    @if($task->status === 'assigned')
                        <button type="button" disabled
                                title="Start Task action will be enabled in PBI-31"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-blue-600 text-white text-xs font-semibold opacity-95 cursor-not-allowed">
                            &#9655; Start task
                        </button>
                    @elseif($task->status === 'in_progress')
                        <a href="#complete-task"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700 transition">
                            &#10003; Complete task
                        </a>
                        <a href="#postpone-task"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 transition">
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Postpone task
                        </a>
                    @endif
                </div>
            </div>

            {{-- Right Column: Task Progress (5-Step Timeline) & Reporter Contact --}}
            <div>
                <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs space-y-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-900">Task progress</h3>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium border {{ $stat['class'] }}">
                            &bull; {{ $stat['label'] }}
                        </span>
                    </div>

                    <ul class="space-y-4 text-xs">
                        {{-- 1. Report submitted --}}
                        <li class="flex items-start gap-3">
                            <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5 font-bold">&#10003;</span>
                            <div>
                                <p class="font-semibold text-slate-900">Report submitted</p>
                                <p class="text-slate-400 mt-0.5">
                                    {{ $task->report->resident->name ?? 'Resident' }} (resident) &bull; {{ ($submittedHistory?->created_at ?? $task->report->created_at)?->format('d M, H:i') }}
                                </p>
                            </div>
                        </li>

                        {{-- 2. Accepted --}}
                        <li class="flex items-start gap-3">
                            <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5 font-bold">&#10003;</span>
                            <div>
                                <p class="font-semibold text-slate-900">Accepted, {{ $prio['label'] }} priority</p>
                                <p class="text-slate-400 mt-0.5">
                                    {{ ($acceptedHistory?->changedBy ?? $task->assignedBy)?->name ?? 'Officer' }} (officer) &bull; {{ ($acceptedHistory?->created_at ?? $task->created_at)?->format('d M, H:i') }}
                                </p>
                            </div>
                        </li>

                        {{-- 3. Assigned to you --}}
                        <li class="flex items-start gap-3">
                            <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5 font-bold">&#10003;</span>
                            <div>
                                <p class="font-semibold text-slate-900">Assigned to you</p>
                                <p class="text-slate-400 mt-0.5">
                                    {{ ($assignedHistory?->changedBy ?? $task->assignedBy)?->name ?? 'Officer' }} (officer) &bull; {{ ($assignedHistory?->created_at ?? $task->created_at)?->format('d M, H:i') }}
                                </p>
                            </div>
                        </li>

                        {{-- 4. Work started --}}
                        @php $isStarted = in_array($task->status, ['in_progress', 'completed', 'postponed']) || $task->started_at; @endphp
                        <li class="flex items-start gap-3">
                            @if($isStarted)
                                <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5 font-bold">&#10003;</span>
                                <div>
                                    <p class="font-semibold text-slate-900">Started by you</p>
                                    <p class="text-slate-400 mt-0.5">
                                        {{ Auth::user()->name }} (technician) &bull; {{ ($task->started_at ?? $startedHistory?->created_at)?->format('d M, H:i') }}
                                    </p>
                                </div>
                            @else
                                <span class="w-5 h-5 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center shrink-0 mt-0.5">&#9719;</span>
                                <div>
                                    <p class="font-semibold text-slate-600">Work started</p>
                                    <p class="text-slate-400 mt-0.5">Waiting for you to mark the task</p>
                                </div>
                            @endif
                        </li>

                        {{-- 5. Repair completed --}}
                        <li class="flex items-start gap-3">
                            @if($task->status === 'completed')
                                <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5 font-bold">&#10003;</span>
                                <div>
                                    <p class="font-semibold text-slate-900">Repair completed</p>
                                    <p class="text-slate-400 mt-0.5">
                                        {{ Auth::user()->name }} (technician) &bull; {{ ($task->finished_at ?? $completedHistory?->created_at)?->format('d M, H:i') }}
                                    </p>
                                </div>
                            @else
                                <span class="w-5 h-5 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center shrink-0 mt-0.5">&#9719;</span>
                                <div>
                                    <p class="font-semibold text-slate-600">Repair completed</p>
                                    <p class="text-slate-400 mt-0.5">Repair notes and proof photo required</p>
                                </div>
                            @endif
                        </li>
                    </ul>

                    {{-- Reporter Contact (NFR-07) --}}
                    <div class="rounded-lg bg-slate-50 border border-slate-100 p-3.5 text-xs">
                        <p class="text-slate-400 font-medium">Reporter contact</p>
                        <p class="font-bold text-slate-900 text-sm mt-1">{{ $task->report->resident->name ?? '-' }}</p>
                        <p class="text-slate-500 mt-0.5">
                            {{ $maskedPhone }} &bull; For on-site repair coordination only.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bottom Privacy Note --}}
        <p class="text-xs text-slate-400">
            Resident address and contact details are visible only to assigned officers and technicians.
        </p>
    </div>
@endsection
