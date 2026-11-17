<?php

namespace Tests\Browser;

use App\Models\Region;
use App\Models\Technician;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AddTechnicianTest extends DuskTestCase
{
    /**
     * PBI-09: Add Technician
     * TC.AddTechnician.001 - Positive: admin adds a technician with valid data.
     */
    public function test_t_c_add_technician_001(): void
    {
        Technician::where('email', 'budi.santoso@airin.test')->delete();
        User::where('email', 'budi.santoso@airin.test')->delete();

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
        $admin = User::factory()->create();
        $existingUser = User::firstOrCreate(
            ['email' => 'existing.user@airin.test'],
            [
                'name' => 'Existing User',
                'password' => bcrypt('password'),
            ]
        );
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
}
