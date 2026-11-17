@extends('layouts.admin')

@section('title', 'Add Technician')
@section('top-title', 'Add Technician')
@section('breadcrumb', 'Manage Technicians / Add Technician')

@section('content')
    <div class="mb-5">
        <p class="text-[9px] font-semibold uppercase tracking-wide text-blue-600">FEATURE 3 / ADMIN</p>
        <h2 class="mt-2 text-xl font-semibold tracking-tight">Add a technician</h2>
        <p class="mt-1 text-[11px] text-slate-500">Create a technician account and assign a service region.</p>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1.9fr)_minmax(260px,1fr)]">
        <form method="POST" action="{{ route('technicians.store') }}" novalidate class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            @csrf
            <div class="mb-5 flex items-center justify-between">
                <h3 class="text-sm font-semibold">Technician Details</h3>
                <span class="text-[9px] text-slate-500">* Required fields</span>
            </div>

            <div class="space-y-4">
                <div>
                    <label for="name" class="mb-1.5 block text-[10px] font-medium">Full Name *</label>
                    <input id="name" name="name" type="text" maxlength="100" value="{{ old('name') }}" required
                        @class([
                            'w-full rounded-md border px-2.5 py-2 text-[10px] outline-none focus:ring-2',
                            'border-red-500 focus:ring-red-100' => $errors->has('name'),
                            'border-slate-300 focus:border-blue-500 focus:ring-blue-100' => ! $errors->has('name'),
                        ])>
                    <p class="mt-1.5 text-[9px] text-slate-500">Use the technician's full name.</p>
                    @error('name')
                        <p class="mt-1 text-[9px] text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-[10px] font-medium">E-mail *</label>
                    <input id="email" name="email" type="email" maxlength="255" value="{{ old('email') }}" required
                        @class([
                            'w-full rounded-md border px-2.5 py-2 text-[10px] outline-none focus:ring-2',
                            'border-red-500 focus:ring-red-100' => $errors->has('email'),
                            'border-slate-300 focus:border-blue-500 focus:ring-blue-100' => ! $errors->has('email'),
                        ])>
                    @error('email')
                        <p class="mt-1 text-[9px] text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="province" class="mb-1.5 block text-[10px] font-medium">Province *</label>
                    <select id="province" name="province" required
                        @class([
                            'w-full rounded-md border bg-white px-2.5 py-2 text-[10px] outline-none focus:ring-2',
                            'border-red-500 focus:ring-red-100' => $errors->has('province'),
                            'border-slate-300 focus:border-blue-500 focus:ring-blue-100' => ! $errors->has('province'),
                        ])>
                        <option value="">Select a province</option>
                        @foreach ($provinces as $province)
                            <option value="{{ $province }}" @selected(old('province') === $province)>{{ $province }}</option>
                        @endforeach
                    </select>
                    @error('province')
                        <p class="mt-1 text-[9px] text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="region_id" class="mb-1.5 block text-[10px] font-medium">City / Regency *</label>
                    <select id="region_id" name="region_id" required disabled
                        @class([
                            'w-full rounded-md border bg-white px-2.5 py-2 text-[10px] outline-none focus:ring-2',
                            'border-red-500 focus:ring-red-100' => $errors->has('region_id'),
                            'border-slate-300 focus:border-blue-500 focus:ring-blue-100' => ! $errors->has('region_id'),
                        ])>
                        <option value="">Select a province first</option>
                        @foreach ($regions as $region)
                            <option value="{{ $region->id }}" data-province="{{ $region->province }}" @selected(old('region_id') == $region->id)>{{ $region->name }}</option>
                        @endforeach
                    </select>
                    @error('region_id')
                        <p class="mt-1 text-[9px] text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if ($errors->any())
                <p role="alert" class="mt-4 text-[9px] text-red-600">Review the highlighted fields before adding this technician.</p>
            @endif

            <div class="mt-5 flex justify-end gap-2">
                <a href="{{ route('admin.technicians.index') }}" class="rounded-md border border-slate-300 px-3 py-2 text-[10px] font-medium hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-md bg-blue-600 px-3 py-2 text-[10px] font-medium text-white hover:bg-blue-700">Add Technician</button>
            </div>
        </form>

        <aside class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h3 class="text-sm font-semibold">Account setup</h3>
            <p class="mt-4 text-[10px] leading-4 text-slate-500">The technician's e-mail must be unique. All required fields must be completed.</p>

            <div class="mt-4">
                <p class="text-[9px] text-slate-500">Account status on creation</p>
                <span class="mt-1 inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2 py-1 text-[9px] font-medium text-emerald-700">• Active</span>
            </div>
            <div class="mt-4">
                <p class="text-[9px] text-slate-500">Availability on creation</p>
                <span class="mt-1 inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2 py-1 text-[9px] font-medium text-emerald-700">• Available</span>
            </div>
            <p class="mt-4 text-[10px] leading-4 text-slate-500">You can change the assigned region and availability later.</p>
        </aside>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const provinceSelect = document.getElementById('province');
            const citySelect = document.getElementById('region_id');
            if (!provinceSelect || !citySelect) return;

            const updateCities = () => {
                const province = provinceSelect.value;
                let selectedCityIsVisible = false;

                for (const option of citySelect.options) {
                    if (!option.value) continue;
                    option.hidden = option.dataset.province !== province;
                    if (option.selected && !option.hidden) selectedCityIsVisible = true;
                }

                citySelect.disabled = province === '';
                if (!selectedCityIsVisible) citySelect.value = '';
                citySelect.options[0].textContent = province ? 'Select a city or regency' : 'Select a province first';
            };

            provinceSelect.addEventListener('change', updateCities);
            updateCities();
        })();
    </script>
@endpush