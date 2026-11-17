<?php

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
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

    #[Locked]
    public ?int $submittedReportId = null;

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
     * Get the report shown after a successful submission.
     */
    #[Computed]
    public function submittedReport(): ?Report
    {
        if (! $this->submittedReportId) {
            return null;
        }

        return Report::query()
            ->with(['region.parent', 'category'])
            ->where('resident_id', Auth::id())
            ->find($this->submittedReportId);
    }

    /**
     * Get the summary shown above the form when validation fails.
     */
    #[Computed]
    public function errorSummary(): string
    {
        $errors = $this->getErrorBag();

        if ($errors->isEmpty()) {
            return '';
        }

        $count = $errors->count();

        $onlyRequired = collect($errors->keys())->every(
            fn (string $key) => str_ends_with((string) $errors->first($key), 'is required.')
        );

        if ($onlyRequired) {
            return $count === 1
                ? 'Please review your entries. 1 required field is empty.'
                : "Please review your entries. {$count} required fields are empty.";
        }

        return $count === 1
            ? 'Please review your entries. 1 field needs correction.'
            : "Please review your entries. {$count} fields need correction.";
    }

    /**
     * Validate a field as soon as the resident leaves it.
     */
    public function updated(string $property): void
    {
        $this->validateOnly($property);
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
        $validated = $this->validate();

        $report = Report::create([
            'ticket_number' => $this->nextTicketNumber(),
            'resident_id' => Auth::id(),
            'region_id' => (int) $validated['regionId'],
            'category_id' => (int) $validated['categoryId'],
            'description' => $validated['description'],
            'address' => $validated['address'],
            'photo_path' => $this->photo?->store('report-photos', 'public'),
            'status' => ReportStatus::Pending,
        ]);

        $this->submittedReportId = $report->id;
        $this->reset('photo');
    }

    /**
     * Return to an empty form after a successful submission.
     */
    public function createAnother(): void
    {
        $this->submittedReportId = null;
        $this->reset('regionId', 'categoryId', 'description', 'address', 'photo');
        $this->resetValidation();
    }

    /**
     * Get the validation rules for the report form.
     *
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'regionId' => ['required', 'integer', 'exists:regions,id'],
            'categoryId' => ['required', 'integer', 'exists:issue_categories,id'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'address' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }

    /**
     * Get the custom validation messages for the report form.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'regionId.required' => 'Region is required.',
            'regionId.exists' => 'Select a valid region.',
            'categoryId.required' => 'Category is required.',
            'categoryId.exists' => 'Select a valid issue category.',
            'description.required' => 'Description is required.',
            'description.min' => 'Description must be at least 20 characters.',
            'description.max' => 'Description must not exceed 2000 characters.',
            'address.required' => 'Detailed address is required.',
            'address.max' => 'Detailed address must not exceed 255 characters.',
            'photo.image' => 'Photo must be an image file.',
            'photo.mimes' => 'Photo must be a JPG or PNG file.',
            'photo.max' => 'Photo exceeds 5 MB. Choose another photo.',
        ];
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
    @if ($this->submittedReport)
        <div>
            <h1 class="text-[22px] font-bold tracking-[-0.02em] text-[#192438]">
                {{ __('Report Submitted Successfully') }}
            </h1>
            <p class="mt-1 text-[11px] text-[#8791a4]">
                {{ __('Your report is in the officer verification queue.') }}
            </p>
        </div>

        <div class="mt-10 flex flex-col items-center">
            <div class="grid size-14 place-items-center rounded-full bg-[#22a55b] text-white">
                <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                    <path d="m5 12 4 4L19 6"/>
                </svg>
            </div>

            <p class="mt-4 text-[11px] text-[#7c879b]">
                {{ __('Keep your ticket number to track handling progress.') }}
            </p>

            <div class="mt-4 w-full max-w-[520px] rounded-[10px] border border-[#e8edf5] bg-white p-5 shadow-[0_1px_3px_rgba(17,24,43,0.04)]">
                <div class="rounded-[8px] bg-[#11182b] px-6 py-4 text-center">
                    <p class="text-[9px] font-semibold uppercase tracking-[0.18em] text-white/55">{{ __('Ticket Number') }}</p>
                    <p class="mt-1 text-[24px] font-bold tracking-[0.05em] text-white">{{ $this->submittedReport->ticket_number }}</p>
                </div>

                <dl class="mt-5 text-[11px]">
                    <div class="flex items-center justify-between gap-4 py-3">
                        <dt class="text-[#8791a4]">{{ __('Category') }}</dt>
                        <dd class="text-end font-medium text-[#28354a]">{{ $this->submittedReport->category->name }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-t border-[#edf0f6] py-3">
                        <dt class="text-[#8791a4]">{{ __('Region') }}</dt>
                        <dd class="text-end font-medium text-[#28354a]">{{ $this->submittedReport->region->label() }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-t border-[#edf0f6] py-3">
                        <dt class="text-[#8791a4]">{{ __('Status') }}</dt>
                        <dd>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#fff4dc] px-2.5 py-1 text-[9px] font-semibold text-[#c48724]">
                                <span class="size-1.5 rounded-full bg-[#c48724]"></span>
                                {{ __('Pending') }}
                            </span>
                        </dd>
                    </div>
                </dl>

                <div class="mt-5 grid gap-2.5 sm:grid-cols-2">
                    <button type="button" wire:click="createAnother" class="rounded-[7px] border border-[#dfe5ef] bg-white px-4 py-2.5 text-[11px] font-semibold text-[#536077] transition hover:bg-[#f7f9fc]">
                        {{ __('Create Another Report') }}
                    </button>
                    <a href="{{ route('dashboard') }}" class="rounded-[7px] bg-[#3563f5] px-4 py-2.5 text-center text-[11px] font-semibold text-white transition hover:bg-[#2d55d8]">
                        {{ __('Back to Dashboard') }}
                    </a>
                </div>
            </div>
        </div>
    @else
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

        @if ($errors->any())
            <div class="mb-4 flex items-center gap-2 rounded-lg border border-[#f3c7c7] bg-[#fff0f0] px-4 py-3 text-[11px] text-[#c73f48]" role="alert">
                <svg class="size-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm-1-5a1 1 0 1 1 2 0 1 1 0 0 1-2 0Zm.25-6.75a.75.75 0 0 1 1.5 0v4a.75.75 0 0 1-1.5 0v-4Z" clip-rule="evenodd"/>
                </svg>
                <span>{{ $this->errorSummary }}</span>
            </div>
        @endif

        <form wire:submit="save" novalidate class="rounded-[10px] border border-[#e8edf5] bg-white p-6 shadow-[0_1px_3px_rgba(17,24,43,0.04)]">
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="regionId" class="mb-1.5 block text-[10px] font-semibold text-[#344057]">{{ __('Region') }} *</label>

                <div class="relative">
                    <select
                        id="regionId"
                        name="regionId"
                        wire:model.blur="regionId"
                        required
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
                        wire:model.blur="categoryId"
                        required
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
                wire:model.blur="description"
                rows="4"
                required
                minlength="20"
                maxlength="2000"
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
                wire:model.blur="address"
                required
                maxlength="255"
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
    @endif
</div>
