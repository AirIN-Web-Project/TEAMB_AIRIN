<?php

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new #[Title('Complete task')] #[Layout('layouts.technician')] class extends Component {
    use WithFileUploads;

    /** Largest proof photo accepted, in kilobytes (10 MB). */
    public const MAX_PHOTO_KB = 10240;

    public const PHOTO_EXTENSIONS = ['jpg', 'jpeg', 'png'];

    public Report $report;

    public string $notes = '';

    public ?TemporaryUploadedFile $photo = null;

    /**
     * The last photo that could not be accepted: name, size and reason.
     *
     * @var array{name: string, size: string, message: string}|null
     */
    public ?array $rejectedPhoto = null;

    /** Whether the technician has already tried to submit the form. */
    public bool $attempted = false;

    public function mount(Report $report): void
    {
        $this->authorize('complete', $report);

        $this->report = $report->load(['region.parent', 'category', 'technician']);
    }

    /**
     * Check the notes as the technician types, once they have tried to submit.
     */
    public function updatedNotes(): void
    {
        if ($this->attempted) {
            $this->validateOnly('notes');
        }
    }

    /**
     * Check a proof photo as soon as it has been uploaded.
     */
    public function updatedPhoto(): void
    {
        try {
            $this->validateOnly('photo');
            $this->rejectedPhoto = null;
        } catch (ValidationException) {
            // The rejection card explains the problem, so no field error is added here.
            $this->rejectedPhoto = $this->describeRejection(
                $this->photo?->getClientOriginalName() ?? 'photo',
                (int) $this->photo?->getSize(),
            );
            $this->photo = null;
        }
    }

    /**
     * Record a photo the browser refused to upload because of its type or size.
     */
    public function rejectPhoto(string $name, int $size): void
    {
        $this->photo = null;
        $this->rejectedPhoto = $this->describeRejection(Str::limit($name, 120), max(0, $size));
    }

    /**
     * Remove the chosen photo so another one can be picked.
     */
    public function removePhoto(): void
    {
        $this->photo = null;
    }

    /**
     * Save the repair notes and proof photo and mark the task as completed.
     */
    public function complete(): void
    {
        $this->attempted = true;

        $this->authorize('complete', $this->report);

        $validated = $this->validate();

        $photoPath = $this->photo->store('repairs', 'local');

        $completed = DB::transaction(function () use ($validated, $photoPath) {
            $report = Report::lockForUpdate()->findOrFail($this->report->id);

            if (! auth()->user()->can('complete', $report)) {
                return false;
            }

            $notes = trim($validated['notes']);

            $completedAt = now();

            $report->update([
                'repair_notes' => $notes,
                'repair_photo_path' => $photoPath,
                'repair_photo_name' => Str::limit($this->photo->getClientOriginalName(), 200, ''),
                'completed_at' => $completedAt,
                'status' => ReportStatus::Completed->value,
            ]);

            $assignment = $report->activeAssignment()->first();
            $task = $assignment?->task()->first() ?? Task::query()
                ->where('report_id', $report->id)
                ->where('technician_id', auth()->user()->technician?->id)
                ->where('status', 'in_progress')
                ->latest('id')->first();

            $task?->update(['status' => 'completed', 'finished_at' => $completedAt, 'repair_notes' => $notes, 'proof_photo_path' => $photoPath]);
            $assignment?->update(['status' => ReportAssignment::STATUS_COMPLETED, 'completed_at' => $completedAt]);

            $report->statusHistories()->create([
                'changed_by' => auth()->id(),
                'from_status' => ReportStatus::InProgress,
                'to_status' => ReportStatus::Completed,
                'note' => Str::limit($notes, 250),
            ]);

            return true;
        });

        if (! $completed) {
            Storage::disk('local')->delete($photoPath);

            session()->flash('task-notice', ['type' => 'warning', 'text' => 'This task is no longer In progress, so it cannot be completed.']);

            $this->redirectRoute('technician.tasks.index', navigate: true);

            return;
        }

        $this->redirectRoute('technician.tasks.completed', $this->report, navigate: true);
    }

    /**
     * Whether both the notes and a valid photo are present.
     */
    public function isReady(): bool
    {
        return trim($this->notes) !== '' && $this->photo !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'notes' => ['required', 'string', 'max:2000', 'not_regex:/^\s*$/'],
            'photo' => ['required', 'image', 'mimes:'.implode(',', self::PHOTO_EXTENSIONS), 'max:'.self::MAX_PHOTO_KB],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'notes.required' => 'Repair notes are required.',
            'notes.not_regex' => 'Repair notes are required.',
            'notes.max' => 'Repair notes may not exceed 2,000 characters.',
            'photo.required' => 'A proof photo of the repair is required.',
            'photo.image' => 'The proof photo must be a JPG or PNG image.',
            'photo.mimes' => 'The proof photo must be a JPG or PNG image.',
            'photo.max' => 'The proof photo may not be larger than 10 MB.',
            'photo.uploaded' => 'The proof photo failed to upload. Please try again.',
        ];
    }

    /**
     * Explain why a photo was not accepted.
     *
     * @return array{name: string, size: string, message: string}
     */
    protected function describeRejection(string $name, int $bytes): array
    {
        $badFormat = ! in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::PHOTO_EXTENSIONS, true);
        $tooBig = $bytes > self::MAX_PHOTO_KB * 1024;

        $message = match (true) {
            $badFormat && $tooBig => 'Upload failed. Unsupported format and larger than 10 MB.',
            $badFormat => 'Upload failed. Unsupported format, use JPG or PNG.',
            $tooBig => 'Upload failed. File is larger than 10 MB.',
            default => 'Upload failed. The file is not a valid image.',
        };

        return ['name' => $name, 'size' => self::formatSize($bytes), 'message' => $message];
    }

    public static function formatSize(int $bytes): string
    {
        return $bytes >= 1024 * 1024
            ? number_format($bytes / 1024 / 1024, 1).' MB'
            : number_format(max(1, $bytes / 1024)).' KB';
    }
}; ?>

