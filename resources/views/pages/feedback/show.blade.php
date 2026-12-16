<?php

use App\Enums\ReportStatus;
use App\Models\Feedback;
use App\Models\Report;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Feedback')] #[Layout('layouts.resident')] class extends Component {
    public Report $report;

    public ?int $rating = null;

    public string $comment = '';

    public bool $showReopenForm = false;

    public string $reopenReason = '';

    public function mount(Report $report): void
    {
        $this->authorize('view', $report);

        $this->report = $report->load(['resident', 'category', 'region']);
    }

    /**
     * Get the feedback from the latest confirmation cycle.
     */
    #[Computed]
    public function latestFeedback(): ?Feedback
    {
        return $this->report->feedback()->latest('id')->first();
    }

    /**
     * Save the confirmation, rating, and comment, then close the report.
     */
    public function submitFeedback(): void
    {
        $this->authorize('view', $this->report);

        $validated = $this->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Please select a rating before submitting.',
            'rating.between' => 'Please select a rating before submitting.',
            'comment.max' => 'Comment must not exceed 1000 characters.',
        ]);

        $blockedStatus = DB::transaction(function () use ($validated) {
            $report = Report::lockForUpdate()->findOrFail($this->report->id);

            if ($report->status !== ReportStatus::Completed) {
                return $report->status instanceof ReportStatus ? $report->status->value : (string) $report->status;
            }

            Feedback::create([
                'report_id' => $report->id,
                'is_resolved' => true,
                'rating' => (int) $validated['rating'],
                'comment' => filled($validated['comment'] ?? null) ? trim($validated['comment']) : null,
            ]);

            $report->update(['status' => ReportStatus::Closed]);

            $report->statusHistories()->create([
                'changed_by' => Auth::id(),
                'from_status' => ReportStatus::Completed,
                'to_status' => ReportStatus::Closed,
                'note' => 'Resident confirmed the issue is resolved.',
            ]);

            return null;
        });

        if ($blockedStatus !== null) {
            $this->report->refresh();
            $this->addError('feedback', in_array($blockedStatus, [ReportStatus::Closed->value, ReportStatus::Reopened->value], true)
                ? __('Feedback has already been given for this report.')
                : __('Feedback can only be given after the repair is completed.'));

            return;
        }

        $this->report->refresh();
        $this->reset('rating', 'comment');
    }

    /**
     * Ask the officer to review the report again.
     */
    public function requestReopen(): void
    {
        $this->authorize('view', $this->report);

        $validated = $this->validate([
            'reopenReason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'reopenReason.required' => 'Reopen reason is required (at least 10 characters).',
            'reopenReason.min' => 'Reopen reason is required (at least 10 characters).',
            'reopenReason.max' => 'Reopen reason must not exceed 1000 characters.',
        ]);

        $reason = trim($validated['reopenReason']);

        $blockedStatus = DB::transaction(function () use ($reason) {
            $report = Report::lockForUpdate()->findOrFail($this->report->id);

            if ($report->status !== ReportStatus::Completed) {
                return $report->status instanceof ReportStatus ? $report->status->value : (string) $report->status;
            }

            Feedback::create([
                'report_id' => $report->id,
                'is_resolved' => false,
                'rating' => null,
                'comment' => $reason,
            ]);

            $report->update(['status' => ReportStatus::Reopened]);

            $report->statusHistories()->create([
                'changed_by' => Auth::id(),
                'from_status' => ReportStatus::Completed,
                'to_status' => ReportStatus::Reopened,
                'note' => $reason,
            ]);

            return null;
        });

        if ($blockedStatus !== null) {
            $this->report->refresh();
            $this->addError('feedback', $blockedStatus === ReportStatus::Closed->value
                ? __('This report is already closed and cannot be reopened.')
                : __('Only a completed report can be reopened.'));

            return;
        }

        $this->report->refresh();
        $this->showReopenForm = false;
        $this->reset('reopenReason');
    }

    public function openReopenForm(): void
    {
        $this->resetValidation('reopenReason');
        $this->showReopenForm = true;
    }

    public function closeReopenForm(): void
    {
        $this->resetValidation('reopenReason');
        $this->reset('reopenReason');
        $this->showReopenForm = false;
    }
}; ?>

@php
    $statusValue = $report->status instanceof ReportStatus ? $report->status->value : (string) $report->status;
    $statusLabel = match ($statusValue) {
        'completed' => __('Completed'),
        'closed' => __('Closed'),
        'reopened' => __('Reopened'),
        default => ReportStatus::tryFrom($statusValue)?->label() ?? ucfirst($statusValue),
    };
    $statusClasses = match ($statusValue) {
        'completed', 'closed' => 'bg-[#e9f9f0] text-[#1c8a4d]',
        'reopened', 'pending' => 'bg-[#fff4dc] text-[#c48724]',
        'rejected' => 'bg-[#fff0f1] text-[#c73f48]',
        default => 'bg-[#eef2ff] text-[#4166de]',
    };
    $dotClasses = match ($statusValue) {
        'completed', 'closed' => 'bg-[#1c8a4d]',
        'reopened', 'pending' => 'bg-[#c48724]',
        'rejected' => 'bg-[#c73f48]',
        default => 'bg-[#4166de]',
    };
    $latestFeedback = $this->latestFeedback;
