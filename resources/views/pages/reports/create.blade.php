<?php

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Create Report')] #[Layout('layouts.resident')] class extends Component {
    use WithFileUploads;

    public string $regionId = '';

    public string $categoryId = '';

    public string $description = '';

    public string $address = '';

    public $photo = null;

    /**
     * Get the regions available in the report form.
     *
     * @return Collection<int, Region>
     */
    #[Computed]
    public function regions(): Collection
    {
        return Region::query()->with('parent')->orderBy('name')->get();
    }

    /**
     * Get the active issue categories for the report form.
     *
     * @return Collection<int, IssueCategory>
     */
    #[Computed]
    public function categories(): Collection
    {
        return IssueCategory::query()->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * Remove the selected photo.
     */
    public function removePhoto(): void
    {
        $this->photo = null;
    }

    /**
     * Validate the form and store the report.
     */
    public function save(): void
    {
        $validated = $this->validate([
            'regionId' => ['required', 'integer', 'exists:regions,id'],
            'categoryId' => ['required', 'integer', 'exists:issue_categories,id'],
            'description' => ['required', 'string', 'max:2000'],
            'address' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'regionId.required' => 'Region is required.',
            'regionId.exists' => 'Select a valid region.',
            'categoryId.required' => 'Category is required.',
            'categoryId.exists' => 'Select a valid issue category.',
            'description.required' => 'Description is required.',
            'address.required' => 'Detailed address is required.',
            'photo.image' => 'The photo must be an image.',
            'photo.mimes' => 'The photo must be a JPG or PNG file.',
            'photo.max' => 'The photo must not be larger than 5 MB.',
        ]);

        Report::create([
            'ticket_number' => $this->nextTicketNumber(),
            'resident_id' => Auth::id(),
            'region_id' => (int) $validated['regionId'],
            'category_id' => (int) $validated['categoryId'],
            'description' => $validated['description'],
            'address' => $validated['address'],
            'photo_path' => $this->photo?->store('report-photos', 'public'),
            'status' => ReportStatus::Pending,
        ]);

        session()->flash('success', 'Report submitted successfully.');

        $this->redirectRoute('reports.create', navigate: true);
    }

    /**
     * Build the next ticket number for today, e.g. AIR-261101-001.
     */
    protected function nextTicketNumber(): string
    {
        $prefix = 'AIR-'.now()->format('ymd').'-';

        $last = Report::query()
            ->where('ticket_number', 'like', $prefix.'%')
            ->orderByDesc('ticket_number')
            ->value('ticket_number');

        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }
}; ?>

