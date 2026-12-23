<?php

use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('My tasks')] #[Layout('layouts.technician')] class extends Component {
    /**
     * Get the repair tasks assigned to the signed-in technician.
     *
     * @return Collection<int, Report>
     */
    #[Computed]
    public function tasks(): Collection
    {
        $technicianId = auth()->user()->technician?->id;

        return Report::query()
            ->with(['region.parent', 'category'])
            ->where('technician_id', auth()->id())
            ->whereIn('status', [ReportStatus::Assigned->value, ReportStatus::InProgress->value, ReportStatus::Postponed->value, ReportStatus::Completed->value, ReportStatus::Closed->value])
            ->whereDoesntHave('tasks', fn ($query) => $query->where('technician_id', $technicianId)->where('status', '!=', 'cancelled'))
            ->latest()
            ->get();
    }
}; ?>

<div>
    @if ($this->tasks->isNotEmpty() || ! auth()->user()->technician)
    <h1 class="text-[28px] font-bold tracking-[-0.02em]">My tasks</h1>
    <p class="mt-1 text-[14px] text-[#5b6b85]">Repair tasks assigned to you.</p>

    <div class="mt-6 overflow-hidden rounded-xl border border-[#e8edf5] bg-white shadow-[0_1px_3px_rgba(17,24,43,0.04)]">
        @forelse ($this->tasks as $task)
            <div class="flex flex-wrap items-center gap-4 border-b border-[#eef2f7] px-5 py-4 last:border-b-0" wire:key="task-{{ $task->id }}">
                <div class="min-w-0 flex-1">
                    <div class="text-[11px] font-semibold text-[#2563eb]">{{ $task->ticket_number }}</div>
                    <div class="mt-1 text-[14px] font-semibold">{{ $task->title ?: $task->category?->name }}</div>
                    <div class="mt-0.5 text-[11px] text-[#8791a4]">
                        {{ collect([$task->region?->parent?->name, $task->region?->name, $task->locationAddress()])->filter()->implode(' / ') }}
                    </div>
                    @if ($task->postpone_reason && $task->status === \App\Enums\ReportStatus::Postponed)
                        <div class="mt-1 text-[11px] text-[#b45309]">Postponed because: {{ $task->postpone_reason }}</div>
                    @endif
                </div>

                <flux:badge size="sm" :color="$task->status->color()">{{ $task->status->label() }}</flux:badge>

                @can('complete', $task)
                    <a href="{{ route('technician.tasks.complete', $task) }}" class="rounded-lg bg-[#2563eb] px-4 py-2 text-[12px] font-semibold text-white hover:bg-[#1d4ed8]" wire:navigate data-test="complete-link">
                        Complete
                    </a>
                @endcan

                @can('viewRepairResult', $task)
                    <a href="{{ route('technician.tasks.completed', $task) }}" class="rounded-lg border border-[#d8dfea] px-4 py-2 text-[12px] font-semibold hover:bg-[#f5f7fb]" wire:navigate>
                        View result
                    </a>
                @endcan
            </div>
        @empty
            <p class="px-5 py-10 text-center text-[12px] text-[#8791a4]">No tasks have been assigned to you yet.</p>
        @endforelse
    </div>
    @endif
</div>