@endphp

<div class="mx-auto w-full max-w-[900px]">
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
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

        <a href="{{ route('reports.show', $report) }}" class="rounded-[7px] border border-[#dfe5ef] bg-white px-4 py-2.5 text-[11px] font-semibold text-[#536077] transition hover:bg-[#f7f9fc]" data-test="back-to-report-details">
            {{ __('Report Details') }}
        </a>
    </div>

    @if ($statusValue === 'closed')
        <div class="mb-4 rounded-[8px] border border-[#bfe6cc] bg-[#eefaf2] px-4 py-3 text-[11px] font-medium text-[#1c8a4d]" role="status" data-test="feedback-submitted-banner">
            {{ __('Thank you! Your feedback has been submitted.') }}
        </div>
    @elseif ($statusValue === 'reopened')
        <div class="mb-4 rounded-[8px] border border-[#f3dfae] bg-[#fff8e6] px-4 py-3 text-[11px] font-medium text-[#8a6414]" role="status" data-test="reopen-sent-banner">
            {{ __('Reopen request sent. Report status changed to Reopened and is awaiting officer review.') }}
        </div>
    @endif

    @error('feedback')
        <div class="mb-4 rounded-[8px] border border-[#f3c7c7] bg-[#fff0f0] px-4 py-3 text-[11px] text-[#c73f48]" role="alert">
            {{ $message }}
        </div>
    @enderror

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-[10px] border border-[#e8edf5] bg-white px-5 py-4 shadow-[0_1px_3px_rgba(17,24,43,0.04)]" data-test="feedback-report-card">
        <div class="min-w-0">
            <p class="text-[12px] font-semibold text-[#192438]">
                {{ $report->category?->name ?? __('Report') }} · {{ $report->ticket_number }}
            </p>
            <p class="mt-1 text-[10px] text-[#8791a4]">
                {{ __('Received by :name', ['name' => $report->resident?->name ?? auth()->user()->name]) }} · {{ $report->created_at->timezone('Asia/Jakarta')->format('j M Y') }}
            </p>
        </div>

        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[9px] font-semibold {{ $statusClasses }}" data-test="report-status">
            <span class="size-1.5 rounded-full {{ $dotClasses }}"></span>
            {{ $statusLabel }}
        </span>
    </div>

    @if ($statusValue === 'completed')
        <form wire:submit="submitFeedback" novalidate class="mt-4 rounded-[10px] border border-[#e8edf5] bg-white p-5 shadow-[0_1px_3px_rgba(17,24,43,0.04)]" data-test="feedback-form">
            <p class="text-[10px] font-semibold text-[#344057]">{{ __('Service Rating') }}</p>

            <div class="mt-2 flex items-center gap-1.5">
                @for ($star = 1; $star <= 5; $star++)
                    <button
                        type="button"
                        wire:click="$set('rating', {{ $star }})"
                        class="text-[24px] leading-none transition {{ (int) $rating >= $star ? 'text-[#f0b429]' : 'text-[#dfe5ef] hover:text-[#f3d18b]' }}"
                        aria-label="{{ __('Rate :star of 5', ['star' => $star]) }}"
                        data-test="rating-star-{{ $star }}"
                    >★</button>
                @endfor

                @if ((int) $rating > 0)
                    <span class="ms-1.5 text-[11px] font-semibold text-[#536077]">{{ (int) $rating }}/5</span>
                @endif
            </div>

            @error('rating')
                <p class="mt-1.5 text-[10px] text-[#d24747]">{{ $message }}</p>
            @enderror

            <div class="mt-4">
                <label for="comment" class="mb-1.5 block text-[10px] font-semibold text-[#344057]">{{ __('Comment') }}</label>
                <textarea
                    id="comment"
                    name="comment"
                    wire:model="comment"
                    rows="3"
                    maxlength="1000"
                    placeholder="{{ __('Tell us about your experience (optional)') }}"
                    class="w-full resize-y rounded-[7px] border border-[#dfe5ef] bg-white px-2.5 py-2.5 text-[11px] text-[#28354a] outline-none transition placeholder:text-[#a7b0bf] focus:border-[#3563f5] focus:ring-2 focus:ring-[#dfe9ff]"
                ></textarea>

                @error('comment')
                    <p class="mt-1.5 text-[10px] text-[#d24747]">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="mt-4 rounded-[7px] bg-[#3563f5] px-4 py-2.5 text-[11px] font-semibold text-white transition hover:bg-[#2d55d8]" data-test="submit-feedback">
                {{ __('Submit Feedback') }}
            </button>
        </form>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-[10px] border border-[#f4c7cc] bg-white px-5 py-4" data-test="reopen-card">
            <div>
                <p class="text-[11px] font-semibold text-[#28354a]">{{ __('Problem not resolved?') }}</p>
                <p class="mt-0.5 text-[10px] text-[#8791a4]">{{ __('Request to reopen this report with a reason.') }}</p>
            </div>

            <button type="button" wire:click="openReopenForm" class="rounded-[7px] border border-[#e58a93] bg-white px-4 py-2.5 text-[11px] font-semibold text-[#d24747] transition hover:bg-[#fff5f5]" data-test="open-reopen-form">
                {{ __('Request Reopen') }}
            </button>
        </div>
    @elseif (in_array($statusValue, ['closed', 'reopened'], true))
        <div class="mt-4 rounded-[10px] border border-[#e8edf5] bg-white p-5 shadow-[0_1px_3px_rgba(17,24,43,0.04)]" data-test="submitted-feedback">
            <p class="text-[10px] font-semibold text-[#344057]">
                {{ $statusValue === 'closed' ? __('Your rating') : __('Reopen reason') }}
            </p>

            @if ($statusValue === 'closed' && $latestFeedback?->rating)
                <div class="mt-2 flex items-center gap-0.5 text-[18px] leading-none">
                    @for ($star = 1; $star <= 5; $star++)
                        <span class="{{ $star <= $latestFeedback->rating ? 'text-[#f0b429]' : 'text-[#dfe5ef]' }}">★</span>
                    @endfor
                    <span class="ms-2 text-[11px] font-semibold text-[#536077]">{{ $latestFeedback->rating }}/5</span>
                </div>
            @endif

            @if ($latestFeedback?->comment)
                <p class="mt-3 whitespace-pre-line text-[11px] text-[#28354a]">{{ $latestFeedback->comment }}</p>
            @endif

            @if ($latestFeedback)
                <p class="mt-3 text-[10px] text-[#8791a4]">{{ $latestFeedback->created_at->timezone('Asia/Jakarta')->format('j M Y, H:i') }} WIB</p>
            @endif
        </div>
    @else
        <div class="mt-4 rounded-[10px] border border-[#e8edf5] bg-white p-5 text-[11px] text-[#536077]" data-test="feedback-unavailable">
            {{ __('Feedback can be given after the technician completes the repair.') }}
        </div>
    @endif

    @if ($showReopenForm && $statusValue === 'completed')
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-[#11182b]/60 p-4" role="dialog" aria-modal="true" aria-labelledby="reopen-title" data-test="reopen-modal">
            <div class="w-full max-w-[420px] rounded-[10px] bg-white p-5 shadow-xl">
                <h2 id="reopen-title" class="text-[15px] font-bold text-[#192438]">{{ __('Reopen this report?') }}</h2>
                <p class="mt-1 text-[11px] text-[#8791a4]">
                    {{ __('An officer will review report :ticket again.', ['ticket' => $report->ticket_number]) }}
                </p>

                <form wire:submit="requestReopen" novalidate class="mt-4">
                    <label for="reopenReason" class="mb-1.5 block text-[10px] font-semibold text-[#344057]">{{ __('Reopen Reason') }}</label>

                    <textarea
                        id="reopenReason"
                        name="reopenReason"
                        wire:model="reopenReason"
                        rows="3"
                        maxlength="1000"
                        placeholder="{{ __('Describe the problem that still occurs') }}"
                        @class([
                            'w-full resize-y rounded-[7px] border bg-white px-2.5 py-2.5 text-[11px] text-[#28354a] outline-none transition placeholder:text-[#a7b0bf] focus:ring-2',
                            'border-[#e28b8b] focus:border-[#d9535c] focus:ring-[#ffe1e1]' => $errors->has('reopenReason'),
                            'border-[#dfe5ef] focus:border-[#3563f5] focus:ring-[#dfe9ff]' => ! $errors->has('reopenReason'),
                        ])
                    ></textarea>

                    @error('reopenReason')
                        <p class="mt-1.5 text-[10px] text-[#d24747]">{{ $message }}</p>
                    @enderror

                    <div class="mt-4 flex justify-end gap-2.5">
                        <button type="button" wire:click="closeReopenForm" class="rounded-[7px] border border-[#dfe5ef] bg-white px-4 py-2.5 text-[11px] font-semibold text-[#536077] transition hover:bg-[#f7f9fc]">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit" class="rounded-[7px] bg-[#d94e58] px-4 py-2.5 text-[11px] font-semibold text-white transition hover:bg-[#c5434d]" data-test="submit-reopen">
                            {{ __('Request Reopen') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