<div class="mx-auto w-full max-w-[900px]">
    <div class="mb-5">
        <p class="text-[9px] font-semibold uppercase tracking-[0.12em] text-[#3563f5]">
            {{ __('Feature 4 / Resident') }} · FR-04
        </p>
        <h1 class="mt-2 text-[22px] font-bold tracking-[-0.02em] text-[#192438]">
            {{ __('Create Water Disruption Report') }}
        </h1>
        <p class="mt-1 text-[11px] text-[#8791a4]">
            {{ __('Fill in the details completely so officers can verify your report quickly.') }}
        </p>
    </div>

    @if (session('success'))
        <div class="mb-4 flex items-center gap-2 rounded-lg border border-[#bfe7cf] bg-[#e9f8ef] px-4 py-3 text-[11px] font-medium text-[#21834d]" role="status">
            <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="m5 12 4 4L19 6"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 flex items-center gap-2 rounded-lg border border-[#f3c7c7] bg-[#fff0f0] px-4 py-3 text-[11px] text-[#c73f48]" role="alert">
            <svg class="size-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm-1-5a1 1 0 1 1 2 0 1 1 0 0 1-2 0Zm.25-6.75a.75.75 0 0 1 1.5 0v4a.75.75 0 0 1-1.5 0v-4Z" clip-rule="evenodd"/>
            </svg>
            <span>
                {{ __('Please review your entries.') }}
                {{ $errors->count() === 1 ? __('1 field needs') : $errors->count().' '.__('fields need') }}
                {{ __('correction.') }}
            </span>
        </div>
    @endif

    <form wire:submit="save" class="rounded-[10px] border border-[#e8edf5] bg-white p-6 shadow-[0_1px_3px_rgba(17,24,43,0.04)]">
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="regionId" class="mb-1.5 block text-[10px] font-semibold text-[#344057]">{{ __('Region') }} *</label>

                <div class="relative">
                    <select
                        id="regionId"
                        name="regionId"
                        wire:model="regionId"
                        @class([
                            'w-full appearance-none rounded-[7px] border bg-white px-2.5 py-2.5 pe-9 text-[11px] text-[#28354a] outline-none transition focus:ring-2',
                            'border-[#e28b8b] focus:border-[#d9535c] focus:ring-[#ffe1e1]' => $errors->has('regionId'),
                            'border-[#dfe5ef] focus:border-[#3563f5] focus:ring-[#dfe9ff]' => ! $errors->has('regionId'),
                        ])
                    >
                        <option value="" disabled @selected($regionId === '')>{{ __('Select region') }}</option>
                        @foreach ($this->regions as $region)
                            <option value="{{ $region->id }}" @selected((string) $regionId === (string) $region->id)>{{ $region->label() }}</option>
                        @endforeach
                    </select>

                    <svg class="pointer-events-none absolute end-3 top-1/2 size-3.5 -translate-y-1/2 text-[#8b96ab]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="m6 9 6 6 6-6"/>
                    </svg>
                </div>

                @error('regionId')
                    <p class="mt-1.5 text-[10px] text-[#d24747]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="categoryId" class="mb-1.5 block text-[10px] font-semibold text-[#344057]">{{ __('Issue Category') }} *</label>

                <div class="relative">
                    <select
                        id="categoryId"
                        name="categoryId"
                        wire:model="categoryId"
                        @class([
                            'w-full appearance-none rounded-[7px] border bg-white px-2.5 py-2.5 pe-9 text-[11px] text-[#28354a] outline-none transition focus:ring-2',
                            'border-[#e28b8b] focus:border-[#d9535c] focus:ring-[#ffe1e1]' => $errors->has('categoryId'),
                            'border-[#dfe5ef] focus:border-[#3563f5] focus:ring-[#dfe9ff]' => ! $errors->has('categoryId'),
                        ])
                    >
                        <option value="" disabled @selected($categoryId === '')>{{ __('Select category') }}</option>
                        @foreach ($this->categories as $category)
                            <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>

                    <svg class="pointer-events-none absolute end-3 top-1/2 size-3.5 -translate-y-1/2 text-[#8b96ab]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="m6 9 6 6 6-6"/>
                    </svg>
                </div>

                @error('categoryId')
                    <p class="mt-1.5 text-[10px] text-[#d24747]">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="mt-5">
            <label for="description" class="mb-1.5 block text-[10px] font-semibold text-[#344057]">{{ __('Description') }} *</label>

            <textarea
                id="description"
                name="description"
                wire:model="description"
                rows="4"
                placeholder="{{ __('Describe the disruption') }}"
                @class([
                    'w-full resize-y rounded-[7px] border bg-white px-2.5 py-2.5 text-[11px] text-[#28354a] outline-none transition placeholder:text-[#a7b0bf] focus:ring-2',
                    'border-[#e28b8b] focus:border-[#d9535c] focus:ring-[#ffe1e1]' => $errors->has('description'),
                    'border-[#dfe5ef] focus:border-[#3563f5] focus:ring-[#dfe9ff]' => ! $errors->has('description'),
                ])
            ></textarea>

            @error('description')
                <p class="mt-1.5 text-[10px] text-[#d24747]">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-5">
            <label for="address" class="mb-1.5 block text-[10px] font-semibold text-[#344057]">{{ __('Detailed Address') }} *</label>

            <input
                id="address"
                name="address"
                type="text"
                wire:model="address"
                placeholder="{{ __('Street name, number, landmark') }}"
                @class([
                    'w-full rounded-[7px] border bg-white px-2.5 py-2.5 text-[11px] text-[#28354a] outline-none transition placeholder:text-[#a7b0bf] focus:ring-2',
                    'border-[#e28b8b] focus:border-[#d9535c] focus:ring-[#ffe1e1]' => $errors->has('address'),
                    'border-[#dfe5ef] focus:border-[#3563f5] focus:ring-[#dfe9ff]' => ! $errors->has('address'),
                ])
            >

            @error('address')
                <p class="mt-1.5 text-[10px] text-[#d24747]">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-5">
            <label class="mb-1.5 block text-[10px] font-semibold text-[#344057]">
                {{ __('Condition Photo') }}
                <span class="font-normal text-[#8993a6]">{{ __('(optional, max. 5 MB)') }}</span>
            </label>

            <label
                for="photo"
                @class([
                    'relative flex cursor-pointer flex-col items-center justify-center rounded-[7px] border-2 border-dashed px-4 py-8 text-center transition',
                    'border-[#e28b8b] bg-[#fff5f5]' => $errors->has('photo'),
                    'border-[#b9d7ef] bg-[#f2f8ff] hover:border-[#8bb8e8] hover:bg-[#eaf4ff]' => ! $errors->has('photo'),
                ])
            >
                <svg class="size-5 text-[#3563f5]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M12 16V4m0 0 4 4m-4-4L8 8"/>
                    <path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>
                </svg>
                <span class="mt-2 text-[11px] font-semibold text-[#3563f5]">{{ __('Click to upload a photo') }}</span>
                <span class="mt-1 text-[10px] text-[#7c879b]">{{ __('JPG or PNG, up to 5 MB') }}</span>

                <input
                    id="photo"
                    name="photo"
                    type="file"
                    wire:model="photo"
                    accept="image/jpeg,image/png"
                    class="absolute inset-0 cursor-pointer opacity-0"
                >
            </label>

            <div wire:loading wire:target="photo" class="mt-2 text-[10px] text-[#7c879b]">
                {{ __('Uploading…') }}
            </div>

            @if ($photo)
                <div class="mt-2 flex items-center justify-between gap-3 rounded-[7px] border border-[#e8edf5] bg-[#fbfcfe] px-3 py-2">
                    <span class="truncate text-[10px] text-[#52617a]">{{ $photo->getClientOriginalName() }}</span>
                    <button type="button" wire:click="removePhoto" class="text-[10px] font-semibold text-[#d24747] hover:underline">
                        {{ __('Remove') }}
                    </button>
                </div>
            @endif

            @error('photo')
                <p class="mt-1.5 text-[10px] text-[#d24747]">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-6 flex items-center justify-end gap-2.5 border-t border-[#edf0f6] pt-5">
            <a href="{{ route('dashboard') }}" class="rounded-[7px] border border-[#dfe5ef] bg-white px-4 py-2.5 text-[11px] font-semibold text-[#536077] transition hover:bg-[#f7f9fc]">
                {{ __('Cancel') }}
            </a>
            <button type="submit" class="rounded-[7px] bg-[#3563f5] px-4 py-2.5 text-[11px] font-semibold text-white transition hover:bg-[#2d55d8]">
                {{ __('Submit Report') }}
            </button>
        </div>
    </form>
</div>
