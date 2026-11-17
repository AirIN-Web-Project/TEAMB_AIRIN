<?php

use App\Models\Region;
use App\Models\Technician;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin', ['pageTitle' => 'Manage Technicians', 'topTitle' => 'Manage Technicians', 'breadcrumb' => 'Maintain your regional repair teams.', 'headerActionLabel' => 'Add Technician', 'headerActionUrl' => '/technicians/create'])] #[Title('Manage Technicians')] class extends Component
{
    use WithPagination;

    public string $filterRegion = '';

    public string $filterStatus = '';

    #[Locked]
    public ?int $deactivationTargetId = null;

    /**
     * Validate the roster filters.
     *
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'filterRegion' => ['nullable', 'exists:regions,id'],
            'filterStatus' => ['nullable', 'in:active,inactive'],
        ];
    }

    /**
     * Build the technician query for the current filters.
     */
    private function rosterQuery(): Builder
    {
        return Technician::query()
            ->with(['user', 'region'])
            ->when($this->filterRegion !== '', fn (Builder $query) => $query->where('region_id', $this->filterRegion))
            ->when($this->filterStatus !== '', fn (Builder $query) => $query->whereHas(
                'user',
                fn (Builder $userQuery) => $userQuery->where('is_active', $this->filterStatus === 'active'),
            ));
    }

    /**
     * Get the available regions for filters.
     */
    #[Computed]
    public function regions()
    {
        return Region::query()->orderBy('name')->get();
    }

    /**
     * Get the current page of technicians.
     */
    #[Computed]
    public function technicians()
    {
        return $this->rosterQuery()->orderBy('id')->paginate(10);
    }

    /**
     * Get the total number of technician profiles.
     */
    #[Computed]
    public function technicianCount(): int
    {
        return Technician::query()->count();
    }

    /**
     * Get the number of active technicians.
     */
    #[Computed]
    public function activeCount(): int
    {
        return Technician::query()
            ->whereHas('user', fn (Builder $query) => $query->where('is_active', true))
            ->count();
    }

    /**
     * Get technicians available for assignment.
     */
    #[Computed]
    public function availableCount(): int
    {
        return Technician::query()
            ->where('is_active', true)
            ->where('availability', 'available')
            ->whereHas('user', fn (Builder $query) => $query->where('is_active', true))
            ->count();
    }

    #[Computed]
    public function deactivationTarget(): ?Technician
    {
        return $this->deactivationTargetId === null
            ? null
            : Technician::query()->with(['user', 'region'])->find($this->deactivationTargetId);
    }

    public function applyFilters(): void
    {
        $this->validateOnly('filterRegion');
        $this->validateOnly('filterStatus');
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('filterRegion', 'filterStatus');
        $this->resetPage();
    }

    public function showDeactivationConfirmation(int $technicianId): void
    {
        $technician = Technician::query()->with('user')->findOrFail($technicianId);
        abort_unless($technician->user->is_active, 404);

        $this->deactivationTargetId = $technician->id;
        unset($this->deactivationTarget);
        Flux::modal('deactivate-technician')->show();
    }

    public function deactivate(): void
    {
        abort_if($this->deactivationTargetId === null, 404);

        $technician = Technician::query()
            ->with('user')
            ->findOrFail($this->deactivationTargetId);
        abort_unless($technician->user->is_active, 404);

        DB::transaction(function () use ($technician): void {
            $technician->user->update(['is_active' => false]);
            $technician->update(['is_active' => false]);
        });

        $this->deactivationTargetId = null;
        unset($this->deactivationTarget, $this->technicians, $this->activeCount, $this->availableCount);
        Flux::modal('deactivate-technician')->close();
        Flux::toast(variant: 'success', text: __('Technician deactivated successfully.'));
    }
}; ?>

