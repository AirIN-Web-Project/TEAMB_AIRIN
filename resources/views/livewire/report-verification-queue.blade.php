<div class="space-y-6">
    <!-- Top Header: Title, Description, Refresh Button -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl lg:text-3xl font-bold tracking-tight text-slate-900">
                Verify Reports
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Review resident reports and determine the appropriate next steps.
            </p>
        </div>
        <div>
            <button wire:click="refreshQueue" 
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
        <!-- Pending Verification Card -->
        <div class="relative overflow-hidden rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500">Pending verification</span>
                    <div class="mt-2 text-3xl font-bold text-slate-900 tracking-tight">
                        {{ $pendingCount }}
                    </div>
                    <div class="mt-2 text-xs text-slate-500">
                        Reports awaiting verification in your region
                    </div>
                </div>
                <div class="rounded-xl p-2.5 text-amber-500 bg-amber-50 border border-amber-100">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Received Today Card -->
        <div class="relative overflow-hidden rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500">Received today</span>
                    <div class="mt-2 text-3xl font-bold text-slate-900 tracking-tight">
                        {{ $receivedTodayCount }}
                    </div>
                    <div class="mt-2 text-xs text-slate-500">
                        {{ $referenceDate->format('d F Y') }}
                    </div>
                </div>
                <div class="rounded-xl p-2.5 text-blue-600 bg-blue-50 border border-blue-100">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Assigned Region Card -->
        <div class="relative overflow-hidden rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500">Assigned region</span>
                    <div class="mt-2 text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight" title="{{ $activeRegion->name ?? 'No region assigned' }}">
                        {{ $activeRegion->name ?? 'No region assigned' }}
                    </div>
                    <div class="mt-2 text-xs text-slate-500">
                        {{ $activeRegion->city ?? $activeRegion->province ?? '—' }} · {{ $categories->count() }} report categories
                    </div>
                </div>
                <div class="rounded-xl p-2.5 text-blue-600 bg-blue-50 border border-blue-100">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar Card -->
    <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs">
        <form wire:submit.prevent="applyFilters" class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 flex-1">
                <!-- Region Selector -->
                <div>
                    <label for="regionFilter" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Region
                    </label>
                    <div class="relative rounded-xl shadow-xs">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <select id="regionFilter" 
                                wire:model="regionFilter"
                                class="block w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-10 text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-hidden transition">
                            @forelse ($regions as $r)
                                <option value="{{ $r->id }}">{{ $r->name }} (assigned)</option>
                            @empty
                                <option value="" disabled>No region assigned</option>
                            @endforelse
                        </select>
                    </div>
                </div>

                <!-- Category Selector -->
                <div>
                    <label for="categoryFilter" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Category
                    </label>
                    <div class="relative rounded-xl shadow-xs">
                        <select id="categoryFilter" 
                                wire:model="categoryFilter"
                                class="block w-full rounded-xl border border-slate-200 bg-white py-2.5 px-3.5 text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-hidden transition">
                            <option value="all">All categories</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center gap-3 pt-2 lg:pt-0">
                <button type="submit" 
                        id="btn-apply-filters"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-500/30 hover:bg-blue-700 focus:ring-2 focus:ring-blue-500/40 focus:outline-hidden transition cursor-pointer">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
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

    <!-- Reports Table Card -->
    <div class="rounded-2xl border border-slate-200/90 bg-white shadow-xs overflow-hidden">
        <!-- Table Header & Sort indicator -->
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
            <div class="flex items-center gap-2.5">
                <h2 class="text-base font-bold text-slate-900">
                    New Reports
                </h2>
                <span class="inline-flex items-center justify-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-bold text-blue-600 ring-1 ring-inset ring-blue-600/20">
                    {{ $reports->total() }}
                </span>
            </div>
            <div class="flex items-center gap-1.5 text-xs font-medium text-slate-400">
                <span>Sort: newest first</span>
            </div>
        </div>

        <!-- Table View -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left">
                <thead class="bg-slate-50/70 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="py-3.5 pl-6 pr-4">Report</th>
                        <th scope="col" class="py-3.5 px-4">Category</th>
                        <th scope="col" class="py-3.5 px-4">Region</th>
                        <th scope="col" class="py-3.5 px-4">Date received</th>
                        <th scope="col" class="py-3.5 px-4">Status</th>
                        <th scope="col" class="py-3.5 pl-4 pr-6 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white text-sm">
                    @forelse ($reports as $report)
                        <tr class="hover:bg-slate-50/60 transition group" id="report-row-{{ $report->id }}">
                            <!-- Report Title & Ticket Info -->
                            <td class="py-4 pl-6 pr-4 align-middle">
                                <div class="font-bold text-slate-900 group-hover:text-blue-600 transition leading-snug">
                                    {{ $report->title ?: \Illuminate\Support\Str::limit($report->description, 60) }}
                                </div>
                                <div class="mt-1 flex items-center gap-1.5 text-xs text-slate-400">
                                    <span class="font-mono text-slate-500 font-medium">{{ $report->ticket_number }}</span>
                                    <span>·</span>
                                    <span>{{ $report->reporter_name ?: ($report->resident?->name ?? 'Resident') }}</span>
                                </div>
                            </td>

                            <!-- Category -->
                            <td class="py-4 px-4 align-middle whitespace-nowrap text-slate-600 font-medium">
                                {{ $report->category->name ?? 'Uncategorized' }}
                            </td>

                            <!-- Region -->
                            <td class="py-4 px-4 align-middle whitespace-nowrap text-slate-700 font-semibold">
                                {{ $report->region->name ?? 'Unknown' }}
                            </td>

                            <!-- Date Received -->
                            <td class="py-4 px-4 align-middle whitespace-nowrap">
                                <div class="text-slate-700 font-medium">
                                    {{ $report->created_at->format('d M Y') }}
                                </div>
                                <div class="text-xs text-slate-400">
                                    {{ $report->created_at->format('H:i') }} WIB
                                </div>
                            </td>

                            <!-- Status Badge -->
                            <td class="py-4 px-4 align-middle whitespace-nowrap">
                                @php
                                    $statusValue = $report->status instanceof \App\Enums\ReportStatus ? $report->status->value : $report->status;
                                    $statusLabel = $report->status instanceof \App\Enums\ReportStatus ? $report->status->label() : ucfirst((string) $report->status);
                                @endphp
                                @if ($statusValue === \App\Enums\ReportStatus::Reopened->value)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20" data-test="status-reopened">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                        {{ $statusLabel }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        {{ $statusLabel }}
                                    </span>
                                @endif
                            </td>

                            <!-- Action -->
                            <td class="py-4 pl-4 pr-6 align-middle text-right whitespace-nowrap">
                                <a href="{{ route('reports.verification.details', $report->id) }}" 
                                   id="view-details-{{ $report->id }}"
                                   class="inline-flex items-center gap-1 text-sm font-semibold text-blue-600 hover:text-blue-800 transition">
                                    <span>View details</span>
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center">
                                    <svg class="h-10 w-10 text-slate-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <p class="font-semibold text-slate-700">No new reports found</p>
                                    <p class="text-xs text-slate-400 mt-1">Try adjusting your region or category filters.</p>
                                    <button wire:click="resetFilters" type="button" class="mt-3 text-xs font-semibold text-blue-600 hover:underline">
                                        Reset filters
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination & Showing count footer -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-t border-slate-100 px-6 py-4 gap-3 bg-white">
            <div class="text-xs text-slate-500">
                @if ($reports->total() > 0)
                    Showing {{ $reports->firstItem() }}–{{ $reports->lastItem() }} of {{ $reports->total() }} reports
                @else
                    Showing 0 reports
                @endif
            </div>

            <!-- Custom Clean Pagination matching design `< 1 >` -->
            @if ($reports->hasPages())
                <div class="flex items-center gap-2">
                    <!-- Previous Page Link -->
                    @if ($reports->onFirstPage())
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-300 cursor-not-allowed">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </span>
                    @else
                        <button wire:click="previousPage" type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 shadow-xs cursor-pointer">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </button>
                    @endif

                    <!-- Page Numbers -->
                    @foreach ($reports->getUrlRange(1, $reports->lastPage()) as $page => $url)
                        @if ($page == $reports->currentPage())
                            <span class="inline-flex h-8 min-w-[32px] px-2 items-center justify-center rounded-lg bg-blue-50 text-xs font-bold text-blue-600 border border-blue-200">
                                {{ $page }}
                            </span>
                        @else
                            <button wire:click="gotoPage({{ $page }})" type="button" class="inline-flex h-8 min-w-[32px] px-2 items-center justify-center rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-600 hover:bg-slate-50 shadow-xs cursor-pointer">
                                {{ $page }}
                            </button>
                        @endif
                    @endforeach

                    <!-- Next Page Link -->
                    @if ($reports->hasMorePages())
                        <button wire:click="nextPage" type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 shadow-xs cursor-pointer">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    @else
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-300 cursor-not-allowed">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- Bottom Metadata Notice matching screenshot -->
    <div class="flex flex-col sm:flex-row items-center justify-between text-xs text-slate-400 pt-2 pb-6 px-1">
        <span>Illustrative preview data · not operational data</span>
        <span class="mt-1 sm:mt-0">Updated {{ now()->format('d M Y, H:i') }} WIB</span>
    </div>
</div>
