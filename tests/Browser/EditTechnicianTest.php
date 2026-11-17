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

    public function test_admin_can_edit_technician_region_and_availability(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $semarang = Region::query()->where('name', 'Semarang')->firstOrFail();
        $bandung = Region::query()->where('name', 'Bandung')->firstOrFail();

        $technicianUser = User::factory()->create([
            'name' => 'Charlie Technician',
            'email' => 'charlie.technician@example.com',
            'role' => 'technician',
        ]);

        $technician = Technician::create([
            'user_id' => $technicianUser->id,
            'name' => $technicianUser->name,
            'email' => $technicianUser->email,
            'region_id' => $semarang->id,
            'availability' => 'available',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $technician, $bandung): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.edit', $technician)
                ->assertSee('Edit region & availability')
                ->assertValue('#technician-name', 'Charlie Technician')
                ->assertValue('#technician-email', 'charlie.technician@example.com')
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

    public function test_editing_province_resets_selected_city(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $semarang = Region::query()->where('name', 'Semarang')->firstOrFail();

        $technicianUser = User::factory()->create(['role' => 'technician']);
        $technician = Technician::create([
            'user_id' => $technicianUser->id,
            'name' => $technicianUser->name,
            'email' => $technicianUser->email,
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
                ->assertSelected('#technician-region', '');
        });
    }
}
