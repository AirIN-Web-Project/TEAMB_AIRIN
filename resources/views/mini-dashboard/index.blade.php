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
        <p class="text-sm text-slate-500 mt-1">Monitor how many reports are at each stage of handling.</p>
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
@endsection
