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

if (! defined('MANAGE_TECHNICIANS_TITLE')) {
    define('MANAGE_TECHNICIANS_TITLE', 'Manage Technicians');
}

new #[Layout('layouts.admin', ['pageTitle' => MANAGE_TECHNICIANS_TITLE, 'topTitle' => MANAGE_TECHNICIANS_TITLE, 'breadcrumb' => 'Maintain your regional repair teams.', 'headerActionLabel' => 'Add Technician', 'headerActionUrl' => '/technicians/create'])] #[Title(MANAGE_TECHNICIANS_TITLE)] class extends Component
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

<div class="space-y-6">
    <div class="flex items-start justify-between">
        <div>
            <p class="text-[11px] font-bold tracking-wider text-[#2563EB] uppercase">FEATURE 3 / ADMIN</p>
            <h2 class="text-xl font-bold text-slate-900 mt-0.5">{{ __('technicians.manage_title') }}</h2>
            <p class="text-xs text-slate-500 mt-1">{{ __('Manage technician accounts, assigned regions, and availability.') }}</p>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[#2563EB] border border-blue-100">
            • {{ $this->technicianCount }} {{ __('technicians') }}
        </span>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-xs">
        <form wire:submit="applyFilters" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-5">
                <label for="filter-region" class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('Assigned Region') }}</label>
                <select id="filter-region" wire:model="filterRegion" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-800 bg-white focus:border-[#2563EB] focus:outline-none">
                    <option value="">{{ __('All Regions') }}</option>
                    @foreach ($this->regions as $region)
                        <option value="{{ $region->id }}">{{ $region->name }}, {{ $region->province }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-4">
                <label for="filter-status" class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('Account Status') }}</label>
                <select id="filter-status" wire:model="filterStatus" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-800 bg-white focus:border-[#2563EB] focus:outline-none">
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="active">{{ __('Active') }}</option>
                    <option value="inactive">{{ __('Inactive') }}</option>
                </select>
            </div>

            <div class="md:col-span-3 flex items-center gap-2">
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-xs font-semibold text-white transition cursor-pointer shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    {{ __('Apply Filters') }}
                </button>
                <button type="button" wire:click="resetFilters" class="text-xs font-medium text-slate-500 hover:text-slate-800 px-2 cursor-pointer">
                    {{ __('Reset') }}
                </button>
            </div>
        </form>
        @error('filterRegion')
            <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
        @enderror
        @error('filterStatus')
            <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">{{ __('Technician Roster') }}</h3>
            <span class="text-xs text-slate-500">{{ $this->activeCount }} {{ __('active') }} • {{ $this->availableCount }} {{ __('available for assignment') }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-400 bg-slate-50/50">
                        <th class="py-3.5 px-6">{{ __('Technician') }}</th>
                        <th class="py-3.5 px-6">{{ __('Assigned Region') }}</th>
                        <th class="py-3.5 px-6">{{ __('Account Status') }}</th>
                        <th class="py-3.5 px-6">{{ __('Availability') }}</th>
                        <th class="py-3.5 px-6 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($this->technicians as $technician)
                        <tr wire:key="technician-{{ $technician->id }}" class="hover:bg-slate-50/50 transition">
                            <td class="py-4 px-6 text-xs">
                                <div class="font-semibold text-slate-900">{{ $technician->user->name }}</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">{{ $technician->user->email }}</div>
                            </td>
                            <td class="py-4 px-6 text-xs text-slate-600">
                                {{ $technician->region ? $technician->region->name.', '.$technician->region->province : $technician->region_id }}
                            </td>
                            <td class="py-4 px-6 text-xs">
                                @if ($technician->user->is_active)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-100">
                                        {{ __('Active') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600">
                                        {{ __('Inactive') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-xs">
                                @if ($technician->availability === 'available')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-blue-50 text-blue-700 border border-blue-100">
                                        {{ __('Available') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-100">
                                        {{ __('Unavailable') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-xs text-right">
                                <div class="flex items-center justify-end gap-3">
                                    @if ($technician->user->is_active)
                                        <a href="{{ route('technicians.edit', $technician) }}" class="font-semibold text-[#2563EB] hover:underline">
                                            {{ __('Edit') }}
                                        </a>
                                        <button
                                            type="button"
                                            class="font-semibold text-red-600 hover:underline cursor-pointer"
                                            wire:click="showDeactivationConfirmation({{ $technician->id }})"
                                            dusk="deactivate-technician-{{ $technician->id }}"
                                        >
                                            {{ __('Deactivate') }}
                                        </button>
                                    @else
                                        <span class="text-slate-400 cursor-not-allowed">
                                            {{ __('Edit') }}
                                        </span>
                                        <span class="text-slate-400 cursor-not-allowed">
                                            {{ __('Inactive') }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-6 text-center text-slate-400 text-xs">
                                <svg class="w-8 h-8 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                                </svg>
                                <span class="block font-medium text-slate-600 mb-0.5">{{ __('No technicians found.') }}</span>
                                <span class="text-[11px] text-slate-400">{{ __('Try adjusting your filters or add a new technician.') }}</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-col gap-3 border-t border-slate-100 px-6 py-3.5 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between">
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

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-sm font-semibold text-slate-900">
                        {{ $this->deactivationTarget->user->name }} • {{ $this->deactivationTarget->region ? $this->deactivationTarget->region->name.', '.$this->deactivationTarget->region->province : $this->deactivationTarget->region_id }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">{{ $this->deactivationTarget->user->email }}</p>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-100 mt-2">{{ __('Active') }}</span>
                </div>

                <p class="text-xs text-slate-500">
                    {{ __('The account will be marked Inactive. Technician details and past report history will be retained.') }}
                </p>

                <div class="flex justify-end gap-2 pt-2">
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
</div>