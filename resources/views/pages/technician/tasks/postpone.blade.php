<?php

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Postpone task')] #[Layout('layouts.technician')] class extends Component {
    public Report $report;

    public string $reason = '';

    public function mount(Report $report): void
    {
        $this->authorize('postpone', $report);

        $this->report = $report->load(['region.parent', 'category', 'technician']);
    }

    /**
     * Send the task back to the office with the reason it cannot be finished yet (PBI-34).
     */
    public function postpone(): void
    {
        $this->authorize('postpone', $this->report);

        $validated = $this->validate();

        $postponed = DB::transaction(function () use ($validated) {
            $report = Report::lockForUpdate()->findOrFail($this->report->id);

            if (! auth()->user()->can('postpone', $report)) {
                return false;
            }

            $reason = trim($validated['reason']);

            $report->update([
                'postpone_reason' => $reason,
                'postponed_at' => now(),
                'status' => ReportStatus::Postponed->value,
            ]);

            $assignment = $report->activeAssignment()->first();
            $task = $assignment?->task()->first() ?? Task::query()
                ->where('report_id', $report->id)
                ->where('technician_id', auth()->user()->technician?->id)
                ->where('status', 'in_progress')
                ->latest('id')->first();

            $task?->update(['status' => 'postponed', 'postpone_reason' => $reason]);
            $assignment?->update(['status' => ReportAssignment::STATUS_POSTPONED]);

            $report->statusHistories()->create([
                'changed_by' => auth()->id(),
                'from_status' => ReportStatus::InProgress,
                'to_status' => ReportStatus::Postponed,
                'note' => Str::limit($reason, 250),
            ]);

            return true;
        });

        session()->flash('task-notice', $postponed
            ? ['type' => 'warning', 'text' => "Task {$this->report->ticket_number} was postponed and returned to the officer."]
            : ['type' => 'warning', 'text' => 'This task is no longer In progress, so it cannot be postponed.']);

        $this->redirectRoute('technician.tasks.index', navigate: true);
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:1000', 'not_regex:/^\s*$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'reason.required' => 'A postponement reason is required.',
            'reason.not_regex' => 'A postponement reason is required.',
            'reason.max' => 'The postponement reason may not exceed 1,000 characters.',
        ];
    }
}; ?>

<div>
    <a href="{{ route('technician.tasks.complete', $report) }}" class="inline-flex items-center gap-2 text-[12px] font-semibold text-[#2563eb] hover:underline" wire:navigate>
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
        Back to repair
    </a>

    <h1 class="mt-6 text-[26px] font-bold tracking-[-0.02em]">Postpone task</h1>
    <p class="mt-1 text-[13px] text-[#5b6b85]">Explain the obstacle so the officer can review and reassign the task.</p>

    <form wire:submit="postpone" class="mt-6 grid items-start gap-6 lg:grid-cols-[1fr_520px]" novalidate>
        <section class="rounded-xl border border-[#e8edf5] bg-white p-5 shadow-[0_1px_3px_rgba(17,24,43,0.04)]">
            <h2 class="text-[16px] font-bold">Postponement reason</h2>

            <label for="reason" class="mt-5 block text-[12px] font-semibold">Postponement reason *</label>
            <textarea
                id="reason"
                name="reason"
                wire:model="reason"
                rows="5"
                maxlength="1000"
                placeholder="E.g. materials not available yet, site access blocked..."
                @class([
                    'mt-2 block w-full resize-y rounded-lg border bg-white px-3 py-2.5 text-[13px] leading-relaxed outline-none transition placeholder:text-[#9aa4b5] focus:ring-2',
                    'border-[#dc2626] focus:ring-[#dc2626]/15' => $errors->has('reason'),
                    'border-[#d8dfea] focus:border-[#2563eb] focus:ring-[#2563eb]/15' => ! $errors->has('reason'),
                ])
                data-test="postpone-reason"
            ></textarea>
            @error('reason')
                <p class="mt-2 text-[11px] text-[#dc2626]" data-test="reason-error">{{ $message }}</p>
            @else
                <p class="mt-2 text-[11px] text-[#8791a4]">Required. A postponement cannot be sent without a reason.</p>
            @enderror
        </section>

        <aside class="space-y-4">
            <x-technician.task-summary :report="$report" heading="Task summary" />

            <div class="flex gap-3 rounded-lg border border-[#fde68a] bg-[#fffbeb] p-4">
                <svg class="size-5 shrink-0 text-[#d97706]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.5v.5"/></svg>
                <div>
                    <div class="text-[13px] font-semibold text-[#b45309]">Returned to the officer</div>
                    <p class="mt-1 text-[12px] leading-relaxed text-[#5b6b85]">Once sent, the task is Postponed. The officer receives this reason and reassigns the task. It is not recorded as a completed repair.</p>
                </div>
            </div>

            <div class="flex items-center justify-between rounded-lg border border-[#e8edf5] bg-white px-4 py-3.5">
                <span class="text-[12px] text-[#5b6b85]">Status after sending</span>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-[#fde68a] bg-[#fffbeb] px-2.5 py-1 text-[11px] font-medium text-[#b45309]">
                    <span class="size-1.5 rounded-full bg-current"></span>Postponed
                </span>
            </div>

            <button type="submit" wire:loading.attr="disabled" wire:target="postpone" class="w-full rounded-lg bg-[#2563eb] px-6 py-3.5 text-[14px] font-semibold text-white transition hover:bg-[#1d4ed8] disabled:opacity-60" data-test="submit-postpone">
                <span wire:loading.remove wire:target="postpone">Send postponement</span>
                <span wire:loading wire:target="postpone">Sending…</span>
            </button>

            <a href="{{ route('technician.tasks.complete', $report) }}" class="block w-full rounded-lg border border-[#d8dfea] bg-white px-6 py-3.5 text-center text-[14px] font-semibold text-[#192438] transition hover:bg-[#f5f7fb]" wire:navigate>
                Cancel, back to repair
            </a>
        </aside>
    </form>
</div>
