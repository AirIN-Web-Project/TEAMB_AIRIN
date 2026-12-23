<div class="space-y-6">
    <!-- Top Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl lg:text-3xl font-bold tracking-tight text-slate-900">
                Technician Assignments
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Assign available regional technicians, set handling deadlines, and replace unavailable technicians.
            </p>
        </div>
        <div>
            <button wire:click="refreshList"
                    wire:loading.attr="disabled"
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-xs hover:bg-slate-50 hover:text-slate-900 focus:outline-hidden transition cursor-pointer">
                <svg wire:loading.class="animate-spin" class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>Refresh</span>
            </button>
        </div>
    </div>

    <!-- Stats Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500">Ready for assignment</span>
                    <div class="mt-2 text-3xl font-bold text-slate-900 tracking-tight" id="stat-ready-count">
                        {{ $readyCount }}
                    </div>
                    <div class="mt-2 text-xs text-slate-500">
                        Accepted reports awaiting technician
                    </div>
                </div>
                <div class="rounded-xl p-2.5 text-blue-600 bg-blue-50 border border-blue-100">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500">Active assignments</span>
                    <div class="mt-2 text-3xl font-bold text-slate-900 tracking-tight" id="stat-active-count">
                        {{ $activeAssignmentsCount }}
                    </div>
                    <div class="mt-2 text-xs text-slate-500">
                        Currently handled by technicians
                    </div>
                </div>
                <div class="rounded-xl p-2.5 text-emerald-600 bg-emerald-50 border border-emerald-100">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500">Unavailable tech alerts</span>
                    <div class="mt-2 text-3xl font-bold {{ $unavailableAlertsCount > 0 ? 'text-rose-600' : 'text-slate-900' }} tracking-tight" id="stat-unavailable-count">
                        {{ $unavailableAlertsCount }}
                    </div>
                    <div class="mt-2 text-xs text-slate-500">
                        Assigned tasks needing replacement
                    </div>
                </div>
                <div class="rounded-xl p-2.5 text-rose-600 bg-rose-50 border border-rose-100">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs">
        <form wire:submit.prevent="applyFilters" class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 flex-1">
                <div>
                    <label for="regionFilter" class="block text-xs font-semibold text-slate-700 mb-1.5">Region</label>
                    <select id="regionFilter"
                            wire:model="regionFilter"
                            class="block w-full rounded-xl border border-slate-200 bg-white py-2.5 px-3.5 text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-hidden transition">
                        <option value="all">All regions</option>
                        @foreach ($regions as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="statusFilter" class="block text-xs font-semibold text-slate-700 mb-1.5">Assignment Status</label>
                    <select id="statusFilter"
                            wire:model="statusFilter"
                            class="block w-full rounded-xl border border-slate-200 bg-white py-2.5 px-3.5 text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-hidden transition">
                        <option value="all">All statuses</option>
                        <option value="unassigned">Ready to assign (Accepted)</option>
                        <option value="assigned">Already assigned</option>
                        <option value="needs_replacement">Needs replacement (Tech unavailable)</option>
                    </select>
                </div>

                <div>
                    <label for="search" class="block text-xs font-semibold text-slate-700 mb-1.5">Search</label>
                    <input type="text"
                           id="search"
                           wire:model="search"
                           placeholder="Ticket #, title, or technician..."
                           class="block w-full rounded-xl border border-slate-200 bg-white py-2.5 px-3.5 text-sm text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-hidden transition">
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2 lg:pt-0">
                <button type="submit"
                        id="btn-apply-filters"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-500/30 hover:bg-blue-700 transition cursor-pointer">
                    <span>Apply filters</span>
                </button>
                <button type="button"
                        wire:click="resetFilters"
                        id="btn-reset-filters"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-blue-600 hover:text-blue-800 hover:bg-blue-50 transition cursor-pointer">
                    Reset
                </button>
            </div>
        </form>
    </div>

    <!-- Reports Table -->
    <div class="rounded-2xl border border-slate-200/90 bg-white shadow-xs overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
            <div class="flex items-center gap-2.5">
                <h2 class="text-base font-bold text-slate-900">Accepted & Assigned Reports</h2>
                <span class="inline-flex items-center justify-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-bold text-blue-600 ring-1 ring-inset ring-blue-600/20">
                    {{ $reports->total() }}
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left">
                <thead class="bg-slate-50/70 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-3.5 pl-6 pr-4">Report</th>
                        <th class="py-3.5 px-4">Region</th>
                        <th class="py-3.5 px-4">Priority</th>
                        <th class="py-3.5 px-4">Assigned Technician</th>
                        <th class="py-3.5 px-4">Deadline</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 pl-4 pr-6 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white text-sm">
                    @forelse ($reports as $report)
                        @php
                            $activeAssignment = $report->activeAssignment;
                            $assignedTech = $activeAssignment?->technician;
                            $techUnavailable = $assignedTech && ! $assignedTech->isAvailableForAssignment();
                            $statusValue = $report->status instanceof \App\Enums\ReportStatus ? $report->status->value : (string) $report->status;
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition" id="assignment-row-{{ $report->id }}">
                            <td class="py-4 pl-6 pr-4 align-middle">
                                <div class="font-bold text-slate-900 leading-snug">
                                    {{ $report->title ?: \Illuminate\Support\Str::limit($report->description, 48) }}
                                </div>
                                <div class="mt-1 flex items-center gap-1.5 text-xs text-slate-400">
                                    <span class="font-mono text-slate-500 font-medium">{{ $report->ticket_number }}</span>
                                    <span>·</span>
                                    <span>{{ $report->category->name ?? 'Uncategorized' }}</span>
                                </div>
                            </td>

                            <td class="py-4 px-4 align-middle whitespace-nowrap text-slate-700 font-semibold">
                                {{ $report->region->name ?? 'Unknown' }}
                            </td>

                            <td class="py-4 px-4 align-middle whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 capitalize">
                                    {{ $report->priority ?? ($report->category->default_priority ?? 'medium') }}
                                </span>
                            </td>

                            <td class="py-4 px-4 align-middle whitespace-nowrap">
                                @if ($assignedTech)
                                    <div class="font-semibold text-slate-900">{{ $assignedTech->name }}</div>
                                    @if ($techUnavailable)
                                        <span class="inline-flex items-center gap-1 mt-1 rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                            Unavailable — Replace
                                        </span>
                                    @else
                                        <span class="text-xs text-emerald-600 font-medium">Available</span>
                                    @endif
                                @else
                                    <span class="text-xs font-medium text-slate-400 italic">Unassigned</span>
                                @endif
                            </td>

                            <td class="py-4 px-4 align-middle whitespace-nowrap">
                                @if ($activeAssignment)
                                    <div class="text-slate-700 font-medium">{{ $activeAssignment->deadline->format('d M Y') }}</div>
                                    <div class="text-xs text-slate-400">{{ $activeAssignment->deadline->format('H:i') }} WIB</div>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>

                            <td class="py-4 px-4 align-middle whitespace-nowrap">
                                @if ($techUnavailable)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                        Needs Replacement
                                    </span>
                                @elseif ($statusValue === 'assigned')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-purple-50 px-2.5 py-1 text-xs font-semibold text-purple-700 ring-1 ring-inset ring-purple-600/20">
                                        Assigned
                                    </span>
                                @elseif ($statusValue === 'in_progress')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700 ring-1 ring-inset ring-sky-600/20">
                                        In Progress
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 ring-1 ring-inset ring-blue-600/20">
                                        Accepted
                                    </span>
                                @endif
                            </td>

                            <td class="py-4 pl-4 pr-6 align-middle text-right whitespace-nowrap">
                                <a href="{{ route('officer.assignments.manage', $report) }}"
                                   id="manage-assignment-{{ $report->id }}"
                                   class="inline-flex items-center gap-1 text-sm font-semibold text-blue-600 hover:text-blue-800 transition">
                                    <span>{{ $activeAssignment ? ($techUnavailable ? 'Replace tech' : 'Manage') : 'Assign tech' }}</span>
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <p class="font-semibold text-slate-700">No accepted or assigned reports found</p>
                                <p class="text-xs text-slate-400 mt-1">Accept a report from Verify Reports first, or adjust your filters.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($reports->hasPages())
            <div class="border-t border-slate-100 px-6 py-4 bg-white">
                {{ $reports->links() }}
            </div>
        @endif
    </div>
</div>
