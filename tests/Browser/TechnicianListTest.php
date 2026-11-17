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
        $region = Region::query()->where('name', 'Semarang')->first() ?? Region::first();

        $user = User::factory()->create([
            'name' => 'Ahmad Teknisi',
            'email' => 'ahmad.teknisi@airin.test',
        ]);

        $technician = Technician::factory()->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'region_id' => $region->id,
            'availability' => 'available',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $technician, $region): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.index')
                ->assertSee('Manage Technicians')
                ->assertSee('Technician Roster')
                ->assertSee($technician->name)
                ->assertSee($technician->email)
                ->assertSee($region->name)
                ->assertSee('Active')
                ->assertSee('Available');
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
                ->assertSee($techSemarang->name)
                ->assertSee($techBandung->name)
                ->select('#filter-region', (string) $semarang->id)
                ->press('Apply Filters')
                ->waitUntilMissingText($techBandung->name)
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
                ->assertSee($activeTech->name)
                ->assertSee($inactiveTech->name)
                ->select('#filter-status', 'inactive')
                ->press('Apply Filters')
                ->waitUntilMissingText($activeTech->name)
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
        $semarang = Region::query()->where('name', 'Semarang')->firstOrFail();

        // Make sure inactive technicians do not exist in Semarang
        Technician::where('region_id', $semarang->id)->where('is_active', false)->delete();

        Technician::factory()->create([
            'region_id' => $semarang->id,
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.index')
                ->select('#filter-status', 'inactive')
                ->press('Apply Filters')
                ->waitForText('No technicians found.')
                ->assertSee('No technicians found.');
        });
    }
}
