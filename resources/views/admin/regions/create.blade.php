@extends('layouts.admin')

@section('title', 'Add Region')
@section('header_title', 'Add Region')
@section('header_subtitle', 'Create a new hierarchical region for clean water disruption reporting.')

@section('header_actions')
    <a href="{{ route('admin.regions.index') }}"
       class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
        Cancel
    </a>
    <button type="submit" form="createRegionForm"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-xs font-semibold text-white shadow-sm transition cursor-pointer">
        <span>&#10003;</span> Save Region
    </button>
@endsection

@section('content')
    <div class="mb-5">
        <p class="text-[11px] font-bold tracking-wider text-[#2563EB] uppercase">FEATURE 1 / ADMIN</p>
        <h2 class="text-xl font-bold text-slate-900 mt-0.5">Add New Region</h2>
        <p class="text-xs text-slate-500 mt-1">Choose the region level first, then determine its parent region.</p>
    </div>

    <div class="rounded-xl bg-blue-50/70 border border-blue-200/80 p-4 mb-6 flex items-start gap-3">
        <div class="w-6 h-6 rounded-full bg-blue-100 text-[#2563EB] flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">
            i
        </div>
        <div>
            <p class="text-xs font-bold text-blue-900">Regions are structured from the highest level</p>
            <p class="text-xs text-blue-700 mt-0.5">Create districts first, then sub-districts, then RT/RW. The parent region dropdown dynamically displays only regions exactly one level above the chosen level.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-xl bg-red-50 border border-red-200 p-4 text-xs text-red-700">
            <p class="font-bold mb-1">Please review the highlighted fields:</p>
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
                <span class="text-[11px] text-slate-400">New Region</span>
            </div>

            <form id="createRegionForm" action="{{ route('admin.regions.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="level" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Region Level <span class="text-red-500">*</span>
                        </label>
                        <select id="level" name="level" required
                                class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs text-slate-800 bg-white focus:border-[#2563EB] focus:outline-none">
                            <option value="district" @selected(old('level') === 'district')>District (Kecamatan)</option>
                            <option value="sub_district" @selected(old('level') === 'sub_district')>Sub-district (Kelurahan)</option>
                            <option value="neighborhood_unit" @selected(old('level', 'neighborhood_unit') === 'neighborhood_unit')>RT/RW (Neighborhood Unit)</option>
                        </select>
                    </div>

                    <div>
                        <label for="parent_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Parent Region <span id="parentRequiredMark" class="text-red-500">*</span>
                        </label>
                        <select id="parent_id" name="parent_id"
                                class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs text-slate-800 bg-white focus:border-[#2563EB] focus:outline-none">
                            <option value="">Select parent region</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Region Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required
                           placeholder="e.g. Sukamaju or RT 06/RW 04"
                           class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs text-slate-800 placeholder-slate-400 focus:border-[#2563EB] focus:outline-none">
                </div>

                <div>
                    <label for="code" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Region Code <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="code" name="code" value="{{ old('code') }}" required
                           placeholder="e.g. CLD, CLD-01, or CLD-01-0604"
                           class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs text-slate-800 placeholder-slate-400 focus:border-[#2563EB] focus:outline-none">
                    <p class="text-[11px] text-slate-400 mt-1.5">Code must be unique across all regions. Usually formatted with parent prefix (e.g. CLD-01-0604).</p>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-xs font-semibold text-white shadow-sm transition cursor-pointer">
                        <span>&#10003;</span> Save Region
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
                    <span>Districts do not have a parent region.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="w-4 h-4 rounded-full bg-blue-50 text-[#2563EB] flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">&#10003;</span>
                    <span>Sub-districts reside directly under a District, and RT/RW units reside under a Sub-district.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="w-4 h-4 rounded-full bg-blue-50 text-[#2563EB] flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">&#10003;</span>
                    <span>Region names cannot be duplicate under the same parent region.</span>
                </li>
            </ul>

            <div class="mt-6 rounded-xl bg-slate-50 border border-slate-200/70 p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">STRUCTURE AFTER SAVING</p>
                <p id="structurePreview" class="text-xs font-bold text-slate-800 mt-1.5">[Parent] &gt; [New Region]</p>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const districts = @json($districts->map(fn($d) => ['id' => $d->id, 'label' => "{$d->name} ({$d->code})", 'chain' => $d->name]));
    const subDistricts = @json($subDistricts->map(fn($s) => [
        'id' => $s->id,
        'label' => "{$s->name} (Kel. " . ($s->parent->name ?? '') . ")",
        'chain' => ($s->parent ? $s->parent->name . ' > ' : '') . $s->name
    ]));
    const oldParentId = "{{ old('parent_id') }}";

    const levelSelect = document.getElementById('level');
    const parentSelect = document.getElementById('parent_id');
    const nameInput = document.getElementById('name');
    const structurePreview = document.getElementById('structurePreview');

    function populateParents() {
        const level = levelSelect.value;
        parentSelect.innerHTML = '';

        if (level === 'district') {
            parentSelect.disabled = true;
            parentSelect.classList.add('bg-slate-50', 'text-slate-400');
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = '— (Top level - No parent)';
            parentSelect.appendChild(opt);
        } else {
            parentSelect.disabled = false;
            parentSelect.classList.remove('bg-slate-50', 'text-slate-400');
            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = 'Select parent region';
            parentSelect.appendChild(defaultOpt);

            const list = level === 'sub_district' ? districts : subDistricts;
            list.forEach(item => {
                const opt = document.createElement('option');
                opt.value = item.id;
                opt.textContent = item.label;
                opt.dataset.chain = item.chain;
                if (String(item.id) === String(oldParentId)) {
                    opt.selected = true;
                }
                parentSelect.appendChild(opt);
            });
        }
        updatePreview();
    }

    function updatePreview() {
        const level = levelSelect.value;
        const name = nameInput.value.trim() || '[New Region]';

        if (level === 'district') {
            structurePreview.textContent = name;
            return;
        }

        const selectedOpt = parentSelect.options[parentSelect.selectedIndex];
        const parentChain = selectedOpt && selectedOpt.dataset.chain ? selectedOpt.dataset.chain : '[Parent]';
        structurePreview.textContent = `${parentChain} > ${name}`;
    }

    levelSelect.addEventListener('change', populateParents);
    parentSelect.addEventListener('change', updatePreview);
    nameInput.addEventListener('input', updatePreview);

    populateParents();
</script>
@endpush
