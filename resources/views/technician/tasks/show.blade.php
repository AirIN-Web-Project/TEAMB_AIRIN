@extends('layouts.technician')

@section('title', 'Task Details ' . $task->report->ticket_number)
@section('top-title', 'Task details')
@section('top-subtitle', 'My tasks / ' . $task->report->ticket_number)

@section('header-actions')
    <div class="flex items-center gap-2.5">
        <a href="{{ route('technician.tasks.index') }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
            &larr; Back to tasks
        </a>

        @if($task->status === 'assigned')
            <form method="POST" action="{{ route('technician.tasks.start', $task) }}">
                @csrf
                @method('PATCH')
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#2563EB] text-white text-xs font-semibold hover:bg-blue-700 transition cursor-pointer shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 3l14 9-14 9V3z"/>
                    </svg>
                    Start task
                </button>
            </form>
        @elseif($task->status === 'in_progress')
            {{-- Handoff to PBI-32 (Task Completion) --}}
            @if(Route::has('technician.tasks.complete'))
                <a href="{{ route('technician.tasks.complete', $task) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#2563EB] text-white text-xs font-semibold hover:bg-blue-700 transition shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    Complete task
                </a>
            @else
                <button type="button" disabled
                        title="Task completion form (PBI-32) is not integrated yet."
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#2563EB]/70 text-white text-xs font-semibold cursor-not-allowed">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    Complete task
                </button>
            @endif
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
            'assigned'    => ['label' => 'Assigned',    'class' => 'bg-purple-50 text-purple-700 border-purple-200', 'dot' => 'bg-purple-500'],
            'in_progress' => ['label' => 'In progress', 'class' => 'bg-sky-50 text-sky-700 border-sky-200',          'dot' => 'bg-sky-500'],
            'completed'   => ['label' => 'Completed',   'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'dot' => 'bg-emerald-500'],
            'postponed'   => ['label' => 'Postponed',   'class' => 'bg-orange-50 text-orange-700 border-orange-200', 'dot' => 'bg-orange-500'],
        ];

        $priorityKey = strtolower($task->report->priority ?? $task->report->category?->default_priority ?? 'medium');
        $prio = $priorityMap[$priorityKey] ?? $priorityMap['medium'];
        $stat = $statusBadge[$task->status] ?? $statusBadge['assigned'];

        $region = $task->report->region;
        $regionDisplay = $region
            ? $region->name . ($region->parent ? ', ' . $region->parent->name : '')
            : '-';

        $deadlineWib = $task->deadline->timezone('Asia/Jakarta');
        $startedWib = $task->started_at?->timezone('Asia/Jakarta');
        $finishedWib = $task->finished_at?->timezone('Asia/Jakarta');

        // Mask resident phone number (NFR-07: e.g. 0812-****-2741)
        $rawPhone = $task->report->resident->phone ?? null;
        $maskedPhone = $rawPhone && strlen($rawPhone) >= 8
            ? substr($rawPhone, 0, 4) . '-****-' . substr($rawPhone, -4)
            : ($rawPhone ?? 'Phone number unavailable');

        $histories = $task->report->statusHistories;
        $matchStatus = fn ($history, string $target) => ($history->to_status instanceof \App\Enums\ReportStatus ? $history->to_status->value : (string) $history->to_status) === $target;

        $submittedHistory = $histories->first(fn ($h) => $matchStatus($h, 'pending')) ?? $histories->first();
        $acceptedHistory  = $histories->first(fn ($h) => $matchStatus($h, 'accepted'));
        $assignedHistory  = $histories->filter(fn ($h) => $matchStatus($h, 'assigned'))->last();
        $startedHistory   = $histories->filter(fn ($h) => $matchStatus($h, 'in_progress'))->last();
        $completedHistory = $histories->filter(fn ($h) => $matchStatus($h, 'completed'))->last();

        $submittedAt = ($submittedHistory?->created_at ?? $task->report->created_at)?->timezone('Asia/Jakarta');
        $acceptedActor = $acceptedHistory?->changedBy?->name
            ?? $task->report->verifiedBy?->name
            ?? $task->assignedBy?->name
            ?? 'Officer';
        $acceptedAt = ($acceptedHistory?->created_at ?? $task->report->verified_at ?? $task->created_at)?->timezone('Asia/Jakarta');
        $assignedActor = $assignedHistory?->changedBy?->name ?? $task->assignedBy?->name ?? 'Officer';
        $assignedAt = ($assignedHistory?->created_at ?? $task->created_at)?->timezone('Asia/Jakarta');
        $startedActor = $startedHistory?->changedBy?->name ?? Auth::user()->name;
        $startedStepAt = $startedWib ?? $startedHistory?->created_at?->timezone('Asia/Jakarta');
        $completedActor = $completedHistory?->changedBy?->name ?? Auth::user()->name;
        $completedStepAt = $finishedWib ?? $completedHistory?->created_at?->timezone('Asia/Jakarta');

        $isStarted = in_array($task->status, ['in_progress', 'completed', 'postponed']) || $task->started_at;
    @endphp

    <div class="max-w-7xl mx-auto space-y-5">
        {{-- Page Title & Status Badge --}}
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#2563EB]">FEATURE 8 / TECHNICIAN</p>
                <h2 class="text-2xl font-bold text-slate-900 tracking-tight leading-tight mt-0.5">
                    {{ $task->report->category->name ?? 'Water Issue' }} in {{ $regionDisplay }}
                </h2>
                <p class="text-sm text-slate-500 mt-1">
                    @if($task->status === 'in_progress')
                        Complete the repair, then fill in notes and upload proof photo before the deadline.
                    @elseif($task->status === 'completed')
                        This repair task has been completed. Review the recorded notes and timeline below.
                    @elseif($task->status === 'postponed')
                        This task was postponed and returned for officer review or reassignment.
                    @else
                        Review location, photo, priority, and deadline before starting work.
                    @endif
                </p>
            </div>
            <span class="inline-flex items-center gap-1.5 self-start px-3 py-1 rounded-full text-xs font-semibold border whitespace-nowrap {{ $stat['class'] }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $stat['dot'] }}"></span>
                {{ $stat['label'] }}
            </span>
        </div>

        {{-- Status Banner --}}
        @if($task->status === 'assigned')
            <div class="rounded-xl border border-amber-200 bg-amber-50/80 px-5 py-3.5 flex items-start gap-3">
                <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="text-xs leading-relaxed">
                    <p class="font-bold text-amber-900">
                        Deadline: {{ $deadlineWib->format('d M Y, H:i') }} WIB
                        ({{ $task->deadline->isPast() ? 'overdue by ' . $task->deadline->locale('en')->diffForHumans(null, true) : $task->deadline->locale('en')->diffForHumans(null, true) . ' left' }})
                    </p>
                    <p class="text-amber-800/90 mt-0.5">
                        {{ $prio['label'] }} priority was set by the officer during verification. Mark the task as In progress when you begin work on site.
                    </p>
                </div>
            </div>
        @elseif($task->status === 'in_progress')
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/80 px-5 py-3.5 flex items-start gap-3">
                <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="text-xs leading-relaxed">
                    <p class="font-bold text-emerald-900">Task marked as in progress</p>
                    <p class="text-emerald-800/90 mt-0.5">
                        Report status changed to In progress{{ $startedWib ? ' on ' . $startedWib->format('d M Y, H:i') . ' WIB' : '' }} and recorded in the report status timeline. Deadline remains {{ $deadlineWib->format('d M Y, H:i') }} WIB.
                    </p>
                </div>
            </div>
        @elseif($task->status === 'completed')
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/80 px-5 py-3.5 flex items-start gap-3">
                <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="text-xs leading-relaxed">
                    <p class="font-bold text-emerald-900">Task completed</p>
                    <p class="text-emerald-800/90 mt-0.5">
                        Completed{{ $finishedWib ? ' on ' . $finishedWib->format('d M Y, H:i') . ' WIB' : '' }}{{ $task->finished_at && $task->finished_at->lte($task->deadline) ? ' (on time).' : '.' }}
                    </p>
                </div>
            </div>
        @elseif($task->status === 'postponed')
            <div class="rounded-xl border border-orange-200 bg-orange-50/80 px-5 py-3.5 flex items-start gap-3">
                <svg class="w-5 h-5 text-orange-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="text-xs leading-relaxed">
                    <p class="font-bold text-orange-900">Task postponed</p>
                    <p class="text-orange-800/90 mt-0.5">
                        Reason: {{ $task->postpone_reason ?: 'No reason provided.' }}
                    </p>
                </div>
            </div>
        @endif

        {{-- Two-Column Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Left Column: Task Information --}}
            <div class="lg:col-span-8 bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <h3 class="text-base font-bold text-slate-900">Task information</h3>
                    <span class="text-xs font-semibold text-[#2563EB]">{{ $task->report->ticket_number }}</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div>
                        <p class="text-slate-400">Category</p>
                        <p class="text-sm font-semibold text-slate-900 mt-1">{{ $task->report->category->name ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-slate-400">Priority</p>
                        <p class="text-sm font-bold mt-1 {{ $prio['text'] }}">{{ $prio['label'] }}</p>
                    </div>
                    <div>
                        <p class="text-slate-400">Region</p>
                        <p class="text-sm font-semibold text-slate-900 mt-1">{{ $regionDisplay }}</p>
                    </div>
                </div>

                <div class="text-xs">
                    <p class="text-slate-400">Full address</p>
                    <p class="text-sm font-medium text-slate-800 mt-1">{{ $task->report->address }}</p>
                </div>

                <div class="text-xs">
                    <p class="text-slate-400">Resident description</p>
                    <p class="text-sm text-slate-700 mt-1 leading-relaxed">{{ $task->report->description }}</p>
                </div>

                @if($task->repair_notes)
                    <div class="text-xs">
                        <p class="text-slate-400">Repair notes</p>
                        <p class="text-sm text-slate-700 mt-1 leading-relaxed">{{ $task->repair_notes }}</p>
                    </div>
                @endif

                {{-- Resident Photo --}}
                <div class="text-xs">
                    <p class="text-slate-400 mb-2">Photo from resident</p>
                    @if($task->report->photo_path && $photoMeta)
                        <div class="rounded-xl border border-slate-200 p-4 flex items-center justify-between gap-3 bg-slate-50/70">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-11 h-11 rounded-lg bg-[#EFF6FF] border border-blue-100 flex items-center justify-center text-[#2563EB] shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-900 truncate">{{ $photoMeta['filename'] }}</p>
                                    <p class="text-xs text-slate-400 mt-0.5">
                                        {{ $photoMeta['extension'] }}
                                        @if($photoMeta['size'])
                                            &bull; {{ $photoMeta['size'] }}
                                        @endif
                                        @if($submittedAt)
                                            &bull; {{ $submittedAt->format('d M Y, H:i') }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                            @if($photoMeta['exists'])
                                <a href="{{ route('technician.tasks.photo', $task) }}"
                                   target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition shrink-0">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                    </svg>
                                    View photo
                                </a>
                            @else
                                <span class="text-xs text-slate-400 shrink-0">File unavailable</span>
                            @endif
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 p-4 text-xs text-slate-500">
                            No photo was attached by the resident for this report.
                        </div>
                    @endif
                </div>

                {{-- Card Footer Action Buttons --}}
                @if(in_array($task->status, ['assigned', 'in_progress']))
                    <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center gap-3">
                        @if($task->status === 'assigned')
                            <form method="POST" action="{{ route('technician.tasks.start', $task) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#2563EB] text-white text-xs font-semibold hover:bg-blue-700 transition cursor-pointer shadow-sm">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 3l14 9-14 9V3z"/>
                                    </svg>
                                    Start task
                                </button>
                            </form>
                        @elseif($task->status === 'in_progress')
                            @if(Route::has('technician.tasks.complete'))
                                <a href="{{ route('technician.tasks.complete', $task) }}"
                                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#2563EB] text-white text-xs font-semibold hover:bg-blue-700 transition shadow-sm">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Complete task
                                </a>
                            @else
                                <button type="button" disabled
                                        title="Task completion form (PBI-32) is not integrated yet."
                                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#2563EB]/70 text-white text-xs font-semibold cursor-not-allowed">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Complete task
                                </button>
                            @endif

                            @if(Route::has('technician.tasks.postpone'))
                                <a href="{{ route('technician.tasks.postpone', $task) }}"
                                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 transition">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    Postpone task
                                </a>
                            @else
                                <button type="button" disabled
                                        title="Task postponement form (PBI-34) is not integrated yet."
                                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg border border-slate-200 bg-white text-slate-400 text-xs font-semibold cursor-not-allowed">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    Postpone task
                                </button>
                            @endif
                        @endif
                    </div>
                @endif
            </div>

            {{-- Right Column: Task Progress (5-Step Timeline) & Reporter Contact --}}
            <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-6">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Task progress</h3>
                    <span class="inline-flex items-center gap-1.5 mt-2.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $stat['class'] }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $stat['dot'] }}"></span>
                        {{ $stat['label'] }}
                    </span>
                </div>

                <ul class="space-y-4 text-xs">
                    {{-- 1. Report submitted --}}
                    <li class="flex items-start gap-3">
                        <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </span>
                        <div>
                            <p class="font-semibold text-slate-900">Report submitted</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                {{ $task->report->resident->name ?? 'Resident' }} (resident) &bull; {{ $submittedAt?->format('d M, H:i') ?? '-' }}
                            </p>
                        </div>
                    </li>

                    {{-- 2. Accepted --}}
                    <li class="flex items-start gap-3">
                        <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </span>
                        <div>
                            <p class="font-semibold text-slate-900">Accepted, {{ $prio['label'] }} priority</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                {{ $acceptedActor }} (officer) &bull; {{ $acceptedAt?->format('d M, H:i') ?? '-' }}
                            </p>
                        </div>
                    </li>

                    {{-- 3. Assigned to you --}}
                    <li class="flex items-start gap-3">
                        <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </span>
                        <div>
                            <p class="font-semibold text-slate-900">Assigned to you</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                {{ $assignedActor }} (officer) &bull; {{ $assignedAt?->format('d M, H:i') ?? '-' }}
                            </p>
                        </div>
                    </li>

                    {{-- 4. Work started --}}
                    <li class="flex items-start gap-3">
                        @if($isStarted)
                            <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                            <div>
                                <p class="font-semibold text-slate-900">Started by you</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">
                                    {{ $startedActor }} (technician) &bull; {{ $startedStepAt?->format('d M, H:i') ?? '-' }}
                                </p>
                            </div>
                        @else
                            <span class="w-5 h-5 rounded-full bg-[#EFF6FF] text-[#2563EB] flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                            <div>
                                <p class="font-semibold text-slate-600">Work started</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Waiting for you to mark the task</p>
                            </div>
                        @endif
                    </li>

                    {{-- 5. Repair completed / postponed --}}
                    <li class="flex items-start gap-3">
                        @if($task->status === 'completed')
                            <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                            <div>
                                <p class="font-semibold text-slate-900">Repair completed</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">
                                    {{ $completedActor }} (technician) &bull; {{ $completedStepAt?->format('d M, H:i') ?? '-' }}
                                </p>
                            </div>
                        @elseif($task->status === 'postponed')
                            <span class="w-5 h-5 rounded-full bg-orange-50 text-orange-600 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                            <div>
                                <p class="font-semibold text-orange-700">Task postponed</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $task->postpone_reason ?: 'Returned for reassignment' }}</p>
                            </div>
                        @else
                            <span class="w-5 h-5 rounded-full bg-[#EFF6FF] text-[#2563EB] flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                            <div>
                                <p class="font-semibold text-slate-600">Repair completed</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Repair notes and proof photo required</p>
                            </div>
                        @endif
                    </li>
                </ul>

                {{-- Reporter Contact (NFR-07) --}}
                <div class="pt-4 border-t border-slate-100">
                    <div class="rounded-xl bg-[#F5F7FB] border border-slate-100 p-4 text-xs">
                        <p class="text-slate-400 font-medium">Reporter contact</p>
                        <p class="font-bold text-slate-900 text-sm mt-1">{{ $task->report->resident->name ?? '-' }}</p>
                        <p class="text-slate-500 mt-0.5 leading-relaxed">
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
