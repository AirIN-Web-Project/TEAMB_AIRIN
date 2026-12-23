<div class="space-y-6">
    <!-- Top Bar: Back Link & Breadcrumb Navigation -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('reports.verification') }}" 
               id="btn-back-to-queue"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-xs hover:bg-slate-50 hover:text-slate-900 transition">
                <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Back to Queue</span>
            </a>
            <div class="hidden sm:flex items-center gap-2 text-xs font-medium text-slate-400">
                <span>/</span>
                <span class="text-slate-600">Verification</span>
                <span>/</span>
                <span class="text-blue-600 font-semibold">{{ $report->ticket_number }}</span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                <span>Status: {{ $report->status instanceof \App\Enums\ReportStatus ? $report->status->label() : $report->status }}</span>
            </span>
            <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700 ring-1 ring-inset ring-blue-700/20">
                {{ $report->category->name ?? 'Category' }}
            </span>
        </div>

        @if ($report->canBeVerified())
            <a href="{{ route('officer.reports.show', $report) }}" id="btn-open-verification-actions" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700">
                <span>Accept or reject report</span>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg>
            </a>
        @endif
    </div>

    <!-- Main Title & Meta -->
    <div class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-mono font-semibold text-slate-500 uppercase tracking-wider">
                    <span>Ticket #{{ $report->ticket_number }}</span>
                    <span>·</span>
                    <span>{{ $report->created_at->format('d M Y, H:i') }} WIB</span>
                </div>
                <h1 class="text-2xl lg:text-3xl font-bold tracking-tight text-slate-900 mt-1">
                    {{ $report->title ?: \Illuminate\Support\Str::limit($report->description, 60) }}
                </h1>
                <p class="text-sm text-slate-600 mt-2 max-w-3xl leading-relaxed">
                    {{ $report->description ?: 'No detailed description provided by the reporter.' }}
                </p>
            </div>

            <!-- Priority & Target Tag -->
            <div class="flex flex-col sm:flex-row lg:flex-col gap-2 shrink-0">
                <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3 text-center sm:text-right lg:text-right min-w-[180px]">
                    <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Priority Level</div>
                    <div class="text-sm font-bold text-slate-800 mt-0.5">
                        {{ $report->priority ?: ($report->category->priority_level ?? 'Standard') }}
                    </div>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3 text-center sm:text-right lg:text-right min-w-[180px]">
                    <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Target Handling</div>
                    <div class="text-sm font-bold text-blue-600 mt-0.5">
                        {{ $report->category->target_handling_hours ?? 24 }} Hours
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2 Column Layout: Details & Media -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left 2 Cols: Evidence (Photo & Video) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- PBI #22: Photo Evidence Section -->
            <div class="rounded-2xl border border-slate-200/90 bg-white shadow-xs overflow-hidden" id="photo-evidence-card">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4 bg-slate-50/50">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">
                                Photo Evidence
                            </h2>
                            <p class="text-xs text-slate-400">Attached photo of the reported clean water issue (PBI #22)</p>
                        </div>
                    </div>
                    @if ($report->photo_path)
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Photo Attached</span>
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500">
                            No Photo
                        </span>
                    @endif
                </div>

                <div class="p-6">
                    @if ($report->photo_path)
                        <div class="relative group rounded-xl overflow-hidden border border-slate-200 bg-slate-900 shadow-inner max-h-[480px] flex items-center justify-center">
                            <img src="{{ asset($report->photo_path) }}" 
                                 alt="Photo evidence for {{ $report->ticket_number }}" 
                                 id="report-photo-image"
                                 class="w-full h-auto max-h-[480px] object-contain transition duration-300 group-hover:scale-[1.02] cursor-pointer"
                                 wire:click="openPhotoModal" />
                            
                            <div class="absolute inset-0 bg-slate-900/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center gap-3 pointer-events-none">
                                <button type="button" 
                                        wire:click="openPhotoModal"
                                        id="btn-enlarge-photo"
                                        class="pointer-events-auto inline-flex items-center gap-2 rounded-xl bg-white/95 px-4 py-2 text-xs font-bold text-slate-800 shadow-lg hover:bg-white transition cursor-pointer">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7" />
                                    </svg>
                                    <span>Enlarge Photo</span>
                                </button>
                            </div>
                        </div>
                        <p class="text-xs text-slate-400 mt-2 text-center">
                            Click image or button to view full-resolution photo before making a verification decision.
                        </p>
                    @else
                        <div class="flex flex-col items-center justify-center py-12 px-4 rounded-xl border border-dashed border-slate-200 bg-slate-50/50 text-center" id="no-photo-placeholder">
                            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400 mb-3">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <p class="text-sm font-semibold text-slate-700">No photo evidence attached</p>
                            <p class="text-xs text-slate-400 mt-1">The resident did not upload a photo for this report.</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- PBI #51: Video Evidence Player Section -->
            <div class="rounded-2xl border border-slate-200/90 bg-white shadow-xs overflow-hidden" id="video-evidence-card">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4 bg-slate-50/50">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">
                                Video Evidence Player
                            </h2>
                            <p class="text-xs text-slate-400">Play real-time video evidence to inspect current condition (PBI #51)</p>
                        </div>
                    </div>
                    @if ($report->video_path)
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Video Available</span>
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500">
                            No Video
                        </span>
                    @endif
                </div>

                <div class="p-6">
                    @if ($report->video_path)
                        <div class="rounded-xl overflow-hidden bg-black border border-slate-800 shadow-md">
                            <video id="report-video-player"
                                   controls
                                   preload="metadata"
                                   playsinline
                                   class="w-full aspect-video bg-black focus:outline-hidden">
                                <source src="{{ asset($report->video_path) }}" type="video/mp4">
                                Your browser does not support the video tag.
                            </video>
                        </div>
                        <div class="flex items-center justify-between text-xs text-slate-500 mt-3 px-1">
                            <span class="flex items-center gap-1.5">
                                <svg class="h-4 w-4 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Real-time recorded footage from reporter device</span>
                            </span>
                            <span class="font-mono text-slate-400">Controls: Play / Pause / Seek</span>
                        </div>
                    @else
                        <div class="flex flex-col items-center justify-center py-12 px-4 rounded-xl border border-dashed border-slate-200 bg-slate-50/50 text-center" id="no-video-placeholder">
                            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400 mb-3">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <p class="text-sm font-semibold text-slate-700">No video evidence attached</p>
                            <p class="text-xs text-slate-400 mt-1">The resident did not record or attach a video for this report.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Right Col: Information & Decision Checklist -->
        <div class="space-y-6">
            <!-- Location & Region Details Card -->
            <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2">
                    <svg class="h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Location Information</span>
                </h3>

                <div class="mt-4 space-y-3.5 text-sm">
                    <div>
                        <div class="text-xs font-semibold text-slate-400">Assigned Region</div>
                        <div class="font-semibold text-slate-800 mt-0.5" id="detail-region-name">
                            {{ $report->region->name ?? 'Unknown Region' }}
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-semibold text-slate-400">Subdistrict / District</div>
                        <div class="text-slate-700 mt-0.5">
                            {{ $report->region->subdistrict ?? '-' }}, {{ $report->region->district ?? '-' }}
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-semibold text-slate-400">City / Coverage Area</div>
                        <div class="text-slate-700 mt-0.5">
                            {{ $report->region->city ?? 'South Jakarta' }}
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-100">
                        <div class="text-xs font-semibold text-slate-400">Detailed Address</div>
                        <div class="font-medium text-slate-900 mt-1 leading-snug" id="detail-detailed-address">
                            {{ $report->detailed_address ?: $report->address }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reporter Information Card -->
            <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2">
                    <svg class="h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span>Reporter Information</span>
                </h3>

                <div class="mt-4 space-y-3.5 text-sm">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 font-bold text-blue-700 text-xs">
                            {{ strtoupper(substr($report->reporter_name ?: ($report->resident?->name ?? 'Resident'), 0, 2)) }}
                        </div>
                        <div>
                            <div class="font-bold text-slate-900" id="detail-reporter-name">
                                {{ $report->reporter_name ?: ($report->resident?->name ?? 'Resident') }}
                            </div>
                            <div class="text-xs text-slate-400">Resident / Customer</div>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-100">
                        <div class="text-xs font-semibold text-slate-400">Contact Number</div>
                        <div class="font-mono text-slate-800 mt-0.5" id="detail-reporter-phone">
                            {{ $report->reporter_phone ?: ($report->resident?->phone ?: 'No phone provided') }}
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-semibold text-slate-400">Date Received</div>
                        <div class="text-slate-800 mt-0.5">
                            {{ $report->created_at->format('d F Y, H:i') }} WIB
                        </div>
                    </div>
                </div>
            </div>

            <!-- Verification Decision Guidelines -->
            <div class="rounded-2xl border border-blue-100 bg-blue-50/60 p-5 shadow-xs">
                <h3 class="text-sm font-bold text-blue-900 flex items-center gap-2">
                    <svg class="h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Verification Checklist</span>
                </h3>
                <p class="text-xs text-blue-700 mt-2 leading-relaxed">
                    As an officer verifying this report, make sure to:
                </p>
                <ul class="text-xs text-blue-800/90 mt-2 space-y-1.5 list-disc pl-4">
                    <li>Verify whether address and region match operational boundaries.</li>
                    <li>Inspect the <strong>Photo Evidence</strong> to confirm physical issue condition (PBI #22).</li>
                    <li>Play the <strong>Video Evidence</strong> to examine water flow / pipe pressure dynamics (PBI #51).</li>
                    <li>Ensure category aligns with reported issue before proceeding to handling.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- PBI #22 Photo Lightbox Modal -->
    @if ($showPhotoModal && $report->photo_path)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-sm"
             id="photo-lightbox-modal"
             x-transition>
            <div class="relative max-w-4xl w-full bg-white rounded-2xl shadow-2xl overflow-hidden border border-slate-700">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50">
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-bold text-slate-900">
                            Photo Evidence — {{ $report->ticket_number }}
                        </h3>
                        <span class="text-xs text-slate-500 font-normal">({{ $report->title }})</span>
                    </div>
                    <button type="button" 
                            wire:click="closePhotoModal"
                            id="btn-close-photo-modal"
                            class="rounded-lg p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-200/60 transition cursor-pointer">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-4 bg-slate-950 flex items-center justify-center min-h-[360px] max-h-[75vh]">
                    <img src="{{ asset($report->photo_path) }}" 
                         alt="Full size evidence for {{ $report->ticket_number }}" 
                         id="photo-modal-image"
                         class="max-w-full max-h-[70vh] object-contain rounded-lg" />
                </div>

                <div class="flex items-center justify-between px-6 py-3.5 bg-slate-50 border-t border-slate-100 text-xs text-slate-500">
                    <span>{{ $report->detailed_address }}</span>
                    <button type="button" 
                            wire:click="closePhotoModal"
                            class="font-semibold text-blue-600 hover:text-blue-800 transition cursor-pointer">
                        Close Preview
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
