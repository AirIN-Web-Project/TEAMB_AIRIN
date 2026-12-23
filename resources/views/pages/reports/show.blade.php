<?php

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Report Details')] class extends Component
{
    public Report $report;

    public function mount(Report $report): void
    {
        $this->authorize('view', $report);

        $this->report = $report->load(['region', 'category']);
    }

    /**
     * Cancel the report, as long as no officer has verified it yet.
     */
    public function cancelReport(): void
    {
        $this->authorize('view', $this->report);

        $cancelled = DB::transaction(function () {
            $report = Report::lockForUpdate()->findOrFail($this->report->id);

            if (! $report->isAwaitingVerification()) {
                return false;
            }

            $report->update(['status' => ReportStatus::Cancelled]);

            $report->statusHistories()->create([
                'changed_by' => Auth::id(),
                'from_status' => ReportStatus::Pending,
                'to_status' => ReportStatus::Cancelled,
            ]);

            return true;
        });

        session()->flash('report-notice', $cancelled
            ? ['type' => 'success', 'text' => __('Your report has been cancelled.')]
            : ['type' => 'warning', 'text' => __('This report has already been verified, so it can no longer be cancelled.')]);

        $this->redirectRoute('reports.show', $this->report, navigate: true);
    }

    /**
     * Get the status changes after submission, oldest first.
     *
     * @return Collection<int, ReportStatusHistory>
     */
    #[Computed]
    public function progress(): Collection
    {
        return $this->report->statusHistories()
            ->whereNotNull('from_status')
            ->oldest()
            ->oldest('id')
            ->get();
    }

    /**
     * Get the type and size of the attached photo, if the file still exists.
     *
     * @return array{type: string, size: string}|null
     */
    #[Computed]
    public function photo(): ?array
    {
        $path = $this->report->photo_path;

        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return [
            'type' => strtoupper(pathinfo($path, PATHINFO_EXTENSION)),
            'size' => Number::fileSize(Storage::disk('local')->size($path), precision: 1),
        ];
    }
}; ?>

