@extends('layouts.admin')

@section('title', 'Edit Region')
@section('header_title', 'Edit Region')
@section('header_subtitle', 'Update regional data and maintain hierarchical consistency.')

@section('header_actions')
    <a href="{{ route('admin.regions.index') }}"
       class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
        Cancel
    </a>
    <button type="submit" form="editRegionForm"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-xs font-semibold text-white shadow-sm transition cursor-pointer">
        <span>&#10003;</span> Save Changes
    </button>
@endsection

@section('content')
    <div class="mb-5">
        <p class="text-[11px] font-bold tracking-wider text-[#2563EB] uppercase">FEATURE 1 / ADMIN</p>
        <h2 class="text-xl font-bold text-slate-900 mt-0.5">Update Region Data</h2>
        <p class="text-xs text-slate-500 mt-1">Changes are immediately reflected on disruption reports, assigned technicians, and public notices.</p>
    </div>

    @if ($isLocked)
        @php
            $lockReasons = [];
            if ($region->reports_count > 0) $lockReasons[] = $region->reports_count . ' report(s)';
            if ($region->children_count > 0) $lockReasons[] = $region->children_count . ' sub-region(s)';
            if ($region->users_count > 0) $lockReasons[] = $region->users_count . ' user(s)';
            if ($region->technicians_count > 0) $lockReasons[] = $region->technicians_count . ' technician(s)';
            $lockSummary = count($lockReasons) > 0 ? implode(', ', $lockReasons) : 'active system records';
        @endphp
        <div class="rounded-xl bg-blue-50/70 border border-blue-200/80 p-4 mb-6 flex items-start gap-3">
            <div class="w-6 h-6 rounded-full bg-blue-100 text-[#2563EB] flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">
                i
            </div>
            <div>
                <p class="text-xs font-bold text-blue-900">Level and parent region locked</p>
                <p class="text-xs text-blue-700 mt-0.5">
                    {{ $region->name }} is currently referenced by {{ $lockSummary }}. Name and code can be updated; level and parent remain locked so historical records remain consistent.
                </p>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-xl bg-red-50 border border-red-200 p-4 text-xs text-red-700">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 bg-white rounded-xl border border-slate-200/80 p-6 shadow-xs">
            <div class="flex items-center justify-between mb-5">
                <h3 class="text-sm font-bold text-slate-900">Region Information</h3>
                <span class="px-2.5 py-0.5 rounded-md bg-blue-50 text-[#2563EB] text-[11px] font-bold">{{ $region->code }}</span>
            </div>

            <form id="editRegionForm" action="{{ route('admin.regions.update', $region) }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Region Level <span class="text-red-500">*</span>
                        </label>
                        @if ($isLocked)
                            <div class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-600 flex items-center justify-between">
                                <span>{{ $region->level === 'district' ? 'District' : ($region->level === 'sub_district' ? 'Sub-district' : 'RT/RW') }}</span>
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                            </div>
                        @else
                            <select name="level" class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs text-slate-800 bg-white focus:border-[#2563EB] focus:outline-none">
                                <option value="district" @selected(old('level', $region->level) === 'district')>District</option>
                                <option value="sub_district" @selected(old('level', $region->level) === 'sub_district')>Sub-district</option>
                                <option value="neighborhood_unit" @selected(old('level', $region->level) === 'neighborhood_unit')>RT/RW</option>
                            </select>
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Parent Region <span class="text-red-500">*</span>
                        </label>
                        @if ($isLocked)
                            <div class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-600 flex items-center justify-between">
                                <span>{{ $region->parent ? $region->parent->name : '— (Top level)' }}</span>
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                            </div>
                        @else
                            <select name="parent_id" class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs text-slate-800 bg-white focus:border-[#2563EB] focus:outline-none">
                                <option value="">— (Top level)</option>
                                @foreach ($districts as $district)
                                    <option value="{{ $district->id }}" @selected(old('parent_id', $region->parent_id) == $district->id)>
                                        {{ $district->name }} (District)
                                    </option>
                                @endforeach
                                @foreach ($subDistricts as $sub)
                                    <option value="{{ $sub->id }}" @selected(old('parent_id', $region->parent_id) == $sub->id)>
                                        {{ $sub->name }} (Sub-district)
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                </div>

                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Region Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name', $region->name) }}" required
                           class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs text-slate-800 focus:border-[#2563EB] focus:outline-none">
                </div>

                <div>
                    <label for="code" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Region Code <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="code" name="code" value="{{ old('code', $region->code) }}" required
                           class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs text-slate-800 focus:border-[#2563EB] focus:outline-none">
                    <p class="text-[11px] text-slate-400 mt-1.5">Code must be unique. Child RT/RW codes will not be changed automatically.</p>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-xs font-semibold text-white shadow-sm transition cursor-pointer">
                        <span>&#10003;</span> Save Changes
                    </button>
                    <a href="{{ route('admin.regions.index') }}"
                       class="px-4 py-2.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                        Cancel
                    </a>
                </div>
            </form>
        </div>

        <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200/80 p-6 shadow-xs">
            <h3 class="text-sm font-bold text-slate-900 mb-4">Region Rules</h3>
            <ul class="space-y-3 text-xs text-slate-600">
                <li class="flex items-start gap-2.5">
                    <span class="w-4 h-4 rounded-full bg-blue-50 text-[#2563EB] flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">&#10003;</span>
                    <span>New name immediately appears across disruption reports, dashboard, and public recaps.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="w-4 h-4 rounded-full bg-blue-50 text-[#2563EB] flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">&#10003;</span>
                    <span>Level and parent region cannot be modified once a region is actively referenced in reports.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="w-4 h-4 rounded-full bg-blue-50 text-[#2563EB] flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">&#10003;</span>
                    <span>Region code must remain globally unique across all system regions.</span>
                </li>
            </ul>

            <div class="mt-6 rounded-xl bg-slate-50 border border-slate-200/70 p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">CREATED ON</p>
                <p class="text-xs font-bold text-slate-800 mt-1.5">
                    {{ $region->created_at ? $region->created_at->timezone('Asia/Jakarta')->format('d M Y • H:i') . ' WIB' : '-' }}
                </p>
            </div>
        </div>
    </div>
@endsection
