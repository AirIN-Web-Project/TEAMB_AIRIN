<?php

namespace Tests\Browser;

use App\Models\Region;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DeactivateTechnicianTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_admin_can_deactivate_a_technician_and_the_technician_can_no_longer_log_in(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $region = Region::query()->where('name', 'Semarang')->firstOrFail();
        $technicianUser = User::factory()->create([
            'name' => 'Taylor Technician',
            'email' => 'taylor.technician@example.com',
        ]);
        $technician = Technician::create([
            'user_id' => $technicianUser->id,
            'name' => $technicianUser->name,
            'email' => $technicianUser->email,
            'region_id' => $region->id,
            'availability' => 'available',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser, Browser $loginBrowser) use ($admin, $technician): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.index')
                ->click('@deactivate-technician-'.$technician->id)
                ->waitForText('Deactivate this technician?')
                ->assertSee('Taylor Technician will no longer be able to log in or be selected for new assignments.')
                ->assertSee('Taylor Technician • Semarang, Jawa Tengah')
                ->assertSee('taylor.technician@example.com')
                ->assertSee('The account will be marked Inactive. Technician details and past report history will be retained.')
                ->press('Deactivate Technician')
                ->waitForText('Technician deactivated successfully.')
                ->assertSee('Inactive');

            $loginBrowser->visitRoute('login')
                ->type('email', 'taylor.technician@example.com')
                ->type('password', 'password')
                ->press('Log in')
                ->assertPathIs('/login')
                ->assertSee('These credentials do not match our records.');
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
}
