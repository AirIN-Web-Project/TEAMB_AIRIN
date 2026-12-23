@extends('layouts.technician')

@section('title', 'My Repair Tasks')
@section('top-title', 'My tasks')
@section('top-subtitle', 'Repair tasks assigned to you.')

@section('header-actions')
    <a href="{{ route('technician.tasks.index') }}"
       class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
        </svg>
        Refresh data
    </a>
@endsection

@section('content')
    <div class="bg-[#F5F7FB] -mx-6 -my-6 px-8 py-7 min-h-[calc(100vh-73px)]">
        <div class="max-w-7xl mx-auto space-y-6">
            {{-- Section Header & Active Task Badge --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#2563EB]">FEATURE 8 / TECHNICIAN</p>
                    <h2 class="text-[26px] font-bold text-slate-900 tracking-tight leading-tight mt-0.5">My repair tasks</h2>
                    <p class="text-sm text-slate-500 mt-1">
                        Only tasks assigned to you are displayed. Earliest deadlines appear at the top.
                    </p>
                </div>
                <span class="inline-flex items-center self-start sm:self-center px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#EFF6FF] text-[#2563EB] border border-blue-200/80 whitespace-nowrap">
                    {{ $activeTaskCount }} active {{ Str::plural('task', $activeTaskCount) }} &bull; limit {{ $technician->max_active_tasks }}
                </span>
            </div>

            {{-- Filter Card --}}
            <form method="GET" action="{{ route('technician.tasks.index') }}"
                  class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                <div class="flex flex-col lg:flex-row lg:items-end gap-4">
                    <div class="flex-1 min-w-[160px]">
                        <label for="status" class="block text-xs font-semibold text-slate-700 mb-2">Task status</label>
                        <select id="status" name="status"
                                class="w-full h-11 rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-700 focus:border-[#2563EB] focus:ring-2 focus:ring-blue-100 focus:outline-none">
                            <option value="">All statuses</option>
                            <option value="assigned" @selected(request('status') === 'assigned')>Assigned</option>
                            <option value="in_progress" @selected(request('status') === 'in_progress')>In progress</option>
                            <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                            <option value="postponed" @selected(request('status') === 'postponed')>Postponed</option>
                        </select>
                    </div>

                    <div class="flex-1 min-w-[160px]">
                        <label for="priority" class="block text-xs font-semibold text-slate-700 mb-2">Priority</label>
                        <select id="priority" name="priority"
                                class="w-full h-11 rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-700 focus:border-[#2563EB] focus:ring-2 focus:ring-blue-100 focus:outline-none">
                            <option value="">All priorities</option>
                            <option value="urgent" @selected(request('priority') === 'urgent')>Urgent</option>
                            <option value="high" @selected(request('priority') === 'high')>High</option>
                            <option value="medium" @selected(request('priority') === 'medium')>Medium</option>
                            <option value="low" @selected(request('priority') === 'low')>Low</option>
                        </select>
                    </div>

                    <div class="flex-1 min-w-[160px]">
                        <label for="sort" class="block text-xs font-semibold text-slate-700 mb-2">Sort by</label>
                        <select id="sort" name="sort"
                                class="w-full h-11 rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-700 focus:border-[#2563EB] focus:ring-2 focus:ring-blue-100 focus:outline-none">
                            <option value="deadline_asc" @selected(request('sort', 'deadline_asc') === 'deadline_asc')>Earliest deadline</option>
                            <option value="deadline_desc" @selected(request('sort') === 'deadline_desc')>Latest deadline</option>
                            <option value="newest" @selected(request('sort') === 'newest')>Recently assigned</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-4 shrink-0">
                        <button type="submit"
                                class="h-11 inline-flex justify-center items-center gap-2 px-5 rounded-xl bg-[#2563EB] text-white text-sm font-semibold hover:bg-blue-700 transition cursor-pointer shadow-xs whitespace-nowrap">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                            </svg>
                            Apply filters
                        </button>
                        <a href="{{ route('technician.tasks.index') }}"
                           class="text-sm font-semibold text-[#2563EB] hover:text-blue-800 transition whitespace-nowrap">
                            Reset
                        </a>
                    </div>
                </div>
            </form>

            {{-- Task List Table --}}
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-[0_1px_2px_rgba(15,23,42,0.03)] overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-[15px] font-bold text-slate-900">Task list</h3>
                    <span class="text-xs text-slate-400">
                        Order: {{ request('sort') === 'deadline_desc' ? 'latest deadline' : (request('sort') === 'newest' ? 'recently assigned' : 'earliest deadline') }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/70 text-xs font-semibold text-slate-500">
                                <th class="py-3.5 px-6">Ticket &amp; category</th>
                                <th class="py-3.5 px-4">Location</th>
                                <th class="py-3.5 px-4">Priority</th>
                                <th class="py-3.5 px-4">Deadline</th>
                                <th class="py-3.5 px-4">Status</th>
                                <th class="py-3.5 px-6 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse($tasks as $task)
                                @php
                                    $priorityMap = [
                                        'urgent' => ['label' => 'Urgent', 'class' => 'bg-rose-50 text-rose-600 border-rose-200/80',   'dot' => 'bg-rose-500'],
                                        'high'   => ['label' => 'High',   'class' => 'bg-amber-50 text-amber-600 border-amber-200/80', 'dot' => 'bg-amber-500'],
                                        'medium' => ['label' => 'Medium', 'class' => 'bg-blue-50 text-blue-600 border-blue-200/80',    'dot' => 'bg-blue-500'],
                                        'low'    => ['label' => 'Low',    'class' => 'bg-slate-50 text-slate-600 border-slate-200/80', 'dot' => 'bg-slate-400'],
                                    ];
                                    $statusMap = [
                                        'assigned'    => ['label' => 'Assigned',    'class' => 'bg-purple-50 text-purple-600 border-purple-200/80', 'dot' => 'bg-purple-500'],
                                        'in_progress' => ['label' => 'In progress', 'class' => 'bg-sky-50 text-sky-600 border-sky-200/80',          'dot' => 'bg-sky-500'],
                                        'completed'   => ['label' => 'Completed',   'class' => 'bg-emerald-50 text-emerald-600 border-emerald-200/80', 'dot' => 'bg-emerald-500'],
                                        'postponed'   => ['label' => 'Postponed',   'class' => 'bg-orange-50 text-orange-600 border-orange-200/80', 'dot' => 'bg-orange-500'],
                                    ];
                                    $priorityKey = strtolower($task->report->priority ?? $task->report->category?->default_priority ?? 'medium');
                                    $prio = $priorityMap[$priorityKey] ?? $priorityMap['medium'];
                                    $stat = $statusMap[$task->status] ?? $statusMap['assigned'];
                                    $region = $task->report->region;
                                    $locationSub = $region?->parent
                                        ? ($region->parent->level === 'sub_district' ? 'Sub-district: ' : '') . $region->parent->name
                                        : ($task->report->address ?: '-');
                                    $deadlineWib = $task->deadline->timezone('Asia/Jakarta');
                                    $hoursLeft = now()->diffInHours($task->deadline, false);
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="py-4 px-6 whitespace-nowrap">
                                        <a href="{{ route('technician.tasks.show', $task) }}" class="font-semibold text-[#2563EB] hover:underline text-xs">
                                            {{ $task->report->ticket_number }}
                                        </a>
                                        <p class="font-medium text-slate-800 text-[13px] mt-0.5">{{ $task->report->category->name ?? '-' }}</p>
                                    </td>
                                    <td class="py-4 px-4">
                                        <p class="font-semibold text-slate-800 text-[13px]">{{ $region->name ?? '-' }}</p>
                                        <p class="text-[11px] text-slate-400 truncate max-w-[220px] mt-0.5">{{ $locationSub }}</p>
                                    </td>
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $prio['class'] }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $prio['dot'] }}"></span>
                                            {{ $prio['label'] }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <p class="font-semibold text-slate-800 text-[13px]">{{ $deadlineWib->format('d M Y, H:i') }}</p>
                                        @if(in_array($task->status, ['assigned', 'in_progress']))
                                            @if($task->deadline->isPast())
                                                <p class="text-[11px] mt-0.5 text-rose-600 font-semibold">
                                                    Overdue by {{ $task->deadline->locale('en')->diffForHumans(null, true) }}
                                                </p>
                                            @else
                                                <p class="text-[11px] mt-0.5 {{ $hoursLeft <= 15 ? 'text-rose-500 font-medium' : 'text-amber-600 font-medium' }}">
                                                    {{ $task->deadline->locale('en')->diffForHumans(null, true) }} left
                                                </p>
                                            @endif
                                        @elseif($task->status === 'completed')
                                            <p class="text-[11px] text-emerald-600 font-medium mt-0.5">
                                                {{ $task->finished_at && $task->finished_at->lte($task->deadline) ? 'Completed on time' : 'Completed after deadline' }}
                                            </p>
                                        @elseif($task->status === 'postponed')
                                            <p class="text-[11px] text-orange-600 mt-0.5">
                                                Postponed{{ $task->postpone_reason ? ': ' . \Illuminate\Support\Str::limit($task->postpone_reason, 28) : '' }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $stat['class'] }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $stat['dot'] }}"></span>
                                            {{ $stat['label'] }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-6 text-right whitespace-nowrap">
                                        <a href="{{ route('technician.tasks.show', $task) }}"
                                           class="inline-flex items-center gap-1 text-xs font-semibold text-[#2563EB] hover:text-blue-800">
                                            Details
                                            <span aria-hidden="true">&rsaquo;</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-12 px-6 text-center text-slate-500 text-xs">
                                        No tasks are currently assigned to you.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Table Footer Summary --}}
                <div class="px-6 py-4 border-t border-slate-100 bg-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-slate-500">
                    <span>
                        Showing {{ $tasks->firstItem() ?? 0 }}&ndash;{{ $tasks->lastItem() ?? 0 }} of {{ $tasks->total() }} {{ Str::plural('task', $tasks->total()) }}
                    </span>
                    <div class="flex items-center gap-3">
                        <span>Page {{ $tasks->currentPage() }} of {{ $tasks->lastPage() }}</span>
                        @if($tasks->hasPages())
                            {{ $tasks->links() }}
                        @endif
                    </div>
                </div>
            </div>

            {{-- Bottom Helper Note --}}
            <p class="text-xs text-slate-400">
                Active tasks = Assigned or In progress. While the limit is reached, officers cannot assign new tasks to you.
            </p>
        </div>
    </div>
@endsection
