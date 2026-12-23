@extends('layouts.admin', ['pageTitle' => 'Dashboard - AirIN'])

@section('header_title', 'Dashboard')
@section('header_subtitle', 'Summary of reports and service performance.')

@section('header_actions')
    <a href="{{ url()->current() }}" dusk="refresh-dashboard"
       class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
        </svg>
        Refresh Data
    </a>
@endsection

@section('content')
    @php
        $dotColors = [
            'amber' => 'bg-amber-600',
            'blue' => 'bg-blue-600',
            'red' => 'bg-red-600',
            'purple' => 'bg-violet-500',
            'sky' => 'bg-sky-500',
            'green' => 'bg-emerald-600',
            'emerald' => 'bg-green-700',
            'zinc' => 'bg-slate-400',
        ];
    @endphp

    <div class="mb-7">
        <p class="text-[11px] font-bold tracking-wider text-[#2563EB] uppercase">Feature 12 / {{ auth()->user()->role }}</p>
        <h2 class="text-2xl font-bold text-slate-900 mt-1">Summary &amp; service performance</h2>
        <p class="text-sm text-slate-500 mt-1">Monitor report distribution, overdue reports, and handling time.</p>
    </div>

    <section aria-labelledby="status-summary-heading">
        <div class="flex flex-wrap items-end justify-between gap-2 mb-3">
            <h3 id="status-summary-heading" class="text-base font-bold text-slate-900">Report summary by status</h3>
            <p class="text-xs text-slate-500">Latest status &bull; All reports received</p>
        </div>

        @if ($totalReports === 0)
            <div dusk="no-report-data" class="mb-4 rounded-xl border border-dashed border-slate-300 bg-white px-5 py-4 text-sm text-slate-600">
                <span class="font-semibold text-slate-800">No report data yet.</span>
                The counts will update as residents submit reports.
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($statusCounts as $value => $card)
                <div dusk="status-card-{{ $value }}" class="rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-xs">
                    <div class="flex items-center gap-2 text-sm font-medium text-slate-700">
                        <span class="inline-block w-2 h-2 rounded-full {{ $dotColors[$card['status']->color()] ?? 'bg-slate-400' }}" aria-hidden="true"></span>
                        {{ $card['status']->label() }}
                    </div>
                    <p dusk="status-count-{{ $value }}" class="mt-2 text-3xl font-bold text-slate-900 tabular-nums">{{ number_format($card['count']) }}</p>
                </div>
            @endforeach

            <div dusk="status-card-total" class="rounded-xl border border-blue-200 bg-blue-50 px-5 py-4 shadow-xs">
                <div class="text-sm font-medium text-[#2563EB]">Total Reports Received</div>
                <p dusk="total-reports" class="mt-2 text-3xl font-bold text-[#2563EB] tabular-nums">{{ number_format($totalReports) }}</p>
            </div>
        </div>

        <p class="mt-3 text-xs text-slate-500">
            Repair Completed: awaiting resident confirmation. Closed: confirmed by resident.
            Each report is counted once, by its current status.
        </p>
    </section>

    {{-- PBI-42: reports per region and per issue category --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-8">
        @foreach ([
            ['key' => 'region', 'title' => 'Reports by Region', 'rows' => $regionCounts, 'note' => 'Region distribution • All water disruption categories'],
            ['key' => 'category', 'title' => 'Reports by Category', 'rows' => $categoryCounts, 'note' => 'Category distribution • All regions'],
        ] as $chart)
            @php
                $max = max(1, (int) $chart['rows']->max('count'));
            @endphp
            <section dusk="{{ $chart['key'] }}-chart" aria-labelledby="{{ $chart['key'] }}-chart-heading"
                     class="rounded-xl border border-slate-200 bg-white px-6 py-5 shadow-xs">
                <h3 id="{{ $chart['key'] }}-chart-heading" class="text-base font-bold text-slate-900">{{ $chart['title'] }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">Report count &bull; Total {{ number_format($totalReports) }}</p>

                @if ($chart['rows']->isEmpty())
                    <p dusk="{{ $chart['key'] }}-no-data" class="mt-5 rounded-lg border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500">
                        No data yet.
                    </p>
                @else
                    <ul class="mt-5 space-y-3">
                        @foreach ($chart['rows'] as $row)
                            <li dusk="{{ $chart['key'] }}-row" class="grid grid-cols-[minmax(0,9rem)_1fr_2.5rem] items-center gap-3 text-sm">
                                <span class="truncate text-slate-700" title="{{ $row['name'] }}">{{ $row['name'] }}</span>
                                <span class="h-3 rounded-full bg-blue-50" aria-hidden="true">
                                    <span class="block h-3 rounded-full bg-[#2563EB]" style="width: {{ round($row['count'] / $max * 100, 1) }}%"></span>
                                </span>
                                <span class="text-right font-semibold text-slate-900 tabular-nums">{{ number_format($row['count']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <p class="mt-5 text-xs text-slate-500">{{ $chart['note'] }}</p>
            </section>
        @endforeach
    </div>

    {{-- PBI-43: overdue reports and average handling time --}}
    @php
        $formatHours = function (float $hours): string {
            if ($hours < 24) {
                return number_format($hours, 1).' hrs';
            }

            $days = intdiv((int) floor($hours), 24);
            $rest = (int) round($hours - $days * 24);

            return $days.' d'.($rest > 0 ? ' '.$rest.' hrs' : '');
        };
    @endphp

    <section aria-labelledby="handling-heading" class="mt-8">
        <h3 id="handling-heading" class="text-base font-bold text-slate-900 mb-3">Handling performance</h3>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div dusk="overdue-card" class="rounded-xl border px-6 py-5 shadow-xs {{ $overdueCount > 0 ? 'border-red-200 bg-red-50' : 'border-slate-200 bg-white' }}">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">Overdue Reports</p>
                        <p class="text-xs text-slate-500 mt-0.5">Still being handled after the handling deadline</p>
                    </div>
                    <p dusk="overdue-count" class="text-3xl font-bold tabular-nums {{ $overdueCount > 0 ? 'text-red-700' : 'text-slate-900' }}">{{ number_format($overdueCount) }}</p>
                </div>
                <p class="mt-3 text-xs text-slate-500">Deadline = accepted time + the issue category's target handling hours.</p>
            </div>

            <div dusk="average-handling-card" class="rounded-xl border border-slate-200 bg-white px-6 py-5 shadow-xs">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">Average Handling Time</p>
                        <p class="text-xs text-slate-500 mt-0.5">Accepted &rarr; repair completed</p>
                    </div>
                    <p dusk="average-handling-time" class="text-3xl font-bold text-slate-900 tabular-nums">
                        {{ $averageHandling['hours'] === null ? '–' : number_format($averageHandling['hours'], 1).' hrs' }}
                    </p>
                </div>
                <p class="mt-3 text-xs text-slate-500">
                    @if ($averageHandling['reports'] === 0)
                        No reports have reached Repair Completed yet.
                    @else
                        Based on {{ number_format($averageHandling['reports']) }} {{ Str::plural('report', $averageHandling['reports']) }} that reached Repair Completed.
                    @endif
                </p>
            </div>
        </div>

        <div class="mt-4 rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 px-6 py-4 border-b border-slate-100">
                <h4 class="text-sm font-bold text-slate-900">Reports past the handling deadline</h4>
                @if ($overdueCount > $overdueReports->count())
                    <span class="text-xs text-slate-500">Showing the {{ $overdueReports->count() }} most overdue of {{ number_format($overdueCount) }}</span>
                @endif
            </div>

            @if ($overdueReports->isEmpty())
                <p dusk="no-overdue-reports" class="px-6 py-6 text-sm text-slate-500">No reports are past their handling deadline.</p>
            @else
                <div class="overflow-x-auto">
                    <table dusk="overdue-table" class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-6 py-3">Ticket</th>
                                <th scope="col" class="px-6 py-3">Region</th>
                                <th scope="col" class="px-6 py-3">Category</th>
                                <th scope="col" class="px-6 py-3">Status</th>
                                <th scope="col" class="px-6 py-3">Deadline</th>
                                <th scope="col" class="px-6 py-3 text-right">Overdue by</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($overdueReports as $row)
                                <tr dusk="overdue-row">
                                    <td class="px-6 py-3 font-semibold text-slate-900 whitespace-nowrap">
                                        @if (auth()->user()->role === 'officer' && auth()->user()->region_id && (int) auth()->user()->region_id === (int) $row['report']->region_id)
                                            <a href="{{ route('officer.reports.show', $row['report']) }}" class="text-[#2563EB] hover:underline">{{ $row['report']->ticket_number }}</a>
                                        @else
                                            {{ $row['report']->ticket_number }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-3 text-slate-700">{{ $row['report']->region?->name ?? '–' }}</td>
                                    <td class="px-6 py-3 text-slate-700">{{ $row['report']->category?->name ?? '–' }}</td>
                                    <td class="px-6 py-3 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                            <span class="inline-block w-1.5 h-1.5 rounded-full {{ $dotColors[$row['report']->status->color()] ?? 'bg-slate-400' }}" aria-hidden="true"></span>
                                            {{ $row['report']->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-3 text-slate-700 whitespace-nowrap">{{ $row['deadline']->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</td>
                                    <td class="px-6 py-3 text-right font-semibold text-red-700 whitespace-nowrap tabular-nums">{{ $formatHours($row['hours_overdue']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
@endsection
