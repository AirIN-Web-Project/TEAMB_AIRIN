<?php

namespace Tests\Browser;

use App\Models\Region;
use App\Models\Technician;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TechnicianListTest extends DuskTestCase
{
    /**
     * PBI-10: Technician List (Manage Technicians)
     * TC.TechnicianList.001 - Positive: admin views the technician list.
     */
    public function test_t_c_technician_list_001(): void
    {
        $admin = User::factory()->create();
        $technician = Technician::with(['user', 'region'])->first() ?? Technician::factory()->create();

        $this->browse(function (Browser $browser) use ($admin, $technician): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.index')
                ->assertSee('Manage Technicians')
                ->assertSee('Technician Roster')
                ->assertSee($technician->name)
                ->assertSee($technician->email)
                ->assertSee($technician->region->name);
        });
    }

    /**
     * PBI-10: Technician List (Manage Technicians)
     * TC.TechnicianList.002 - Positive: filter by region.
     */
    public function test_t_c_technician_list_002(): void
    {
        $admin = User::factory()->create();
        $semarang = Region::query()->where('name', 'Semarang')->firstOrFail();
        $bandung = Region::query()->where('name', 'Bandung')->firstOrFail();

        $techSemarang = Technician::factory()->create([
            'region_id' => $semarang->id,
        ]);

        $techBandung = Technician::factory()->create([
            'region_id' => $bandung->id,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $semarang, $techSemarang, $techBandung): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.index')
                ->select('#filter-region', (string) $semarang->id)
                ->press('Apply Filters')
                ->waitForText($techSemarang->name)
                ->assertSee($techSemarang->name)
                ->assertDontSee($techBandung->name);
        });
    }

    /**
     * PBI-10: Technician List (Manage Technicians)
     * TC.TechnicianList.003 - Positive: filter by account status.
     */
    public function test_t_c_technician_list_003(): void
    {
        $admin = User::factory()->create();

        $activeTech = Technician::factory()->create([
            'is_active' => true,
        ]);

        $inactiveUser = User::factory()->create(['is_active' => false]);
        $inactiveTech = Technician::factory()->inactive()->create([
            'user_id' => $inactiveUser->id,
            'name' => $inactiveUser->name,
            'email' => $inactiveUser->email,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $activeTech, $inactiveTech): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.index')
                ->select('#filter-status', 'inactive')
                ->press('Apply Filters')
                ->waitForText($inactiveTech->name)
                ->assertSee($inactiveTech->name)
                ->assertDontSee($activeTech->name);
        });
    }

    /**
     * PBI-10: Technician List (Manage Technicians)
     * TC.TechnicianList.004 - Negative: filter with no results.
     */
    public function test_t_c_technician_list_004(): void
    {
        $admin = User::factory()->create();

        // Create or find a region with no technicians
        $emptyRegion = Region::firstOrCreate(
            ['name' => 'Kota Khusus Kosong'],
            ['province' => 'Jawa Tengah']
        );
        Technician::where('region_id', $emptyRegion->id)->delete();

        $this->browse(function (Browser $browser) use ($admin, $emptyRegion): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.index')
                ->select('#filter-region', (string) $emptyRegion->id)
                ->press('Apply Filters')
                ->waitForText('No technicians found.')
                ->assertSee('No technicians found.');
        });
    }
}
