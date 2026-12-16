<?php

use App\Models\Feedback;
use App\Models\Region;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Feedback')] #[Layout('layouts.airin')] class extends Component {
    use WithPagination;

    public string $search = '';

    public string $rating = '';

    public string $regionId = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRating(): void
    {
        $this->resetPage();
    }

    public function updatedRegionId(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'rating', 'regionId');
        $this->resetPage();
    }

    /**
     * Get the regions used by the filter.
     *
     * @return Collection<int, Region>
     */
    #[Computed]
    public function regions(): Collection
    {
        return Region::query()->orderBy('name')->get();
    }

    /**
     * Get the feedback matching the search and filters.
     */
    #[Computed]
    public function feedback(): LengthAwarePaginator
    {
        return $this->filteredQuery()
            ->with(['report.resident', 'report.category', 'report.region'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);
    }

    /**
     * Get the summary figures for the filtered feedback.
     *
     * @return array{average: float|null, reviews: int, reopens: int}
     */
    #[Computed]
    public function summary(): array
    {
        $query = $this->filteredQuery();
        $average = (clone $query)->avg('rating');

        return [
            'average' => $average !== null ? round((float) $average, 1) : null,
            'reviews' => (clone $query)->where('is_resolved', true)->count(),
            'reopens' => (clone $query)->where('is_resolved', false)->count(),
        ];
    }

    public function hasFilters(): bool
    {
        return $this->search !== '' || $this->rating !== '' || $this->regionId !== '';
    }

    /**
     * Build the query for the current filters.
     */
    protected function filteredQuery(): Builder
    {
        return Feedback::query()
            ->when($this->search !== '', function (Builder $query) {
                $term = '%'.trim($this->search).'%';

                $query->whereHas('report', function (Builder $report) use ($term) {
                    $report->where('ticket_number', 'like', $term)
                        ->orWhereHas('resident', fn (Builder $resident) => $resident->where('name', 'like', $term));
                });
            })
            ->when($this->rating !== '', fn (Builder $query) => $query->where('rating', (int) $this->rating))
            ->when($this->regionId !== '', fn (Builder $query) => $query->whereHas('report', fn (Builder $report) => $report->where('region_id', $this->regionId)));
    }
}; ?>

