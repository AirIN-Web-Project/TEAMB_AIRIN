<?php

use App\Models\Region;
use App\Models\Technician;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.admin', ['pageTitle' => 'Edit Technician', 'topTitle' => 'Edit Technician', 'breadcrumb' => 'Manage Technicians', 'headerActionLabel' => 'Back to Technicians', 'headerActionUrl' => '/technicians'])] #[Title('Edit Technician')] class extends Component
{
    #[Locked]
    public int $technicianId;

    public string $province = '';

    public string $regionId = '';

    public string $availability = '';

    /**
     * Validate the editable technician fields.
     *
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'province' => ['required', 'exists:regions,province'],
            'regionId' => ['required', Rule::exists('regions', 'id')->where('province', $this->province)],
            'availability' => ['required', 'in:available,unavailable'],
        ];
    }

    public function mount(Technician $technician): void
    {
        $this->technicianId = $technician->id;
        $this->province = $technician->region->province;
        $this->regionId = (string) $technician->region_id;
        $this->availability = $technician->availability;
    }

    public function updatedProvince(): void
    {
        $this->regionId = '';
    }

    /**
     * Get the technician and associated account details.
     */
    #[Computed]
    public function technician(): Technician
    {
        return Technician::query()
            ->with(['user', 'region'])
            ->findOrFail($this->technicianId);
    }

    /**
     * Get the available regions for assignment.
     */
    #[Computed]
    public function regions()
    {
        return Region::query()->where('province', $this->province)->orderBy('name')->get();
    }

    #[Computed]
    public function provinces()
    {
        return Region::query()->whereNotNull('province')->distinct()->orderBy('province')->pluck('province');
    }

    public function save(): void
    {
        $validated = $this->validate();

        Technician::query()
            ->findOrFail($this->technicianId)
            ->update([
                'region_id' => $validated['regionId'],
                'availability' => $validated['availability'],
            ]);

        session()->flash('success', __('Technician details updated.'));
        $this->redirectRoute('technicians.index');
    }
}; ?>

<section class="w-full">
    <div class="mb-5">
        <p class="text-[9px] font-semibold uppercase tracking-wide text-blue-600">FEATURE 3 / ADMIN</p>
        <div class="mt-2 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">{{ __('Edit region & availability') }}</h2>
                <p class="mt-1 text-[11px] text-slate-500">{{ __('Update where this technician works and whether they can take new assignments.') }}</p>
            </div>
            <flux:badge size="sm" :color="$this->technician->is_active ? 'green' : 'zinc'">
                {{ $this->technician->is_active ? __('Active') : __('Inactive') }}
            </flux:badge>
        </div>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1.9fr)_minmax(260px,1fr)]">
        <form wire:submit="save" novalidate class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-5 flex items-center justify-between">
                <h3 class="text-sm font-semibold">{{ __('Technician Details') }}</h3>
                <span class="text-[9px] text-slate-500">* {{ __('Required fields') }}</span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-[10px] font-medium" for="technician-name">{{ __('Full Name') }}</label>
                    <input id="technician-name" type="text" value="{{ $this->technician->user->name }}" readonly
                        class="w-full rounded-md border border-slate-200 bg-slate-50 px-2.5 py-2 text-[10px] text-slate-500">
                </div>
                <div>
                    <label class="mb-1.5 block text-[10px] font-medium" for="technician-email">{{ __('E-mail') }}</label>
                    <input id="technician-email" type="email" value="{{ $this->technician->user->email }}" readonly
                        class="w-full rounded-md border border-slate-200 bg-slate-50 px-2.5 py-2 text-[10px] text-slate-500">
                </div>
            </div>

            <div class="mt-4">
                <label class="mb-1.5 block text-[10px] font-medium" for="technician-province">{{ __('Province') }} *</label>
                <select id="technician-province" wire:model.live="province" required
                    class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-2 text-[10px] outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    @foreach ($this->provinces as $province)
                        <option value="{{ $province }}">{{ $province }}</option>
                    @endforeach
                </select>
                @error('province')
                    <p class="mt-1 text-[9px] text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-4">
                <label class="mb-1.5 block text-[10px] font-medium" for="technician-region">{{ __('City / Regency') }} *</label>
                <select id="technician-region" wire:model="regionId" required
                    class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-2 text-[10px] outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <option value="">{{ __('Select a city or regency') }}</option>
                    @foreach ($this->regions as $region)
                        <option value="{{ $region->id }}">{{ $region->name }}</option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-[9px] text-slate-500">{{ __('The technician can receive assignments in this region.') }}</p>
                @error('regionId')
                    <p class="mt-1 text-[9px] text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-4">
                <label class="mb-1.5 block text-[10px] font-medium" for="technician-availability">{{ __('Availability') }} *</label>
                <select id="technician-availability" wire:model="availability" required
                    class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-2 text-[10px] outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <option value="available">{{ __('Available') }}</option>
                    <option value="unavailable">{{ __('Unavailable') }}</option>
                </select>
                <p class="mt-1.5 text-[9px] text-slate-500">{{ __('Available technicians can be selected for new assignments.') }}</p>
                @error('availability')
                    <p class="mt-1 text-[9px] text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-4 rounded-md border border-blue-200 bg-blue-50 px-3 py-3 text-blue-700">
                <p class="text-[10px] font-medium">ⓘ {{ __('Availability does not change account status') }}</p>
                <p class="mt-1 pl-4 text-[9px] text-slate-600">{{ __('Unavailable technicians can still log in, but cannot be selected for new assignments.') }}</p>
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <a href="{{ route('technicians.index') }}" class="rounded-md border border-slate-300 px-3 py-2 text-[10px] font-medium hover:bg-slate-50">
                    {{ __('Cancel') }}
                </a>
                <flux:button type="submit" variant="primary">{{ __('Save Changes') }}</flux:button>
            </div>
        </form>

        <aside class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h3 class="text-sm font-semibold">{{ __('Account & availability') }}</h3>
            <div class="mt-4">
                <flux:badge size="sm" :color="$this->technician->is_active ? 'green' : 'zinc'">
                    {{ $this->technician->is_active ? __('Active') : __('Inactive') }}
                </flux:badge>
                <p class="mt-3 text-[10px] leading-4 text-slate-500">{{ __('The technician can log in to AirIN.') }}</p>
            </div>
            <div class="mt-4">
                <p class="text-[10px] font-medium">{{ __('Available / Unavailable') }}</p>
                <p class="mt-3 text-[10px] leading-4 text-slate-500">{{ __('Availability controls new assignments only. Existing reports remain assigned to the technician.') }}</p>
            </div>
            <div class="mt-4">
                <p class="text-[10px] font-medium">{{ __('No longer on duty?') }}</p>
                <p class="mt-3 text-[10px] leading-4 text-slate-500">{{ __('Deactivate the account from the roster to remove login access and prevent new assignments.') }}</p>
            </div>
        </aside>
    </div>

    <p class="mt-5 text-[9px] text-slate-400">{{ __('Sample data • Changes apply after you select Save Changes.') }}</p>
</section>
