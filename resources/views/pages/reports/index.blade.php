<?php

use App\Enums\ReportStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Report History')] #[Layout('layouts.resident')] class extends Component
{
    use WithPagination;

    public string $status = '';

    public string $startDate = '';

    public string $endDate = '';

    /**
     * The validated filters the list is currently using.
     *
     * @var array{status: string, startDate: string, endDate: string}
     */
    #[Locked]
    public array $applied = ['status' => '', 'startDate' => '', 'endDate' => ''];

    /**
     * Validate the filter form and apply it to the list.
     */
    public function applyFilters(): void
    {
        $this->applied = $this->validate([
            'status' => ['nullable', Rule::enum(ReportStatus::class)],
            'startDate' => ['nullable', 'date_format:Y-m-d'],
            'endDate' => ['nullable', 'date_format:Y-m-d', Rule::when($this->startDate !== '', 'after_or_equal:startDate')],
        ], [
            'endDate.after_or_equal' => __('The end date must be on or after the start date.'),
        ]);

        $this->resetPage();
    }

    /**
     * Clear the filters and show every report again.
     */
    public function resetFilters(): void
    {
        $this->reset('status', 'startDate', 'endDate', 'applied');
        $this->resetValidation();
        $this->resetPage();
    }

    /**
     * Get the authenticated resident's reports, newest first.
     */
    #[Computed]
    public function reports(): LengthAwarePaginator
    {
        return Auth::user()->reports()
            ->with(['region', 'category'])
            ->when($this->applied['status'], fn ($query, $status) => $query->where('status', $status))
            ->when($this->applied['startDate'], fn ($query, $date) => $query->where('created_at', '>=', $this->wibDayBoundary($date)))
            ->when($this->applied['endDate'], fn ($query, $date) => $query->where('created_at', '<=', $this->wibDayBoundary($date, endOfDay: true)))
            ->latest()
            ->latest('id')
            ->paginate(10);
    }

    /**
     * Residents pick dates in WIB, while created_at is stored in the app timezone.
     */
    protected function wibDayBoundary(string $date, bool $endOfDay = false): Carbon
    {
        $day = Carbon::createFromFormat('Y-m-d', $date, 'Asia/Jakarta');

        return ($endOfDay ? $day->endOfDay() : $day->startOfDay())->timezone(config('app.timezone'));
    }
}; ?>

<section class="w-full">
    <div class="flex items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Report History') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Only your own reports are shown on this page.') }}</flux:text>
        </div>

        <flux:badge color="blue" data-test="report-count">
            {{ trans_choice(':count report|:count reports', $this->reports->total()) }}
        </flux:badge>
    </div>

    <form wire:submit="applyFilters" class="mt-6 rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
        <div class="grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]">
            <flux:select wire:model="status" :label="__('Report Status')" data-test="status-filter">
                <flux:select.option value="">{{ __('All Statuses') }}</flux:select.option>
                @foreach (ReportStatus::cases() as $option)
                    <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="startDate" type="date" :label="__('Start Date')" data-test="start-date-filter" />

            <flux:input wire:model="endDate" type="date" :label="__('End Date')" data-test="end-date-filter" />

            <div class="flex items-center gap-2 lg:mt-6">
                <flux:button type="submit" variant="primary" icon="funnel" data-test="apply-filters">
                    {{ __('Apply Filters') }}
                </flux:button>
                <flux:button type="button" variant="ghost" wire:click="resetFilters" data-test="reset-filters">
                    {{ __('Reset') }}
                </flux:button>
            </div>
        </div>
    </form>

    <div class="mt-6 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <div class="flex items-center justify-between gap-4 p-4">
            <flux:heading level="2">{{ __('Submitted Reports') }}</flux:heading>
            <flux:text>{{ __('Sorted: newest first') }}</flux:text>
        </div>

        @if ($this->reports->isEmpty())
            <div class="border-t border-neutral-200 p-8 text-center dark:border-neutral-700" data-test="no-reports">
                <flux:text>{{ __('No reports found.') }}</flux:text>

                @if (array_filter($this->applied))
                    <flux:text class="mt-1" size="sm">{{ __('Try changing or resetting the filters.') }}</flux:text>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead class="bg-zinc-50 dark:bg-zinc-900">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-start font-medium">{{ __('Ticket & Category') }}</th>
                            <th scope="col" class="px-4 py-3 text-start font-medium">{{ __('Submitted') }}</th>
                            <th scope="col" class="hidden px-4 py-3 text-start font-medium sm:table-cell">{{ __('Region') }}</th>
                            <th scope="col" class="hidden px-4 py-3 text-start font-medium sm:table-cell">{{ __('Status') }}</th>
                            <th scope="col" class="px-4 py-3 text-start font-medium">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 border-t border-neutral-200 dark:divide-neutral-700 dark:border-neutral-700">
                        @foreach ($this->reports as $report)
                            @php($submittedAt = $report->created_at->timezone('Asia/Jakarta'))

                            <tr wire:key="report-{{ $report->id }}" data-test="report-row">
                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="font-medium text-blue-600 dark:text-blue-400">{{ $report->ticket_number }}</div>
                                    <div>{{ $report->category->name }}</div>
                                    <div class="mt-1 sm:hidden">
                                        <flux:badge size="sm" :color="$report->status->color()">{{ $report->status->label() }}</flux:badge>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <div>{{ $submittedAt->format('j M Y') }}</div>
                                    <flux:text size="sm">{{ $submittedAt->format('H:i') }} WIB</flux:text>
                                </td>
                                <td class="hidden whitespace-nowrap px-4 py-3 sm:table-cell">{{ $report->region->name }}</td>
                                <td class="hidden whitespace-nowrap px-4 py-3 sm:table-cell">
                                    <flux:badge size="sm" :color="$report->status->color()">{{ $report->status->label() }}</flux:badge>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <flux:link :href="route('reports.show', $report)" wire:navigate class="inline-flex items-center gap-1 text-sm" data-test="report-detail-link">
                                        {{ __('Detail') }}
                                        <flux:icon.chevron-right variant="micro" />
                                    </flux:link>
                                    <flux:link :href="route('reports.timeline', $report)" wire:navigate class="ml-3 inline-flex items-center gap-1 text-sm" data-test="timeline-link">
                                        {{ __('Timeline') }}
                                    </flux:link>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($this->reports->hasPages())
                <div class="border-t border-neutral-200 p-4 dark:border-neutral-700">
                    {{ $this->reports->links() }}
                </div>
            @endif
        @endif
    </div>
</section>
