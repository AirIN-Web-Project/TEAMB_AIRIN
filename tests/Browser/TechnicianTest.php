<?php

namespace Tests\Browser;

use App\Models\Region;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TechnicianTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * PBI-09: Add Technician
     * TC.AddTechnician.001 - Positive: admin adds a technician with valid data.
     */
    public function test_t_c_add_technician_001(): void
    {
        // Admin role check will be set here once authorization gates/middleware are finalized
        $admin = User::factory()->create();
        $region = Region::query()->where('name', 'Semarang')->first() ?? Region::first();

        $this->browse(function (Browser $browser) use ($admin, $region): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.create')
                ->type('name', 'Budi Santoso')
                ->type('email', 'budi.santoso@airin.test')
                ->select('province', $region->province)
                ->waitUntilEnabled('#region_id')
                ->select('region_id', (string) $region->id)
                ->press('Add Technician')
                ->waitForRoute('technicians.index')
                ->assertSee('Technician added successfully.')
                ->assertSee('Budi Santoso')
                ->assertSee('budi.santoso@airin.test');
        });

        $this->assertDatabaseHas('technicians', [
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@airin.test',
            'region_id' => $region->id,
            'is_active' => true,
            'is_available' => true,
        ]);
    }

    /**
     * PBI-09: Add Technician
     * TC.AddTechnician.002 - Negative: add a technician with an already registered email.
     */
    public function test_t_c_add_technician_002(): void
    {
        // Admin role check will be set here once authorization gates/middleware are finalized
        $admin = User::factory()->create();
        $existingUser = User::factory()->create([
            'email' => 'existing.user@airin.test',
        ]);
        $region = Region::query()->where('name', 'Semarang')->first() ?? Region::first();

        $initialTechniciansCount = Technician::count();

        $this->browse(function (Browser $browser) use ($admin, $region, $existingUser): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.create')
                ->type('name', 'Duplikat Email')
                ->type('email', $existingUser->email)
                ->select('province', $region->province)
                ->waitUntilEnabled('#region_id')
                ->select('region_id', (string) $region->id)
                ->press('Add Technician')
                ->waitForText('This e-mail is already in use. Enter a different e-mail.')
                ->assertSee('This e-mail is already in use. Enter a different e-mail.')
                ->assertSee('Review the highlighted fields before adding this technician.');
        });

        $this->assertDatabaseCount('technicians', $initialTechniciansCount);
    }

    /**
     * PBI-09: Add Technician
     * TC.AddTechnician.003 - Negative: submit with empty required fields.
     */
    public function test_t_c_add_technician_003(): void
    {
        // Admin role check will be set here once authorization gates/middleware are finalized
        $admin = User::factory()->create();
        $initialTechniciansCount = Technician::count();

        $this->browse(function (Browser $browser) use ($admin): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.create')
                ->press('Add Technician')
                ->waitForText('Full name is required.')
                ->assertSee('Full name is required.')
                ->assertSee('E-mail is required.')
                ->assertSee('Select a province.')
                ->assertSee('Select an assigned region.')
                ->assertSee('Review the highlighted fields before adding this technician.');
        });

        $this->assertDatabaseCount('technicians', $initialTechniciansCount);
    }

    /**
     * PBI-10: Technician List (Manage Technicians)
     * TC.TechnicianList.001 - Positive: admin views the technician list.
     */
    public function test_t_c_technician_list_001(): void
    {
        // Admin role check will be set here once authorization gates/middleware are finalized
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
        // Admin role check will be set here once authorization gates/middleware are finalized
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
        // Admin role check will be set here once authorization gates/middleware are finalized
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
        // Admin role check will be set here once authorization gates/middleware are finalized
        $admin = User::factory()->create();
        $semarang = Region::query()->where('name', 'Semarang')->firstOrFail();

        // Only active technicians exist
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

    /**
     * PBI-11: Edit Technician
     * TC.EditTechnician.001 - Positive: change region and availability.
     */
    public function test_t_c_edit_technician_001(): void
    {
        // Admin role check will be set here once authorization gates/middleware are finalized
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
        // Admin role check will be set here once authorization gates/middleware are finalized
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
                // Changing province resets city to empty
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

    /**
     * PBI-12: Deactivate Technician
     * TC.DeactivateTechnician.001 - Positive: deactivate after confirmation.
     */
    public function test_t_c_deactivate_technician_001(): void
    {
        // Admin role check will be set here once authorization gates/middleware are finalized
        $admin = User::factory()->create();
        $technician = Technician::factory()->create([
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $technician): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.index')
                ->click('@deactivate-technician-'.$technician->id)
                ->waitForText('Deactivate this technician?')
                ->assertSee('will no longer be able to log in or be selected for new assignments.')
                ->assertSee('The account will be marked Inactive.')
                ->press('Deactivate Technician')
                ->waitForText('Technician deactivated successfully.')
                ->assertSee('Inactive');
        });

        $this->assertDatabaseHas('technicians', [
            'id' => $technician->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $technician->user_id,
            'is_active' => false,
        ]);
    }

    /**
     * PBI-12: Deactivate Technician
     * TC.DeactivateTechnician.002 - Negative: cancel deactivation.
     */
    public function test_t_c_deactivate_technician_002(): void
    {
        // Admin role check will be set here once authorization gates/middleware are finalized
        $admin = User::factory()->create();
        $technician = Technician::factory()->create([
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $technician): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.index')
                ->click('@deactivate-technician-'.$technician->id)
                ->waitForText('Deactivate this technician?')
                ->press('Cancel')
                ->waitUntilMissingText('Deactivate this technician?')
                ->assertSee('Active');
        });

        $this->assertDatabaseHas('technicians', [
            'id' => $technician->id,
            'is_active' => true,
        ]);
    }

    /**
     * PBI-12: Deactivate Technician
     * TC.DeactivateTechnician.003 - Negative: a deactivated technician cannot log in.
     */
    public function test_t_c_deactivate_technician_003(): void
    {
        $inactiveUser = User::factory()->create([
            'email' => 'inactive.tech@airin.test',
            'password' => bcrypt('password123'),
            'is_active' => false,
        ]);

        Technician::factory()->inactive()->create([
            'user_id' => $inactiveUser->id,
            'email' => $inactiveUser->email,
        ]);

        $this->browse(function (Browser $browser): void {
            $browser->logout()
                ->visitRoute('login')
                ->waitFor('input[name="email"]')
                ->type('email', 'inactive.tech@airin.test')
                ->type('password', 'password123')
                ->press('Log in')
                ->waitForText('These credentials do not match our records.')
                ->assertPathIs('/login')
                ->assertSee('These credentials do not match our records.');
        });
    }
}
