<?php

namespace Tests\Browser;

use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DeactivateTechnicianTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * PBI-12: Deactivate Technician
     * TC.DeactivateTechnician.001 - Positive: deactivate after confirmation.
     */
    public function test_t_c_deactivate_technician_001(): void
    {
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