<div class="space-y-6" data-test="officer-feedback-page">
    <div>
        <h1 class="text-2xl lg:text-3xl font-bold tracking-tight text-slate-900">
            {{ __('Resident Feedback List') }}
        </h1>
        <p class="text-sm text-slate-500 mt-1">
            {{ __('Evaluate the service quality of water disruption handling.') }}
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs" data-test="average-rating-card">
            <span class="text-xs font-semibold text-slate-500">{{ __('Average rating') }}</span>
            <div class="mt-2 flex items-center gap-2">
                <span class="text-3xl font-bold text-slate-900 tracking-tight tabular-nums" data-test="average-rating">
                    {{ $this->summary['average'] !== null ? number_format($this->summary['average'], 1) : '—' }}
                </span>
                @if ($this->summary['average'] !== null)
                    <span class="text-2xl leading-none text-amber-400" aria-hidden="true">★</span>
                @endif
            </div>
            <div class="mt-2 text-xs text-slate-500">{{ __('From resident confirmations') }}</div>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs" data-test="total-reviews-card">
            <span class="text-xs font-semibold text-slate-500">{{ __('Total reviews') }}</span>
            <div class="mt-2 text-3xl font-bold text-slate-900 tracking-tight tabular-nums" data-test="total-reviews">
                {{ $this->summary['reviews'] }}
            </div>
            <div class="mt-2 text-xs text-slate-500">{{ __('Resolved reports rated by residents') }}</div>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs" data-test="reopen-requests-card">
            <span class="text-xs font-semibold text-slate-500">{{ __('Reopen requests') }}</span>
            <div class="mt-2 text-3xl font-bold text-rose-600 tracking-tight tabular-nums" data-test="reopen-requests">
                {{ $this->summary['reopens'] }}
            </div>
            <div class="mt-2 text-xs text-slate-500">{{ __('Residents reporting the issue is not resolved') }}</div>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[1fr_180px_200px_auto] gap-4 items-end">
            <div>
                <label for="feedbackSearch" class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('Search') }}</label>
                <input
                    id="feedbackSearch"
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search ticket or resident') }}"
                    class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-hidden transition"
                    data-test="feedback-search"
                >
            </div>

            <div>
                <label for="feedbackRating" class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('Rating') }}</label>
                <select id="feedbackRating" wire:model.live="rating" class="block w-full rounded-xl border border-slate-200 bg-white py-2.5 px-3.5 text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-hidden transition" data-test="feedback-rating-filter">
                    <option value="">{{ __('All ratings') }}</option>
                    @for ($star = 5; $star >= 1; $star--)
                        <option value="{{ $star }}">{{ __(':star stars', ['star' => $star]) }}</option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="feedbackRegion" class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('Region') }}</label>
                <select id="feedbackRegion" wire:model.live="regionId" class="block w-full rounded-xl border border-slate-200 bg-white py-2.5 px-3.5 text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-hidden transition" data-test="feedback-region-filter">
                    <option value="">{{ __('All regions') }}</option>
                    @foreach ($this->regions as $region)
                        <option value="{{ $region->id }}">{{ $region->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                @if ($this->hasFilters())
                    <button type="button" wire:click="resetFilters" class="w-full lg:w-auto rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition" data-test="reset-filters">
                        {{ __('Reset Filter') }}
                    </button>
                @endif
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200/90 bg-white shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left">
                <thead class="bg-slate-50/70 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="py-3.5 pl-6 pr-4">{{ __('Ticket') }}</th>
                        <th scope="col" class="py-3.5 px-4">{{ __('Comment') }}</th>
                        <th scope="col" class="py-3.5 px-4">{{ __('Rating') }}</th>
                        <th scope="col" class="py-3.5 pl-4 pr-6">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white text-sm">
                    @forelse ($this->feedback as $feedback)
                        <tr wire:key="feedback-{{ $feedback->id }}" class="hover:bg-slate-50/60 transition" data-test="feedback-row">
                            <td class="py-4 pl-6 pr-4 align-top">
                                <div class="font-mono text-xs font-semibold text-blue-600">{{ $feedback->report?->ticket_number }}</div>
                                <div class="mt-1 text-xs text-slate-400">{{ $feedback->report?->resident?->name ?? __('Resident') }}</div>
                                <div class="text-xs text-slate-400">
                                    {{ $feedback->report?->region?->name }}
                                    · {{ $feedback->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                </div>
                            </td>
                            <td class="py-4 px-4 align-top text-slate-600 max-w-md whitespace-pre-line break-words">
                                {{ $feedback->comment ?: '—' }}
                            </td>
                            <td class="py-4 px-4 align-top whitespace-nowrap">
                                @if ($feedback->rating)
                                    <span class="inline-flex items-center gap-1 font-semibold text-amber-500">★ <span class="text-slate-700">{{ $feedback->rating }}</span></span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="py-4 pl-4 pr-6 align-top whitespace-nowrap">
                                @if ($feedback->is_resolved)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        {{ __('Completed') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                        {{ __('Reopen') }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 px-4 text-center" data-test="no-feedback">
                                <p class="font-semibold text-slate-700">{{ __('No feedback found') }}</p>
                                <p class="mt-1 text-xs text-slate-400">{{ __('Change your keywords or filters.') }}</p>
                                @if ($this->hasFilters())
                                    <button type="button" wire:click="resetFilters" class="mt-3 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition" data-test="reset-filters-empty">
                                        {{ __('Reset Filter') }}
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->feedback->hasPages())
            <div class="border-t border-slate-100 px-6 py-4">
                {{ $this->feedback->links() }}
            </div>
        @endif
    </div>
</div>
