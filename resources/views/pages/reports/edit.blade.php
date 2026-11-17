<?php

use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new #[Title('Edit Report')] class extends Component {
    use WithFileUploads;

    public Report $report;

    public string $regionId = '';

    public string $categoryId = '';

    public string $address = '';

    public string $description = '';

    public ?TemporaryUploadedFile $photo = null;

    public function mount(Report $report): void
    {
        $this->authorize('view', $report);

        $this->report = $report;

        if (! $report->isAwaitingVerification()) {
            $this->backToDetails('warning', __('This report has already been verified, so it can no longer be edited.'));

            return;
        }

        $this->regionId = (string) $report->region_id;
        $this->categoryId = (string) $report->category_id;
        $this->address = $report->address;
        $this->description = $report->description;
    }

    /**
     * Check a new photo as soon as it is chosen.
     */
    public function updatedPhoto(): void
    {
        $this->validateOnly('photo');
    }

    /**
     * Save the changes, as long as no officer has verified the report yet.
     */
    public function save(): void
    {
        $this->authorize('view', $this->report);

        $validated = $this->validate();

        $previousPhoto = $this->report->photo_path;

        $saved = DB::transaction(function () use ($validated) {
            $report = Report::lockForUpdate()->findOrFail($this->report->id);

            if (! $report->isAwaitingVerification()) {
                return null;
            }

            $report->fill([
                'region_id' => $validated['regionId'],
                'category_id' => $validated['categoryId'],
                'address' => trim($validated['address']),
                'description' => trim($validated['description']),
            ]);

            if ($this->photo) {
                $report->photo_path = $this->photo->store('reports', 'local');
            }

            $report->save();

            return $report;
        });

        if (! $saved) {
            $this->backToDetails('warning', __('This report has already been verified, so your changes were not saved.'));

            return;
        }

        if ($previousPhoto && $previousPhoto !== $saved->photo_path) {
            Storage::disk('local')->delete($previousPhoto);
        }

        $this->backToDetails('success', __('Your changes have been saved.'));
    }

    /**
     * Get the validation rules for the form.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'regionId' => ['required', Rule::in($this->regions->modelKeys())],
            'categoryId' => ['required', Rule::in($this->categories->modelKeys())],
            'address' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }

    /**
     * Get the attribute names used in validation messages.
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'regionId' => __('region'),
            'categoryId' => __('disruption category'),
            'address' => __('full address'),
            'description' => __('disruption description'),
        ];
    }

    /**
     * Get the regions a report can belong to.
     *
     * @return Collection<int, Region>
     */
    #[Computed]
    public function regions(): Collection
    {
        return Region::orderBy('name')->get(['id', 'name']);
    }

    /**
     * Get the active categories, plus the report's current one in case it was deactivated.
     *
     * @return Collection<int, IssueCategory>
     */
    #[Computed]
    public function categories(): Collection
    {
        return IssueCategory::query()
            ->where('is_active', true)
            ->orWhere('id', $this->report->category_id)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Return to the report details page with a message.
     */
    protected function backToDetails(string $type, string $text): void
    {
        session()->flash('report-notice', ['type' => $type, 'text' => $text]);

        $this->redirectRoute('reports.show', $this->report, navigate: true);
    }

}; ?>

<section class="w-full">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Update Report Details') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Complete the details so the officer can review the issue accurately.') }}</flux:text>
        </div>

        <flux:badge :color="$report->status->color()">{{ $report->status->label() }}</flux:badge>
    </div>

    <flux:callout class="mt-6" color="blue" icon="information-circle" :heading="__('Changes are available only before verification.')" :text="__('The ticket number and submission time remain the same. Changes are saved to this report without creating a new one.')" />

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-3">
        <form wire:submit="save" class="space-y-6 rounded-xl border border-neutral-200 p-6 lg:col-span-2 dark:border-neutral-700">
            <div class="flex items-center justify-between gap-4">
                <flux:heading level="2">{{ __('Report Details') }}</flux:heading>
                <span class="text-sm font-medium text-blue-600 dark:text-blue-400">{{ $report->ticket_number }}</span>
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <flux:select wire:model="regionId" :label="__('Region')" required data-test="region">
                    @foreach ($this->regions as $region)
                        <flux:select.option :value="$region->id">{{ $region->name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model="categoryId" :label="__('Disruption Category')" required data-test="category">
                    @foreach ($this->categories as $category)
                        <flux:select.option :value="$category->id">{{ $category->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <flux:textarea wire:model="address" :label="__('Full Address')" rows="2" required data-test="address" />

            <flux:textarea wire:model="description" :label="__('Disruption Description')" rows="4" required data-test="description" />

            <div class="space-y-2">
                <flux:input
                    type="file"
                    wire:model="photo"
                    accept="image/jpeg,image/png"
                    :label="$report->photo_path ? __('Replace Photo') : __('Photo Attachment')"
                    :description="$report->photo_path
                        ? __('JPG or PNG, up to 5 MB. The current photo stays if you do not choose a new one.')
                        : __('JPG or PNG, up to 5 MB. Optional.')"
                />

                <flux:text size="sm" wire:loading wire:target="photo">{{ __('Uploading photo...') }}</flux:text>

                @if ($photo && ! $errors->has('photo'))
                    <flux:text size="sm" wire:loading.remove wire:target="photo" data-test="new-photo">
                        {{ __('New photo ready. It replaces the current photo when you save.') }}
                    </flux:text>
                @endif

                @if ($report->photo_path)
                    <flux:link :href="route('reports.photo', $report)" target="_blank" class="text-sm">{{ __('View current photo') }}</flux:link>
                @endif
            </div>

            <div class="flex flex-wrap gap-2">
                <flux:button type="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="photo,save" data-test="save-report">
                    {{ __('Save Changes') }}
                </flux:button>
                <flux:button :href="route('reports.show', $report)" wire:navigate>{{ __('Discard Changes') }}</flux:button>
            </div>
        </form>

        <div class="rounded-xl border border-neutral-200 p-6 dark:border-neutral-700">
            <flux:heading level="2">{{ __('Before Saving') }}</flux:heading>

            <ul class="mt-4 space-y-3 text-sm">
                @foreach ([
                    __('Ensure the region matches the disruption location.'),
                    __('Describe the water condition and when the disruption started.'),
                    __('Provide an address that helps the officer locate the site.'),
                ] as $tip)
                    <li class="flex gap-2">
                        <flux:icon.check-circle variant="mini" class="mt-0.5 shrink-0 text-blue-600 dark:text-blue-400" />
                        <span>{{ $tip }}</span>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6 rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800">
                <flux:text size="sm">{{ __('Submitted on') }}</flux:text>
                <div class="mt-1 text-sm font-medium">
                    {{ $report->created_at->timezone('Asia/Jakarta')->format('j M Y, H:i') }} WIB
                </div>
            </div>
        </div>
    </div>
</section>
