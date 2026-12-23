@extends('layouts.admin')

@section('title', 'Region Management')
@section('header_title', 'Manage Regions')
@section('header_subtitle', 'Manage districts, sub-districts, and RT/RW units used in disruption reports.')

@section('header_actions')
    <button type="button" onclick="document.getElementById('guideModal').classList.remove('hidden')"
            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer">
        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        Region Guide
    </button>
    <a href="{{ route('admin.regions.create') }}"
       class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-xs font-semibold text-white shadow-sm transition">
        <span>+</span> Add Region
    </a>
@endsection

@section('content')
    <div class="flex items-start justify-between mb-5">
        <div>
            <p class="text-[11px] font-bold tracking-wider text-[#2563EB] uppercase">FEATURE 1 / ADMIN</p>
            <h2 class="text-xl font-bold text-slate-900 mt-0.5">Service Region Data</h2>
            <p class="text-xs text-slate-500 mt-1">Regions are hierarchically structured: District &rarr; Sub-district &rarr; RT/RW. Reports, technicians, and announcements rely on this data.</p>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[#2563EB] border border-blue-100">
            {{ $regions->total() }} regions
        </span>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/80 p-5 mb-6 shadow-xs">
        <form action="{{ route('admin.regions.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-5">
                <label for="search" class="block text-xs font-semibold text-slate-700 mb-1.5">Search Region</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text" id="search" name="search" value="{{ request('search') }}"
                           placeholder="Search name or region code"
                           class="w-full rounded-lg border border-slate-200 pl-9 pr-3.5 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-[#2563EB] focus:outline-none">
                </div>
            </div>

            <div class="md:col-span-3">
                <label for="level" class="block text-xs font-semibold text-slate-700 mb-1.5">Region Level</label>
                <select id="level" name="level"
                        class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-800 bg-white focus:border-[#2563EB] focus:outline-none">
                    <option value="">All levels</option>
                    <option value="district" @selected(request('level') === 'district')>District</option>
                    <option value="sub_district" @selected(request('level') === 'sub_district')>Sub-district</option>
                    <option value="neighborhood_unit" @selected(request('level') === 'neighborhood_unit')>RT/RW</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="parent_id" class="block text-xs font-semibold text-slate-700 mb-1.5">Parent Region</label>
                <select id="parent_id" name="parent_id"
                        class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-800 bg-white focus:border-[#2563EB] focus:outline-none">
                    <option value="">All parent regions</option>
                    @foreach ($parentOptions as $parentOption)
                        <option value="{{ $parentOption->id }}" @selected(request('parent_id') == $parentOption->id)>
                            {{ $parentOption->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-xs font-semibold text-white transition cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    Apply Filter
                </button>
                <a href="{{ route('admin.regions.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-800 px-2">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">Region List</h3>
            <span class="text-[11px] text-slate-400">Sort: Region code (A-Z)</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-400 bg-slate-50/50">
                        <th class="py-3.5 px-6">CODE &amp; REGION NAME</th>
                        <th class="py-3.5 px-6">LEVEL</th>
                        <th class="py-3.5 px-6">PARENT REGION</th>
                        <th class="py-3.5 px-6">REPORTS</th>
                        <th class="py-3.5 px-6 text-right">ACTIONS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($regions as $region)
                        @php
                            $isUsed = $region->isUsed();
                            $childrenCount = (int) $region->children_count;
                            $reportsCount = (int) $region->reports_count;
                            $usersCount = (int) $region->users_count;
                            $techniciansCount = (int) $region->technicians_count;
                            $levelText = $region->level_label;
                            $usageReasons = [];
                            if ($childrenCount > 0) {
                                $usageReasons[] = $childrenCount . ' sub-region(s)';
                            }
                            if ($reportsCount > 0) {
                                $usageReasons[] = $reportsCount . ' report(s)';
                            }
                            if ($usersCount > 0) {
                                $usageReasons[] = $usersCount . ' user(s)';
                            }
                            if ($techniciansCount > 0) {
                                $usageReasons[] = $techniciansCount . ' technician(s)';
                            }
                            $deletePayload = [
                                'id' => $region->id,
                                'code' => $region->code ?? '—',
                                'name' => $region->name,
                                'level_text' => $levelText,
                                'parent_text' => $region->parent ? 'in ' . $region->parent->name : 'in Top level',
                                'is_used' => $isUsed,
                                'usage_summary' => count($usageReasons) > 0 ? implode(', ', $usageReasons) : 'active system records',
                                'edit_url' => route('admin.regions.edit', $region),
                                'delete_url' => route('admin.regions.destroy', $region),
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-4 px-6">
                                <p class="font-bold text-slate-900">{{ $region->code ?? '—' }}</p>
                                <p class="text-slate-500 mt-0.5">{{ $region->name }}</p>
                            </td>
                            <td class="py-4 px-6">
                                @if ($region->level === 'district')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 text-[#2563EB]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB]"></span> District
                                    </span>
                                @elseif ($region->level === 'sub_district')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-purple-50 text-purple-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-purple-600"></span> Sub-district
                                    </span>
                                @elseif ($region->level === 'neighborhood_unit')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-cyan-50 text-cyan-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-cyan-600"></span> RT/RW
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> {{ $levelText }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6">
                                @if ($region->parent)
                                    <p class="font-semibold text-slate-800">{{ $region->parent->name }}</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">
                                        {{ $region->parent->level === 'district' ? 'District' : 'Sub-district' }}
                                        @if ($region->parent->parent)
                                            &bull; {{ $region->parent->parent->name }}
                                        @endif
                                    </p>
                                @else
                                    <p class="font-medium text-slate-400">&mdash;</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Top level</p>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-slate-600 font-medium">
                                {{ $reportsCount }} reports
                            </td>
                            <td class="py-4 px-6 text-right space-x-3">
                                <a href="{{ route('admin.regions.edit', $region) }}"
                                   class="font-semibold text-[#2563EB] hover:text-blue-800">
                                    Edit
                                </a>
                                <button type="button"
                                        onclick='handleDeleteClick(@json($deletePayload))'
                                        class="font-semibold text-red-500 hover:text-red-700 cursor-pointer">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 px-6 text-center text-slate-400">
                                No regions found matching your criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-3.5 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
            <div>
                Showing {{ $regions->firstItem() ?? 0 }}-{{ $regions->lastItem() ?? 0 }} of {{ $regions->total() }} regions
            </div>
            <div>
                {{ $regions->links() }}
            </div>
        </div>
    </div>

    <div id="lockedDeleteModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl relative">
            <button type="button" onclick="closeModals()" class="absolute top-5 right-5 text-slate-400 hover:text-slate-600 text-lg">&times;</button>

            <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-500 mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>

            <h3 id="lockedTitle" class="text-base font-bold text-slate-900">Region cannot be deleted</h3>
            <p id="lockedDesc" class="text-xs text-slate-500 mt-1.5 leading-relaxed"></p>

            <div class="mt-4 rounded-xl bg-slate-50 border border-slate-200/80 p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#2563EB]">SELECTED REGION</p>
                <p id="lockedCode" class="text-sm font-bold text-slate-900 mt-1"></p>
                <p id="lockedSub" class="text-xs text-slate-500 mt-0.5"></p>
                <span id="lockedBadge" class="inline-flex items-center gap-1.5 mt-2.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-100/80 text-amber-700"></span>
            </div>

            <p class="text-[11px] text-slate-400 mt-4">
                If the region name or code has a typo, please update the information via Edit Region.
            </p>

            <div class="mt-5 flex items-center justify-end gap-2.5">
                <a id="lockedEditLink" href="#"
                   class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Edit Region
                </a>
                <button type="button" onclick="closeModals()"
                        class="px-4 py-2 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-xs font-semibold text-white cursor-pointer">
                    Understood
                </button>
            </div>
        </div>
    </div>

    <div id="confirmDeleteModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl relative">
            <button type="button" onclick="closeModals()" class="absolute top-5 right-5 text-slate-400 hover:text-slate-600 text-lg">&times;</button>

            <div class="w-10 h-10 rounded-xl bg-red-50 border border-red-200 flex items-center justify-center text-red-500 mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>

            <h3 id="confirmTitle" class="text-base font-bold text-slate-900">Delete region?</h3>
            <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                This region is not currently used by any reports, technicians, or sub-regions and can be safely removed.
            </p>

            <div class="mt-4 rounded-xl bg-slate-50 border border-slate-200/80 p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">REGION TO BE DELETED</p>
                <p id="confirmCode" class="text-sm font-bold text-slate-900 mt-1"></p>
                <p id="confirmSub" class="text-xs text-slate-500 mt-0.5"></p>
            </div>

            <p class="text-[11px] text-slate-400 mt-4">
                This action cannot be undone. The region will no longer appear in report forms.
            </p>

            <form id="confirmDeleteForm" method="POST" class="mt-5 flex items-center justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button type="button" onclick="closeModals()"
                        class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-xs font-semibold text-white cursor-pointer">
                    Yes, delete region
                </button>
            </form>
        </div>
    </div>

    <div id="guideModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl relative">
            <button type="button" onclick="closeModals()" class="absolute top-5 right-5 text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            <h3 class="text-base font-bold text-slate-900">Hierarchical Region Guide</h3>
            <ul class="mt-3 space-y-2 text-xs text-slate-600 list-disc list-inside">
                <li><strong>District:</strong> Top-level administrative area (no parent).</li>
                <li><strong>Sub-district:</strong> Must belong to a District.</li>
                <li><strong>RT/RW (Neighborhood Unit):</strong> Must belong to a Sub-district.</li>
                <li>Regions referenced by sub-regions, reports, users, or technicians cannot be deleted to preserve data integrity.</li>
            </ul>
            <div class="mt-5 text-right">
                <button type="button" onclick="closeModals()" class="px-4 py-2 rounded-lg bg-[#2563EB] text-xs font-semibold text-white cursor-pointer">
                    Got it
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function handleDeleteClick(region) {
        if (region.is_used) {
            document.getElementById('lockedTitle').textContent = `${region.name} cannot be deleted`;
            document.getElementById('lockedDesc').textContent =
                `This region is currently in use by ${region.usage_summary}. Regions in use are retained so report history and records remain consistent.`;
            document.getElementById('lockedCode').textContent = region.code;
            document.getElementById('lockedSub').textContent = `${region.name} • ${region.level_text} ${region.parent_text}`;
            document.getElementById('lockedBadge').textContent = `• In use: ${region.usage_summary}`;
            document.getElementById('lockedEditLink').href = region.edit_url;
            document.getElementById('lockedDeleteModal').classList.remove('hidden');
        } else {
            document.getElementById('confirmTitle').textContent = `Delete region ${region.name}?`;
            document.getElementById('confirmCode').textContent = region.code;
            document.getElementById('confirmSub').textContent = `${region.name} • ${region.level_text} ${region.parent_text}`;
            document.getElementById('confirmDeleteForm').action = region.delete_url;
            document.getElementById('confirmDeleteModal').classList.remove('hidden');
        }
    }

    function closeModals() {
        document.getElementById('lockedDeleteModal').classList.add('hidden');
        document.getElementById('confirmDeleteModal').classList.add('hidden');
        document.getElementById('guideModal').classList.add('hidden');
    }
</script>
@endpush