<section class="w-full">
    @php($wib = fn ($time) => $time->timezone('Asia/Jakarta')->format('j M Y, H:i').' WIB')

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Report details') }} &bull; {{ $report->status->label() }}</flux:heading>
            <flux:text class="mt-2">{{ __('Review the disruption details and current status of your report.') }}</flux:text>
        </div>

        <flux:button :href="route('reports.index')" icon="arrow-left" size="sm" wire:navigate>
            {{ __('Back to Report History') }}
        </flux:button>
    </div>

    @if ($notice = session('report-notice'))
        <flux:callout class="mt-6" :variant="$notice['type']" :icon="$notice['type'] === 'success' ? 'check-circle' : 'exclamation-triangle'" :heading="$notice['text']" data-test="report-notice" />
    @endif

    @if ($report->isAwaitingVerification())
        <flux:callout class="mt-6" color="blue" icon="information-circle" :heading="__('You can still edit or cancel this report')" :text="__('You can edit or cancel this report only before an officer verifies it.')" />
    @elseif ($report->status === ReportStatus::Cancelled)
        <flux:callout class="mt-6" color="zinc" icon="x-circle" :heading="__('This report has been cancelled')" :text="__('A cancelled report is not verified or handled by the officer.')" />
    @elseif ($report->status === ReportStatus::Completed)
        <flux:callout class="mt-6" color="green" icon="check-circle" :heading="__('Repair completed')" :text="__('Confirm whether the issue is resolved and give your feedback.')" />
    @else
        <flux:callout class="mt-6" color="blue" icon="lock-closed" :heading="__('Report verified')" :text="__('Edit Report and Cancel Report are no longer available after verification. You can continue to monitor progress.')" />
    @endif

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-neutral-200 p-6 lg:col-span-2 dark:border-neutral-700">
            <div class="flex items-center justify-between gap-4">
                <flux:heading level="2">{{ __('Report Details') }}</flux:heading>
                <span class="text-sm font-medium text-blue-600 dark:text-blue-400" data-test="ticket-number">{{ $report->ticket_number }}</span>
            </div>

            <dl class="mt-6 grid gap-6 text-sm sm:grid-cols-3">
                <div>
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Category') }}</dt>
                    <dd class="mt-1 font-medium">{{ $report->category->name }}</dd>
                </div>
                <div>
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Region') }}</dt>
                    <dd class="mt-1 font-medium">{{ $report->region->name }}</dd>
                </div>
                <div>
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Submitted') }}</dt>
                    <dd class="mt-1 font-medium">{{ $wib($report->created_at) }}</dd>
                </div>
                <div class="sm:col-span-3">
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Full address') }}</dt>
                    <dd class="mt-1">{{ $report->address }}</dd>
                </div>
                <div class="sm:col-span-3">
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Disruption description') }}</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $report->description }}</dd>
                </div>
                <div class="sm:col-span-3">
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Attachment') }}</dt>
                    <dd class="mt-2">
                        @if ($this->photo)
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-neutral-200 p-3 dark:border-neutral-700">
                                <div class="flex items-center gap-3">
                                    <flux:icon.photo class="size-8 text-blue-600 dark:text-blue-400" />
                                    <div>
                                        <div class="font-medium">{{ __('Photo attachment') }}</div>
                                        <flux:text size="sm">{{ $this->photo['type'] }} &bull; {{ $this->photo['size'] }}</flux:text>
                                    </div>
                                </div>
                                <flux:button :href="route('reports.photo', $report)" target="_blank" icon="arrow-top-right-on-square" size="sm" data-test="view-photo">
                                    {{ __('View attachment') }}
                                </flux:button>
                            </div>
                        @else
                            <flux:text>{{ __('No photo attached.') }}</flux:text>
                        @endif
                    </dd>
                </div>
            </dl>

            @can('update', $report)
                <div class="mt-6 flex flex-wrap gap-2">
                    <flux:button variant="primary" icon="pencil-square" :href="route('reports.edit', $report)" wire:navigate data-test="edit-report">
                        {{ __('Edit Report') }}
                    </flux:button>

                    <flux:modal.trigger name="cancel-report">
                        <flux:button icon="x-mark" data-test="cancel-report">{{ __('Cancel Report') }}</flux:button>
                    </flux:modal.trigger>
                </div>
            @endcan

            <div class="mt-6 border-t border-neutral-200 pt-4 dark:border-neutral-700">
                <flux:button :href="route('reports.timeline', $report)" icon="clock" wire:navigate data-test="view-status-timeline">
                    {{ __('View Status Timeline') }}
                </flux:button>
            </div>

            @if (in_array($report->status, [ReportStatus::Completed, ReportStatus::Closed, ReportStatus::Reopened], true))
                <div class="mt-6 flex flex-wrap gap-2">
                    <flux:button variant="primary" icon="star" :href="route('resident.feedback.show', $report)" wire:navigate data-test="feedback-link">
                        {{ $report->status === ReportStatus::Completed ? __('Give Feedback') : __('View Feedback') }}
                    </flux:button>
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-neutral-200 p-6 dark:border-neutral-700">
            <flux:heading level="2">{{ __('Report progress') }}</flux:heading>

            <flux:badge class="mt-4" size="sm" :color="$report->status->color()">{{ $report->status->label() }}</flux:badge>

            <ol class="mt-4 space-y-4" data-test="report-progress">
                <li class="flex gap-3">
                    <flux:icon.check-circle variant="mini" class="mt-0.5 shrink-0 text-green-600 dark:text-green-400" />
                    <div>
                        <div class="text-sm font-medium">{{ ReportStatus::Pending->progressLabel() }}</div>
                        <flux:text size="sm">{{ $wib($report->created_at) }}</flux:text>
                    </div>
                </li>

                @foreach ($this->progress as $step)
                    <li class="flex gap-3" wire:key="step-{{ $step->id }}">
                        <flux:icon.check-circle variant="mini" class="mt-0.5 shrink-0 text-green-600 dark:text-green-400" />
                        <div>
                            <div class="text-sm font-medium">{{ $step->to_status->progressLabel() }}</div>
                            <flux:text size="sm">{{ $wib($step->created_at) }}</flux:text>
                            @if ($step->note)
                                <flux:text size="sm" class="mt-1">{{ $step->note }}</flux:text>
                            @endif
                        </div>
                    </li>
                @endforeach

                @if ($report->isAwaitingVerification())
                    <li class="flex gap-3">
                        <flux:icon.clock variant="mini" class="mt-0.5 shrink-0 text-amber-500" />
                        <div>
                            <div class="text-sm font-medium">{{ __('Pending Verification') }}</div>
                            <flux:text size="sm">{{ __('An officer will review your report.') }}</flux:text>
                        </div>
                    </li>
                @endif
            </ol>
        </div>
    </div>

    @can('cancel', $report)
        <flux:modal name="cancel-report" focusable class="max-w-lg">
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Cancel this report?') }}</flux:heading>
                    <flux:subheading>
                        {{ __('A cancelled report will not be verified or handled by the officer. Cancellation cannot be undone.') }}
                    </flux:subheading>
                </div>

                <div class="rounded-lg border border-neutral-200 p-4 text-sm dark:border-neutral-700">
                    <div class="font-medium text-blue-600 dark:text-blue-400">{{ __('Report') }} #{{ $report->ticket_number }}</div>
                    <div class="mt-1 font-medium">{{ $report->category->name }} &bull; {{ $report->region->name }}</div>
                    <flux:text size="sm" class="mt-1">{{ __('Submitted') }} {{ $wib($report->created_at) }}</flux:text>
                </div>

                <flux:text size="sm">{{ __('If the issue still exists, keep the report so the officer can follow up.') }}</flux:text>

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button variant="filled">{{ __('Keep Report') }}</flux:button>
                    </flux:modal.close>

                    <flux:button variant="danger" wire:click="cancelReport" data-test="confirm-cancel-report">
                        {{ __('Yes, Cancel Report') }}
                    </flux:button>
                </div>
            </div>
        </flux:modal>
    @endcan
</section>