<section class="w-full space-y-5">
    @if (session('success'))
        <p role="status" class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-[10px] text-emerald-700">
            {{ session('success') }}
        </p>
    @endif

    <div class="mb-1">
        <p class="text-[9px] font-semibold uppercase tracking-wide text-blue-600">FEATURE 3 / ADMIN</p>
        <div class="mt-2 flex items-center justify-between gap-3">
            <div>
                <flux:heading size="xl" level="1">{{ __('Manage Technicians') }}</flux:heading>
                <flux:subheading>{{ __('Manage technician accounts, assigned regions, and availability.') }}</flux:subheading>
            </div>
            <span class="shrink-0 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[9px] font-medium text-blue-700">
                • {{ $this->technicianCount }} {{ __('technicians') }}
            </span>
        </div>
    </div>

    <form wire:submit="applyFilters" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(12rem,1fr)_minmax(12rem,1fr)_auto] lg:items-end">
            <div>
                <label for="filter-region" class="mb-1.5 block text-[10px] font-medium">{{ __('Assigned Region') }}</label>
                <select id="filter-region" wire:model="filterRegion" class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-2 text-[10px] outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <option value="">{{ __('All Regions') }}</option>
                    @foreach ($this->regions as $region)
                        <option value="{{ $region->id }}">{{ $region->name }}, {{ $region->province }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-status" class="mb-1.5 block text-[10px] font-medium">{{ __('Account Status') }}</label>
                <select id="filter-status" wire:model="filterStatus" class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-2 text-[10px] outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="active">{{ __('Active') }}</option>
                    <option value="inactive">{{ __('Inactive') }}</option>
                </select>
            </div>

            <div class="flex items-center justify-end gap-3">
                <flux:button type="submit" variant="primary" icon="funnel">{{ __('Apply Filters') }}</flux:button>
                <button type="button" wire:click="resetFilters" class="px-1 text-[10px] font-medium text-blue-600 hover:text-blue-700">
                    {{ __('Reset') }}
                </button>
            </div>
        </div>
        @error('filterRegion')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
        @error('filterStatus')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </form>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
            <h3 class="text-xs font-semibold">{{ __('Technician Roster') }}</h3>
            <span class="text-[9px] text-slate-500">{{ $this->activeCount }} {{ __('active') }} • {{ $this->availableCount }} {{ __('available for assignment') }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-start text-[10px]">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-2.5 text-start font-medium">{{ __('Technician') }}</th>
                        <th class="px-4 py-2.5 text-start font-medium">{{ __('Assigned Region') }}</th>
                        <th class="px-4 py-2.5 text-start font-medium">{{ __('Account Status') }}</th>
                        <th class="px-4 py-2.5 text-start font-medium">{{ __('Availability') }}</th>
                        <th class="px-4 py-2.5 text-start font-medium">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->technicians as $technician)
                        <tr wire:key="technician-{{ $technician->id }}" class="border-t border-slate-200">
                            <td class="px-4 py-2.5">
                                <div class="font-medium">{{ $technician->user->name }}</div>
                                <div class="mt-0.5 text-[9px] text-slate-500">{{ $technician->user->email }}</div>
                            </td>
                            <td class="px-4 py-2.5">
                                {{ $technician->region ? $technician->region->name.', '.$technician->region->province : $technician->region_id }}
                            </td>
                            <td class="px-4 py-2.5">
                                <flux:badge size="sm" :color="$technician->user->is_active ? 'green' : 'zinc'">
                                    {{ $technician->user->is_active ? __('Active') : __('Inactive') }}
                                </flux:badge>
                            </td>
                            <td class="px-4 py-2.5">
                                <flux:badge size="sm" :color="$technician->availability === 'available' ? 'green' : 'orange'">
                                    {{ $technician->availability === 'available' ? __('Available') : __('Unavailable') }}
                                </flux:badge>
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-3">
                                    @if ($technician->user->is_active)
                                        <a href="{{ route('technicians.edit', $technician) }}" class="font-medium text-blue-600 hover:text-blue-700">
                                            {{ __('Edit') }}
                                        </a>
                                        <button
                                            type="button"
                                            class="font-medium text-red-600 hover:text-red-700"
                                            wire:click="showDeactivationConfirmation({{ $technician->id }})"
                                            dusk="deactivate-technician-{{ $technician->id }}"
                                        >
                                            {{ __('Deactivate') }}
                                        </button>
                                    @else
                                        <button type="button" disabled class="cursor-not-allowed text-zinc-400">
                                            {{ __('Edit') }}
                                        </button>
                                        <button type="button" disabled class="cursor-not-allowed text-zinc-400">
                                            {{ __('Inactive') }}
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                                {{ __('No technicians found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-2.5 text-[9px] text-slate-500 sm:flex-row sm:items-center sm:justify-between">
            <span>
                {{ __('Showing :first-:last of :total technicians', [
                    'first' => $this->technicians->firstItem() ?? 0,
                    'last' => $this->technicians->lastItem() ?? 0,
                    'total' => $this->technicians->total(),
                ]) }}
            </span>
            @if ($this->technicians->hasPages())
                <div>{{ $this->technicians->links() }}</div>
            @else
                <span>{{ __('Page 1 of 1') }}</span>
            @endif
        </div>
    </div>

    <flux:modal name="deactivate-technician" class="max-w-lg">
        @if ($this->deactivationTarget)
            <form wire:submit="deactivate" class="space-y-5">
                <div>
                    <flux:heading size="lg">{{ __('Deactivate this technician?') }}</flux:heading>
                    <flux:subheading>
                        {{ __(':name will no longer be able to log in or be selected for new assignments.', ['name' => $this->deactivationTarget->user->name]) }}
                    </flux:subheading>
                </div>

                <div class="rounded-md border border-slate-200 bg-slate-50 p-3">
                    <p class="text-sm font-medium">
                        {{ $this->deactivationTarget->user->name }} • {{ $this->deactivationTarget->region ? $this->deactivationTarget->region->name.', '.$this->deactivationTarget->region->province : $this->deactivationTarget->region_id }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">{{ $this->deactivationTarget->user->email }}</p>
                    <flux:badge size="sm" color="green" class="mt-2">{{ __('Active') }}</flux:badge>
                </div>

                <p class="text-xs text-slate-500">
                    {{ __('The account will be marked Inactive. Technician details and past report history will be retained.') }}
                </p>

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button type="button" variant="filled">{{ __('Cancel') }}</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="danger" dusk="confirm-deactivate-technician">
                        {{ __('Deactivate Technician') }}
                    </flux:button>
                </div>
            </form>
        @endif
    </flux:modal>

    <p class="text-[9px] text-slate-400">{{ __('Sample data • Only active, available technicians can be selected for assignment. Inactive technicians cannot log in.') }}</p>
</section>
