<div class="space-y-6">
    <!-- Top Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('officer.assignments.index') }}"
               id="btn-back-to-assignments"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-xs hover:bg-slate-50 hover:text-slate-900 transition">
                <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Back to Assignments</span>
            </a>
            <div class="hidden sm:flex items-center gap-2 text-xs font-medium text-slate-400">
                <span>/</span>
                <span class="text-slate-600">Technician Assignments</span>
                <span>/</span>
                <span class="text-blue-600 font-semibold">{{ $report->ticket_number }}</span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700 ring-1 ring-inset ring-blue-700/20">
                Region: {{ $report->region->name ?? 'Unknown' }}
            </span>
            <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 capitalize">
                Status: {{ $report->status instanceof \App\Enums\ReportStatus ? $report->status->label() : $report->status }}
            </span>
        </div>
    </div>

    @if (session()->has('success'))
        <div id="assignment-success-alert" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center gap-2">
            <svg class="h-5 w-5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div id="assignment-error-alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Report Summary -->
    <div class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-mono font-semibold text-slate-500 uppercase tracking-wider">
                    <span>Ticket #{{ $report->ticket_number }}</span>
                    <span>·</span>
                    <span>{{ $report->category->name ?? 'Category' }}</span>
                </div>
                <h1 class="text-xl lg:text-2xl font-bold tracking-tight text-slate-900 mt-1">
                    {{ $report->title ?: \Illuminate\Support\Str::limit($report->description, 80) }}
                </h1>
                <p class="text-sm text-slate-600 mt-2 max-w-3xl leading-relaxed">
                    {{ $report->description }}
                </p>
                <div class="mt-3 text-xs text-slate-500">
                    <span class="font-semibold text-slate-700">Address:</span>
                    {{ $report->detailed_address ?: ($report->address ?: '-') }}
                </div>
            </div>

            <div class="flex flex-row lg:flex-col gap-3 shrink-0">
                <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3 min-w-[160px]">
                    <div class="text-[11px] font-semibold text-slate-400 uppercase">Priority</div>
                    <div class="text-sm font-bold text-slate-800 mt-0.5 capitalize">
                        {{ $report->priority ?: ($report->category->default_priority ?? 'medium') }}
                    </div>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3 min-w-[160px]">
                    <div class="text-[11px] font-semibold text-slate-400 uppercase">SLA Target</div>
                    <div class="text-sm font-bold text-blue-600 mt-0.5">
                        {{ $report->category->target_hours ?? $report->category->target_handling_hours ?? 24 }} Hours
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left 2 Cols: PBI 25 Regional Technicians List -->
        <div class="lg:col-span-2 space-y-6">
            <div class="rounded-2xl border border-slate-200/90 bg-white shadow-xs overflow-hidden" id="regional-technicians-card">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 px-6 py-4 gap-3 bg-slate-50/50">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">
                            Technicians in {{ $report->region->name ?? 'Report Region' }}
                        </h2>
                        <p class="text-xs text-slate-500">
                            Only available technicians below their active task limit can be assigned.
                        </p>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox"
                               wire:model.live="onlyAvailable"
                               id="toggle-only-available"
                               class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Available only</span>
                    </label>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($technicians as $tech)
                        @php
                            $activeCount = $tech->activeTasksCount();
                            $maxTasks = $tech->maxActiveTasks();
                            $atLimit = $activeCount >= $maxTasks;
                            $available = $tech->isAvailableForAssignment();
                            $isCurrent = $activeAssignment && $activeAssignment->technician_id === $tech->id;
                            $canSelect = $available && ! $atLimit && ! $isCurrent;
                            $isSelected = $activeAssignment
                                ? $replacementTechnicianId === $tech->id
                                : $selectedTechnicianId === $tech->id;
                        @endphp
                        <div class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 {{ $isSelected ? 'bg-blue-50/70' : 'hover:bg-slate-50/60' }} transition"
                             id="technician-card-{{ $tech->id }}">
                            <div class="flex items-start gap-3.5">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full {{ $available ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-500' }} font-bold text-xs shrink-0">
                                    {{ strtoupper(substr($tech->name, 0, 2)) }}
                                </div>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-bold text-slate-900">{{ $tech->name }}</span>

                                        @if ($isCurrent)
                                            <span class="inline-flex items-center rounded-full bg-purple-50 px-2 py-0.5 text-[11px] font-semibold text-purple-700 ring-1 ring-inset ring-purple-600/20">
                                                Currently Assigned
                                            </span>
                                        @endif

                                        @if ($available)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                Available
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                                <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                                Unavailable
                                            </span>
                                        @endif

                                        @if ($atLimit)
                                            <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-600/20"
                                                  id="limit-badge-{{ $tech->id }}">
                                                Task Limit Reached ({{ $activeCount }}/{{ $maxTasks }})
                                            </span>
                                        @endif
                                    </div>

                                    <div class="text-xs text-slate-500 mt-1">
                                        {{ $tech->email }} · Active tasks: <strong class="{{ $atLimit ? 'text-rose-600' : 'text-slate-700' }}">{{ $activeCount }} / {{ $maxTasks }}</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="shrink-0">
                                @if ($canSelect)
                                    <button type="button"
                                            wire:click="selectTechnician({{ $tech->id }})"
                                            id="select-tech-{{ $tech->id }}"
                                            class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-semibold transition cursor-pointer {{ $isSelected ? 'bg-blue-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                                        <span>{{ $isSelected ? 'Selected' : 'Select' }}</span>
                                    </button>
                                @else
                                    <button type="button"
                                            disabled
                                            id="select-tech-{{ $tech->id }}"
                                            class="inline-flex items-center rounded-xl border border-slate-200 bg-slate-100 px-4 py-2 text-xs font-semibold text-slate-400 cursor-not-allowed">
                                        @if ($isCurrent)
                                            Assigned
                                        @elseif ($atLimit)
                                            Task Limit Full
                                        @else
                                            Unavailable
                                        @endif
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-500 text-sm" id="no-technicians-found">
                            No available technicians found in {{ $report->region->name ?? 'this region' }}.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Assignment History -->
            @if ($report->assignments->isNotEmpty())
                <div class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs">
                    <h3 class="text-sm font-bold text-slate-900 mb-4">Assignment History</h3>
                    <div class="space-y-3">
                        @foreach ($report->assignments as $history)
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50/70 p-3.5 text-xs">
                                <div>
                                    <span class="font-bold text-slate-800">{{ $history->technician->name ?? 'Unknown' }}</span>
                                    <span class="text-slate-400 mx-1">·</span>
                                    <span class="capitalize font-semibold {{ $history->status === 'active' ? 'text-emerald-600' : 'text-slate-500' }}">
                                        {{ $history->status }}
                                    </span>
                                    @if ($history->replacement_reason)
                                        <div class="text-slate-500 mt-1">
                                            Replacement reason: <span class="italic">{{ $history->replacement_reason }}</span>
                                        </div>
                                    @endif
                                </div>
                                <div class="text-slate-500 sm:text-right">
                                    <div>Deadline: {{ $history->deadline->format('d M Y, H:i') }} WIB</div>
                                    <div class="text-[11px] text-slate-400">Assigned {{ $history->assigned_at->format('d M Y, H:i') }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Right Col: PBI 26 Assign Form OR PBI 27 Replace Form -->
        <div class="space-y-6">
            @if (! $activeAssignment)
                <!-- PBI 26: Assign Technician & Set Handling Deadline -->
                <div class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs" id="assign-technician-card">
                    <h3 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3">
                        Assign Technician
                    </h3>
                    <p class="text-xs text-slate-500 mt-2">
                        Select an available technician from the list and set the handling deadline.
                    </p>

                    <form wire:submit.prevent="assignTechnician" class="mt-4 space-y-4">
                        <div>
                            <label for="selectedTechnicianId" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Technician
                            </label>
                            <select id="selectedTechnicianId"
                                    wire:model="selectedTechnicianId"
                                    class="block w-full rounded-xl border border-slate-200 bg-white py-2.5 px-3 text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-hidden">
                                <option value="">-- Choose available technician --</option>
                                @foreach ($technicians as $tech)
                                    @if ($tech->canReceiveAssignment())
                                        <option value="{{ $tech->id }}">
                                            {{ $tech->name }} ({{ $tech->activeTasksCount() }}/{{ $tech->maxActiveTasks() }} tasks)
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                            @error('selectedTechnicianId')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="deadline" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Handling Deadline
                            </label>
                            <input type="datetime-local"
                                   id="deadline"
                                   wire:model="deadline"
                                   class="block w-full rounded-xl border border-slate-200 bg-white py-2.5 px-3 text-sm text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-hidden">
                            @error('deadline')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit"
                                id="btn-assign-technician"
                                class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-500/30 hover:bg-blue-700 transition cursor-pointer">
                            <span>Confirm Assignment</span>
                        </button>
                    </form>
                </div>
            @else
                <!-- PBI 27: Current Assignment & Replace Unavailable Technician -->
                <div class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs space-y-4" id="replace-technician-card">
                    <h3 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3">
                        Current Assignment
                    </h3>

                    @if ($isCurrentTechUnavailable)
                        <div id="unavailable-tech-warning" class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800">
                            <div class="font-bold">Technician Unavailable</div>
                            <p class="mt-1">
                                {{ $currentTechnician->name }} is currently marked as unavailable. Please replace them with an available technician in this region.
                            </p>
                        </div>
                    @endif

                    <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-4 space-y-2 text-xs">
                        <div>
                            <span class="text-slate-400 font-semibold">Assigned Technician:</span>
                            <div class="text-sm font-bold text-slate-900 mt-0.5" id="current-assigned-tech-name">
                                {{ $currentTechnician->name ?? '-' }}
                            </div>
                        </div>
                        <div>
                            <span class="text-slate-400 font-semibold">Handling Deadline:</span>
                            <div class="font-semibold text-slate-800 mt-0.5" id="current-assignment-deadline">
                                {{ $activeAssignment->deadline->format('d M Y, H:i') }} WIB
                            </div>
                        </div>
                    </div>

                    <form wire:submit.prevent="replaceTechnician" class="pt-2 border-t border-slate-100 space-y-4">
                        <h4 class="text-sm font-bold text-slate-900">Replace Technician</h4>

                        <div>
                            <label for="replacementTechnicianId" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Replacement Technician
                            </label>
                            <select id="replacementTechnicianId"
                                    wire:model="replacementTechnicianId"
                                    class="block w-full rounded-xl border border-slate-200 bg-white py-2.5 px-3 text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-hidden">
                                <option value="">-- Choose replacement technician --</option>
                                @foreach ($technicians as $tech)
                                    @if ($tech->canReceiveAssignment() && $tech->id !== $activeAssignment->technician_id)
                                        <option value="{{ $tech->id }}">
                                            {{ $tech->name }} ({{ $tech->activeTasksCount() }}/{{ $tech->maxActiveTasks() }} tasks)
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                            @error('replacementTechnicianId')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="replacementReason" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Replacement Reason
                            </label>
                            <textarea id="replacementReason"
                                      wire:model="replacementReason"
                                      rows="3"
                                      placeholder="e.g. Assigned technician is unavailable / on emergency leave"
                                      class="block w-full rounded-xl border border-slate-200 bg-white py-2 px-3 text-sm text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-hidden"></textarea>
                            @error('replacementReason')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="replacementDeadline" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Handling Deadline
                            </label>
                            <input type="datetime-local"
                                   id="replacementDeadline"
                                   wire:model="replacementDeadline"
                                   class="block w-full rounded-xl border border-slate-200 bg-white py-2.5 px-3 text-sm text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-hidden">
                            @error('replacementDeadline')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit"
                                id="btn-replace-technician"
                                class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-500/30 hover:bg-blue-700 transition cursor-pointer">
                            <span>Confirm Replacement</span>
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
