<?php

use App\Enums\ReportStatus;
use App\Models\Feedback;
use App\Models\Report;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Feedback')] #[Layout('layouts.resident')] class extends Component {
    /**
     * Reports the resident can confirm or ask to reopen.
     *
     * @return Collection<int, Report>
     */
    #[Computed]
    public function pendingReports(): Collection
    {
        return Auth::user()->reports()
            ->with(['category'])
            ->where('status', ReportStatus::Completed->value)
            ->latest()
            ->latest('id')
            ->get();
    }

    /**
     * Feedback the resident has already submitted.
     *
     * @return Collection<int, Feedback>
     */
    #[Computed]
    public function feedbackHistory(): Collection
    {
        return Feedback::query()
            ->with(['report.category'])
            ->whereHas('report', fn ($query) => $query->where('resident_id', Auth::id()))
            ->latest('created_at')
            ->latest('id')
            ->get();
    }
}; ?>

@php
    $wib = fn ($time) => $time->timezone('Asia/Jakarta')->format('j M Y, H:i').' WIB';
@endphp

<div class="mx-auto w-full max-w-[900px]">
    <div class="mb-5">
        <p class="text-[9px] font-semibold uppercase tracking-[0.12em] text-[#3563f5]">
            {{ __('Feature 11 / Resident') }} · FR-11
        </p>
        <h1 class="mt-2 text-[22px] font-bold tracking-[-0.02em] text-[#192438]">
            {{ __('Resolution Feedback') }}
        </h1>
        <p class="mt-1 text-[11px] text-[#8791a4]">
            {{ __('Help us rate how your report was handled.') }}
        </p>
    </div>

    <section>
        <h2 class="text-[13px] font-semibold text-[#192438]">{{ __('Awaiting your confirmation') }}</h2>

        <div class="mt-3 space-y-3">
            @forelse ($this->pendingReports as $report)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-[10px] border border-[#e8edf5] bg-white px-5 py-4 shadow-[0_1px_3px_rgba(17,24,43,0.04)]" wire:key="pending-{{ $report->id }}" data-test="pending-report">
                    <div class="min-w-0">
                        <p class="text-[12px] font-semibold text-[#192438]">
                            {{ $report->category?->name ?? __('Report') }} · {{ $report->ticket_number }}
                        </p>
                        <p class="mt-1 text-[10px] text-[#8791a4]">
                            {{ __('Received by :name', ['name' => auth()->user()->name]) }} · {{ $report->created_at->timezone('Asia/Jakarta')->format('j M Y') }}
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#e9f9f0] px-2.5 py-1 text-[9px] font-semibold text-[#1c8a4d]">
                            <span class="size-1.5 rounded-full bg-[#1c8a4d]"></span>
                            {{ __('Completed') }}
                        </span>
                        <a href="{{ route('resident.feedback.show', $report) }}" class="rounded-[7px] bg-[#3563f5] px-4 py-2.5 text-[11px] font-semibold text-white transition hover:bg-[#2d55d8]" data-test="give-feedback-link">
                            {{ __('Give Feedback') }}
                        </a>
                    </div>
                </div>
            @empty
                <div class="rounded-[10px] border border-dashed border-[#dfe5ef] bg-white px-5 py-8 text-center text-[11px] text-[#8791a4]" data-test="no-pending-feedback">
                    {{ __('No completed reports are waiting for your confirmation.') }}
                </div>
            @endforelse
        </div>
    </section>

    <section class="mt-7">
        <h2 class="text-[13px] font-semibold text-[#192438]">{{ __('Your feedback') }}</h2>

        <div class="mt-3 space-y-3">
            @forelse ($this->feedbackHistory as $feedback)
                <div class="rounded-[10px] border border-[#e8edf5] bg-white px-5 py-4 shadow-[0_1px_3px_rgba(17,24,43,0.04)]" wire:key="feedback-{{ $feedback->id }}" data-test="feedback-history-item">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-[12px] font-semibold text-[#192438]">
                            {{ $feedback->report?->category?->name ?? __('Report') }} · {{ $feedback->report?->ticket_number }}
                        </p>

                        @if ($feedback->is_resolved)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#e9f9f0] px-2.5 py-1 text-[9px] font-semibold text-[#1c8a4d]">
                                <span class="size-1.5 rounded-full bg-[#1c8a4d]"></span>
                                {{ __('Completed') }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#fff0f1] px-2.5 py-1 text-[9px] font-semibold text-[#c73f48]">
                                <span class="size-1.5 rounded-full bg-[#c73f48]"></span>
                                {{ __('Reopen Requested') }}
                            </span>
                        @endif
                    </div>

                    @if ($feedback->rating)
                        <p class="mt-2 text-[12px] leading-none" aria-label="{{ __('Rating') }}">
                            <span class="text-[#f0b429]">{{ str_repeat('★', $feedback->rating) }}</span><span class="text-[#dfe5ef]">{{ str_repeat('★', 5 - $feedback->rating) }}</span>
                            <span class="ms-1.5 text-[10px] font-semibold text-[#536077]">{{ $feedback->rating }}/5</span>
                        </p>
                    @endif

                    @if ($feedback->comment)
                        <p class="mt-2 whitespace-pre-line text-[11px] text-[#536077]">{{ $feedback->comment }}</p>
                    @endif

                    <p class="mt-2 text-[10px] text-[#8791a4]">{{ $wib($feedback->created_at) }}</p>
                </div>
            @empty
                <div class="rounded-[10px] border border-dashed border-[#dfe5ef] bg-white px-5 py-8 text-center text-[11px] text-[#8791a4]" data-test="no-feedback-history">
                    {{ __('You have not given any feedback yet.') }}
                </div>
            @endforelse
        </div>
    </section>
</div>
