<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTechnicianRequest;
use App\Models\Region;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TechnicianController extends Controller
{
    public function create(): View
    {
        return view('pages.technicians.create', [
            'provinces' => Region::query()->whereNotNull('province')->distinct()->orderBy('province')->pluck('province'),
            'regions' => Region::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreTechnicianRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Str::random(48),
                'role' => 'technician',
            ]);

            Technician::create([
                'user_id' => $user->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'region_id' => $validated['region_id'],
                'is_active' => true,
                'is_available' => true,
            ]);
        });

        return redirect()
            ->route('technicians.index')
            ->with('success', 'Technician added successfully.');
    }
}
