<?php

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Status Timeline')] #[Layout('layouts.resident')] class extends Component
{
    public Report $report;

    public function mount(Report $report): void
    {
        abort_unless($report->resident_id === Auth::id(), 403);

        $this->report = $report->load(['resident', 'region', 'category']);
    }

    /**
     * @return Collection<int, ReportStatusHistory>
     */
    #[Computed]
    public function history(): Collection
    {
        return $this->report->statusHistories()
            ->with('changedBy')
            ->oldest()
            ->oldest('id')
            ->get();
    }

    #[Computed]
    public function technicianName(): string
    {
        $technician = $this->history
            ->first(fn (ReportStatusHistory $item) => $item->changedBy?->role === 'technician');

        return $technician?->changedBy?->name ?? __('Assigned technician');
    }
};

?>

@php
    $wib = fn ($time) => $time->timezone('Asia/Jakarta')->format('j M Y, H:i').' WIB';
@endphp

<section class="w-full" data-test="status-timeline-page">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Status timeline') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Report history') }} &bull; {{ $report->ticket_number }}</flux:text>
        </div>

        <flux:button :href="route('reports.show', $report)" variant="ghost" icon="arrow-left" size="sm" wire:navigate>
            {{ __('Back to Report Details') }}
        </flux:button>
    </div>

    <div class="mt-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <div class="text-[9px] font-bold uppercase tracking-[0.14em] text-[#4166de]">FEATURE 10 / RESIDENT</div>
            <h2 class="mt-2 text-[20px] font-bold text-[#192438]">
                Status timeline &bull; {{ $report->status->label() }}
            </h2>
            <p class="mt-1 text-xs text-[#8a94a7]">{{ __('Follow every recorded status change for your report.') }}</p>
        </div>
        <flux:badge size="sm" :color="$report->status->color()" data-test="current-status">
            {{ $report->status->label() }}
        </flux:badge>
    </div>

    @if ($report->status === ReportStatus::Completed)
        <div class="mt-5 flex items-start gap-3 rounded-lg border border-[#d9e6ff] bg-[#eef5ff] px-4 py-3 text-[12px] text-[#315ea8]" data-test="completion-banner">
            <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 11v5M12 8h.01"/>
            </svg>
            <div>
                <div class="font-semibold">{{ __('Repair completed') }} &bull; {{ __('Awaiting your confirmation') }}</div>
                <div class="mt-1 text-[11px] text-[#6a7d9a]">{{ __('Please check the repair before confirming. The report will be closed only after you confirm the issue is resolved.') }}</div>
            </div>
        </div>
    @endif

    <div class="mt-6 grid items-start gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(260px,1fr)]">
        <div class="rounded-xl border border-[#e5e9f0] bg-white p-5">
            <div class="flex items-start justify-between gap-3">
                <h3 class="text-[15px] font-bold">Status Timeline</h3>
                <span class="text-[11px] text-[#8a94a7]" data-test="history-count">
                    {{ trans_choice(':count recorded update|:count recorded updates', $this->history->count()) }}
                </span>
            </div>
            <p class="mt-1 text-[11px] text-[#8a94a7]">{{ __('Oldest to newest') }} &bull; {{ __('All times in WIB') }}</p>

            <ol class="mt-5 space-y-5" data-test="timeline-history">
                @foreach ($this->history as $item)
                    <li class="grid grid-cols-[18px_minmax(0,1fr)_auto] gap-3" wire:key="history-{{ $item->id }}">
                        <span class="mt-0.5 grid size-[16px] place-items-center rounded-full bg-[#22a35a] text-white">
                            <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true">
                                <path d="m5 12 4 4L19 7"/>
                            </svg>
                        </span>
                        <div>
                            <div class="text-[12px] font-bold">{{ $item->to_status->label() }}</div>
                            <div class="mt-1 text-[10px] text-[#8391a6]">
                                {{ $item->changedBy?->name ?? __('System') }}
                                &bull;
                                {{ ucfirst($item->changedBy?->role ?? 'system') }}
                            </div>
                            @if ($item->note)
                                <div class="mt-1 text-[11px] text-[#8391a6]">{{ $item->note }}</div>
                            @endif
                        </div>
                        <time class="whitespace-nowrap text-[10px] text-[#8391a6]">{{ $wib($item->created_at) }}</time>
                    </li>
                @endforeach
            </ol>

            @if ($report->status !== ReportStatus::Closed)
                <div class="mt-6 flex items-center gap-2 border-t border-[#edf0f4] pt-4 text-[10px] text-[#8391a6]" data-test="timeline-footer">
                    <svg class="size-4 text-[#9aa6b7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                    {{ __('Next: resident confirmation. Closed has not been recorded yet.') }}
                </div>
            @endif
        </div>

        <div class="space-y-5">
            <div class="rounded-xl border border-[#e5e9f0] bg-white p-5">
                <h3 class="text-[15px] font-bold">Report Details</h3>
                <div class="mt-4 text-[12px] font-bold text-[#4166de]" data-test="ticket-number">{{ $report->ticket_number }}</div>
                <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-4 text-[11px]">
                    <div>
                        <dt class="text-[#8a94a7]">{{ __('Category') }}</dt>
                        <dd class="mt-1 font-semibold">{{ $report->category->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#8a94a7]">{{ __('Region') }}</dt>
                        <dd class="mt-1 font-semibold">{{ $report->region->name }}</dd>
                    </div>
                    <div class="col-span-2">
                        <dt class="text-[#8a94a7]">{{ __('Submitted') }}</dt>
                        <dd class="mt-1 font-semibold">{{ $wib($report->created_at) }}</dd>
                    </div>
                    <div class="col-span-2">
                        <dt class="text-[#8a94a7]">{{ __('Reported by') }}</dt>
                        <dd class="mt-1 font-semibold">{{ $report->resident?->name ?? __('Resident') }}</dd>
                    </div>
                    <div class="col-span-2">
                        <dt class="text-[#8a94a7]">{{ __('Address') }}</dt>
                        <dd class="mt-1 text-[#566278]">{{ $report->detailed_address ?: $report->address }}</dd>
                    </div>
                </dl>
            </div>

            @if ($report->status === ReportStatus::Completed)
                <div class="rounded-xl border border-[#e5e9f0] bg-white p-5" data-test="review-repair-card">
                    <h3 class="text-[15px] font-bold">Review the repair</h3>
                    <div class="mt-4 text-[10px] text-[#8a94a7]">{{ __('Assigned technician') }}</div>
                    <div class="mt-1 text-[12px] font-bold">{{ $this->technicianName }}</div>
                    <p class="mt-4 text-[11px] text-[#8391a6]">{{ __('Check that the leak has stopped and your water pressure is restored.') }}</p>
                    <flux:button variant="primary" icon="check" size="sm" class="mt-4" disabled data-test="confirm-resolution">
                        {{ __('Confirm Resolution') }}
                    </flux:button>
                </div>
            @endif
        </div>
    </div>
</section>
