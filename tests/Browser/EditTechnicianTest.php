<?php

namespace Tests\Browser;

use App\Models\Region;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class EditTechnicianTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * PBI-11: Edit Technician
     * TC.EditTechnician.001 - Positive: change region and availability.
     */
    public function test_t_c_edit_technician_001(): void
    {
        $admin = User::factory()->create();
        $semarang = Region::query()->where('name', 'Semarang')->firstOrFail();
        $bandung = Region::query()->where('name', 'Bandung')->firstOrFail();

        $technician = Technician::factory()->create([
            'region_id' => $semarang->id,
            'availability' => 'available',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $technician, $bandung): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.edit', $technician)
                ->assertSee('Edit region & availability')
                ->assertValue('#technician-name', $technician->user->name)
                ->assertValue('#technician-email', $technician->user->email)
                ->select('#technician-province', 'Jawa Barat')
                ->waitFor("#technician-region option[value=\"{$bandung->id}\"]")
                ->select('#technician-region', (string) $bandung->id)
                ->select('#technician-availability', 'unavailable')
                ->press('Save Changes')
                ->waitForRoute('technicians.index')
                ->waitForText('Technician details updated.')
                ->assertSee('Technician details updated.')
                ->assertSee('Unavailable');
        });

        $this->assertDatabaseHas('technicians', [
            'id' => $technician->id,
            'region_id' => $bandung->id,
            'availability' => 'unavailable',
        ]);
    }

    /**
     * PBI-11: Edit Technician
     * TC.EditTechnician.002 - Negative: save with an empty region.
     */
    public function test_t_c_edit_technician_002(): void
    {
        $admin = User::factory()->create();
        $semarang = Region::query()->where('name', 'Semarang')->firstOrFail();

        $technician = Technician::factory()->create([
            'region_id' => $semarang->id,
            'availability' => 'available',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $technician, $semarang): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.edit', $technician)
                ->select('#technician-province', 'Jawa Timur')
                ->waitUntilMissing("#technician-region option[value=\"{$semarang->id}\"]")
                ->waitUntil("document.querySelector('#technician-region').value === ''")
                ->press('Save Changes')
                ->waitForText('The region id field is required.')
                ->assertSee('The region id field is required.')
                ->assertPathIs(route('technicians.edit', $technician, false));
        });

        $this->assertDatabaseHas('technicians', [
            'id' => $technician->id,
            'region_id' => $semarang->id,
        ]);
    }
}
