<?php

use App\Models\Report;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Repair recorded successfully')] #[Layout('layouts.technician')] class extends Component {
    public Report $report;

    public function mount(Report $report): void
    {
        $this->authorize('viewRepairResult', $report);

        $this->report = $report->load(['region.parent', 'category', 'technician']);
    }

    /**
     * Size of the stored proof photo, e.g. "1,8 MB".
     */
    public function photoSize(): ?string
    {
        $path = $this->report->repair_photo_path;

        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        $bytes = Storage::disk('local')->size($path);

        return $bytes >= 1024 * 1024
            ? number_format($bytes / 1024 / 1024, 1).' MB'
            : number_format(max(1, $bytes / 1024)).' KB';
    }

    public function completedAtLabel(): string
    {
        return $this->report->completed_at
            ->timezone('Asia/Jakarta')
            ->format('j F Y • H:i').' WIB';
    }
}; ?>

@php
    $photoName = $report->repair_photo_name ?: basename((string) $report->repair_photo_path);
    $photoSize = $this->photoSize();
@endphp

<div>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-[28px] font-bold tracking-[-0.02em]">Repair recorded successfully</h1>
            <p class="mt-1 text-[13px] text-[#5b6b85]">The repair notes and proof photo have been saved to the report.</p>
        </div>
    </div>

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-[1fr_420px]">
        <div class="space-y-6">
            <section class="rounded-xl border border-[#bbf7d0] bg-[#ecfdf5] px-6 py-6 text-center" data-test="completed-banner">
                <span class="mx-auto grid size-16 place-items-center rounded-full bg-[#059669] text-white">
                    <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
                </span>
                <h2 class="mt-4 text-[22px] font-bold text-[#059669]">Your task is complete</h2>
                <p class="mt-3 text-[12px] text-[#5b6b85]">Recorded by {{ $report->technician?->name }}</p>
                <p class="mt-1 text-[12px] text-[#5b6b85]">{{ $this->completedAtLabel() }}</p>
            </section>

            <x-technician.task-summary :report="$report" :note="null" />

            <div class="flex gap-3 rounded-lg border border-[#bfdbfe] bg-[#eff6ff] p-4">
                <svg class="size-5 shrink-0 text-[#2563eb]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.5v.5"/></svg>
                <div>
                    <div class="text-[13px] font-semibold text-[#2563eb]">Awaiting resident confirmation</div>
                    <p class="mt-1 text-[12px] leading-relaxed text-[#5b6b85]">The current status is Repair completed, not Closed. The resident confirms the result separately.</p>
                </div>
            </div>

            <section class="rounded-xl border border-[#e8edf5] bg-white p-5 shadow-[0_1px_3px_rgba(17,24,43,0.04)]" data-test="saved-result">
                <h2 class="text-[17px] font-bold">Saved repair result</h2>

                <h3 class="mt-4 text-[12px] font-semibold">Repair notes</h3>
                <p class="mt-2 whitespace-pre-line text-[13px] leading-relaxed text-[#5b6b85]">{{ $report->repair_notes }}</p>

                <h3 class="mt-5 text-[12px] font-semibold">Repair proof photo</h3>
                <div class="mt-2 flex items-center gap-3 rounded-lg border border-[#e8edf5] p-3">
                    <span class="grid size-[60px] shrink-0 place-items-center rounded-md bg-[#eef1f6] text-[#5b6b85]">
                        <span class="flex flex-col items-center gap-1">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/></svg>
                            <span class="text-[9px] font-medium">{{ strtoupper(pathinfo($photoName, PATHINFO_EXTENSION)) }}</span>
                        </span>
                    </span>
                    <div class="min-w-0">
                        <div class="truncate text-[13px] font-semibold">{{ $photoName }}</div>
                        @if ($photoSize)
                            <div class="mt-0.5 text-[11px] text-[#8791a4]">{{ $photoSize }}</div>
                        @endif
                        <div class="mt-0.5 text-[11px] text-[#16a34a]">✓ Uploaded successfully</div>
                    </div>
                </div>

                <a href="{{ route('reports.repair-photo', $report) }}" target="_blank" rel="noopener" class="mt-3 inline-block text-[12px] font-semibold text-[#2563eb] hover:underline" data-test="view-photo">View photo</a>
            </section>
        </div>

        <aside class="rounded-xl border border-[#e8edf5] bg-white p-5 shadow-[0_1px_3px_rgba(17,24,43,0.04)]">
            <h2 class="text-[15px] font-bold">Next steps</h2>
            <a href="{{ route('technician.tasks.index') }}" class="mt-4 block w-full rounded-lg bg-[#2563eb] px-6 py-3.5 text-center text-[14px] font-semibold text-white transition hover:bg-[#1d4ed8]" wire:navigate>
                Back to my tasks
            </a>
        </aside>
    </div>
</div>
