<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegionController extends Controller
{
    // PBI-02: View and search/filter hierarchical regions
    public function index(Request $request)
    {
        $query = Region::with(['parent.parent'])
            ->withCount(['children', 'users', 'reports', 'technicians']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('level')) {
            $query->where('level', $request->level);
        }

        if ($request->filled('parent_id')) {
            $query->where('parent_id', $request->parent_id);
        }

        $regions = $query->orderBy('code')->paginate(10)->withQueryString();
        $parentOptions = Region::whereIn('level', ['district', 'sub_district'])
            ->orderBy('code')
            ->get();

        return view('admin.regions.index', compact('regions', 'parentOptions'));
    }

    // PBI-01: Show add region form
    public function create()
    {
        $districts = Region::where('level', 'district')->orderBy('code')->get();
        $subDistricts = Region::with('parent')->where('level', 'sub_district')->orderBy('code')->get();

        return view('admin.regions.create', compact('districts', 'subDistricts'));
    }

    // PBI-01: Store new hierarchical region
    public function store(Request $request)
    {
        $validated = $this->validateRegion($request);

        Region::create($validated);

        return redirect()
            ->route('admin.regions.index')
            ->with('success', 'Region added successfully.');
    }

    // PBI-03: Show edit region form
    public function edit(Region $region)
    {
        $region->load('parent')->loadCount(['children', 'users', 'reports', 'technicians']);
        $isLocked = $region->isUsed();

        $districts = Region::where('level', 'district')
            ->where('id', '!=', $region->id)
            ->orderBy('code')
            ->get();
        $subDistricts = Region::with('parent')
            ->where('level', 'sub_district')
            ->where('id', '!=', $region->id)
            ->orderBy('code')
            ->get();

        return view('admin.regions.edit', compact('region', 'isLocked', 'districts', 'subDistricts'));
    }

    // PBI-03: Update region data
    public function update(Request $request, Region $region)
    {
        $isLocked = $region->isUsed();

        if ($isLocked) {
            // Lock level & parent_id when already referenced (per mockup PG-01)
            $request->merge([
                'level' => $region->level,
                'parent_id' => $region->parent_id,
            ]);
        }

        $validated = $this->validateRegion($request, $region->id);

        $region->update($validated);

        return redirect()
            ->route('admin.regions.index')
            ->with('success', 'Region updated successfully.');
    }

    // PBI-04: Delete region (rejected if used by reports, children, technicians, or announcements)
    public function destroy(Region $region)
    {
        if ($region->isUsed()) {
            return redirect()
                ->route('admin.regions.index')
                ->with('error', "Region {$region->name} cannot be deleted because it is still in use or has sub-regions.");
        }

        $region->delete();

        return redirect()
            ->route('admin.regions.index')
            ->with('success', "Region {$region->name} deleted successfully.");
    }

    // Shared hierarchy & uniqueness validation
    private function validateRegion(Request $request, ?int $ignoreId = null): array
    {
        $parentId = $request->input('level') === 'district' ? null : $request->input('parent_id');
        $request->merge(['parent_id' => $parentId]);

        $validated = $request->validate([
            'level' => ['required', Rule::in(['district', 'sub_district', 'neighborhood_unit'])],
            'parent_id' => [
                Rule::requiredIf(fn () => in_array($request->level, ['sub_district', 'neighborhood_unit'])),
                'nullable',
                'exists:regions,id',
            ],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('regions', 'code')->ignore($ignoreId),
            ],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('regions', 'name')
                    ->where(fn ($query) => $query->where('parent_id', $parentId))
                    ->ignore($ignoreId),
            ],
        ], [
            'name.unique' => 'A region with this name already exists under the same parent region.',
            'code.unique' => 'This region code is already in use.',
            'parent_id.required' => 'A parent region is required for Sub-district or RT/RW levels.',
        ]);

        // Enforce strict hierarchy level matching
        if ($validated['parent_id']) {
            $parent = Region::findOrFail($validated['parent_id']);
            $expectedParentLevel = $validated['level'] === 'sub_district' ? 'district' : 'sub_district';

            if ($parent->level !== $expectedParentLevel) {
                abort(422, 'The selected parent region level does not match the required hierarchy.');
            }
        }

        return $validated;
    }
}
