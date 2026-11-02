<?php

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Report History')] class extends Component {
    use WithPagination;

    /**
     * Get the authenticated resident's reports, newest first.
     */
    #[Computed]
    public function reports(): LengthAwarePaginator
    {
        return Auth::user()->reports()
            ->with(['region', 'category'])
            ->latest()
            ->latest('id')
            ->paginate(10);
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

    <div class="mt-6 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <div class="flex items-center justify-between gap-4 p-4">
            <flux:heading level="2">{{ __('Submitted Reports') }}</flux:heading>
            <flux:text>{{ __('Sorted: newest first') }}</flux:text>
        </div>

        @if ($this->reports->isEmpty())
            <div class="border-t border-neutral-200 p-8 text-center dark:border-neutral-700" data-test="no-reports">
                <flux:text>{{ __('No reports found.') }}</flux:text>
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