@php
    $hasErrors = $errors->any() || $rejectedPhoto;
    $locked = $attempted && ! $this->isReady();
@endphp

<div>
    <a href="{{ route('technician.tasks.index') }}" class="inline-flex items-center gap-2 text-[12px] font-semibold text-[#2563eb] hover:underline" wire:navigate>
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
        Back to my tasks
    </a>

    <h1 class="mt-6 text-[26px] font-bold tracking-[-0.02em]">Complete task</h1>
    <p class="mt-1 text-[13px] text-[#5b6b85]">Record the repair result and attach a proof photo before submitting.</p>

    <form wire:submit="complete" class="mt-6 grid items-start gap-6 lg:grid-cols-[1fr_412px]" novalidate>
        {{-- Repair result --}}
        <section class="rounded-xl border border-[#e8edf5] bg-white p-5 shadow-[0_1px_3px_rgba(17,24,43,0.04)] lg:row-span-2">
            <h2 class="text-[16px] font-bold">Repair result</h2>

            {{-- PBI #32: repair notes --}}
            <div class="mt-5">
                <label for="notes" class="text-[12px] font-semibold">Repair notes *</label>
                <textarea
                    id="notes"
                    name="notes"
                    wire:model.live.debounce.400ms="notes"
                    rows="5"
                    maxlength="2000"
                    placeholder="Describe the actions taken and the repair result..."
                    @class([
                        'mt-2 block w-full resize-y rounded-lg border bg-white px-3 py-2.5 text-[13px] leading-relaxed outline-none transition placeholder:text-[#9aa4b5] focus:ring-2',
                        'border-[#dc2626] focus:ring-[#dc2626]/15' => $errors->has('notes'),
                        'border-[#d8dfea] focus:border-[#2563eb] focus:ring-[#2563eb]/15' => ! $errors->has('notes'),
                    ])
                    aria-invalid="{{ $errors->has('notes') ? 'true' : 'false' }}"
                    data-test="repair-notes"
                ></textarea>
                <div class="mt-2 flex justify-between gap-4 text-[11px]">
                    @error('notes')
                        <span class="text-[#dc2626]" data-test="notes-error">{{ $message }}</span>
                    @else
                        <span class="text-[#8791a4]">Describe the actions taken and the inspection result.</span>
                    @enderror
                    <span class="shrink-0 text-[#8791a4]">{{ mb_strlen($notes) }}/2000</span>
                </div>
            </div>

            {{-- PBI #33: proof photo --}}
            <div
                class="mt-6"
                x-data="{
                    uploading: false,
                    progress: 0,
                    maxBytes: {{ $this::MAX_PHOTO_KB * 1024 }},
                    allowed: @js($this::PHOTO_EXTENSIONS),
                    pick() { this.$refs.input.click() },
                    choose(event) {
                        const file = event.target.files[0];
                        event.target.value = '';
                        if (! file) return;

                        const ext = file.name.split('.').pop().toLowerCase();
                        if (! this.allowed.includes(ext) || file.size > this.maxBytes) {
                            $wire.rejectPhoto(file.name, file.size);
                            return;
                        }

                        this.uploading = true;
                        this.progress = 0;
                        $wire.upload('photo', file,
                            () => { this.uploading = false },
                            () => { this.uploading = false },
                            (e) => { this.progress = e.detail.progress },
                        );
                    },
                }"
            >
                <span class="text-[12px] font-semibold">Repair proof photo *</span>

                <input type="file" x-ref="input" class="sr-only" tabindex="-1" accept="image/jpeg,image/png" x-on:change="choose($event)" data-test="repair-photo-input">

                @if ($photo)
                    @php($extension = strtoupper(pathinfo($photo->getClientOriginalName(), PATHINFO_EXTENSION)))
                    <div class="mt-2 flex items-center gap-3 rounded-lg border border-[#e8edf5] p-3" data-test="photo-preview">
                        <span class="grid size-[60px] shrink-0 place-items-center rounded-md bg-[#eef1f6] text-[#5b6b85]">
                            <span class="flex flex-col items-center gap-1">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/></svg>
                                <span class="text-[9px] font-medium">{{ $extension }}</span>
                            </span>
                        </span>
                        <div class="min-w-0">
                            <div class="truncate text-[13px] font-semibold">{{ $photo->getClientOriginalName() }}</div>
                            <div class="mt-0.5 text-[11px] text-[#8791a4]">{{ $this::formatSize($photo->getSize()) }}</div>
                            <div class="mt-0.5 text-[11px] text-[#16a34a]">✓ Uploaded successfully</div>
                        </div>
                    </div>

                    <div class="mt-3 flex items-center justify-between gap-3">
                        <a href="{{ $photo->temporaryUrl() }}" target="_blank" rel="noopener" class="text-[12px] font-semibold text-[#2563eb] hover:underline">View photo</a>
                        <button type="button" x-on:click="pick()" x-bind:disabled="uploading" class="inline-flex items-center gap-2 rounded-lg border border-[#d8dfea] bg-white px-3.5 py-2 text-[12px] font-medium hover:bg-[#f5f7fb] disabled:opacity-60">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 11a8 8 0 0 0-14.9-3M4 4v4h4M4 13a8 8 0 0 0 14.9 3M20 20v-4h-4"/></svg>
                            <span x-show="! uploading">Replace photo</span>
                            <span x-show="uploading" x-cloak>Uploading… <span x-text="progress"></span>%</span>
                        </button>
                    </div>
                @else
                    <div @class([
                        'mt-2 flex flex-col items-center rounded-lg border-2 border-dashed px-4 py-7 text-center',
                        'border-[#f87171]' => $errors->has('photo'),
                        'border-[#d8dfea]' => ! $errors->has('photo'),
                    ])>
                        <svg class="size-6 text-[#2563eb]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 15V4M7 9l5-5 5 5M4 15v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4"/></svg>

                        <button type="button" x-on:click="pick()" x-bind:disabled="uploading" class="mt-3 rounded-lg border border-[#d8dfea] bg-white px-4 py-2.5 text-[12px] font-medium shadow-sm hover:bg-[#f5f7fb] disabled:opacity-60" data-test="pick-photo">
                            <span x-show="! uploading">Choose proof photo</span>
                            <span x-show="uploading" x-cloak>Uploading… <span x-text="progress"></span>%</span>
                        </button>
                    </div>
                @endif

                @error('photo')
                    <p class="mt-2 text-[11px] text-[#dc2626]" data-test="photo-error">{{ $message }}</p>
                @enderror

                @if ($rejectedPhoto && ! $photo)
                    <div class="mt-4 rounded-lg border border-[#fecaca] bg-[#fef2f2] p-4" data-test="photo-rejected">
                        <div class="text-[12px] font-semibold">{{ $rejectedPhoto['name'] }} • {{ $rejectedPhoto['size'] }}</div>
                        <p class="mt-2 text-[11px] text-[#dc2626]">{{ $rejectedPhoto['message'] }}</p>
                        <button type="button" x-on:click="pick()" class="mt-3 inline-flex items-center gap-2 rounded-lg border border-[#d8dfea] bg-white px-3.5 py-2.5 text-[12px] font-medium hover:bg-[#f5f7fb]">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 11a8 8 0 0 0-14.9-3M4 4v4h4M4 13a8 8 0 0 0 14.9 3M20 20v-4h-4"/></svg>
                            Try again / choose another photo
                        </button>
                    </div>
                @endif

                <p class="mt-4 text-[11px] text-[#8791a4]">JPG or PNG • Max 10 MB per photo.</p>
            </div>
        </section>

        {{-- Summary and actions --}}
        <aside class="space-y-4">
            <x-technician.task-summary :report="$report" />

            @if ($attempted && $hasErrors)
                <div class="flex gap-3 rounded-lg border border-[#fecaca] bg-[#fef2f2] p-4" role="alert" data-test="completion-blocked">
                    <svg class="size-5 shrink-0 text-[#dc2626]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5v.5"/></svg>
                    <div>
                        <div class="text-[13px] font-semibold text-[#dc2626]">The task cannot be completed yet</div>
                        <p class="mt-1 text-[12px] text-[#5b6b85]">Repair notes and a proof photo are required. The status stays In progress.</p>
                    </div>
                </div>
            @else
                <div class="flex gap-3 rounded-lg border border-[#bfdbfe] bg-[#eff6ff] p-4">
                    <svg class="size-5 shrink-0 text-[#2563eb]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.5v.5"/></svg>
                    <div>
                        <div class="text-[13px] font-semibold text-[#2563eb]">Report not closed yet</div>
                        <p class="mt-1 text-[12px] leading-relaxed text-[#5b6b85]">The status becomes Repair completed. The resident confirms the repair result separately.</p>
                    </div>
                </div>
            @endif

            <button
                type="submit"
                @disabled($locked)
                wire:loading.attr="disabled"
                wire:target="complete,photo"
                class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#2563eb] px-6 py-3.5 text-[14px] font-semibold text-white transition hover:bg-[#1d4ed8] disabled:cursor-not-allowed disabled:bg-[#cbd5e1] disabled:text-[#5b6b85]"
                data-test="complete-task"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
                <span wire:loading.remove wire:target="complete">Complete task</span>
                <span wire:loading wire:target="complete">Saving…</span>
            </button>

            <a href="{{ route('technician.tasks.postpone', $report) }}" class="block w-full rounded-lg border border-[#d8dfea] bg-white px-6 py-3.5 text-center text-[14px] font-semibold text-[#192438] transition hover:bg-[#f5f7fb]" wire:navigate data-test="postpone-link">
                Postpone task
            </a>

            @if ($locked)
                <p class="text-[12px] text-[#dc2626]">Fill in the notes and upload a valid photo to continue.</p>
            @endif
        </aside>
    </form>
</div>
