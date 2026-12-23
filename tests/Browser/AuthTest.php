<?php

namespace Tests\Browser;

use App\Models\Region;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AuthTest extends DuskTestCase
{
    public function test_tc_auth001_login_positive(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@airin.id'],
            [
                'name' => 'Siti Nabila',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->assertSee('Sign In to Dashboard')
                ->type('email', 'admin@airin.id')
                ->type('password', 'password')
                ->press('Sign In to Dashboard')
                ->waitForLocation('/admin/regions')
                ->assertPathIs('/admin/regions')
                ->assertSee('Service Region Data');
        });
    }

    public function test_tc_auth002_login_negative(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/login')
                ->type('email', 'admin@airin.id')
                ->type('password', 'wrongpassword123')
                ->press('Sign In to Dashboard')
                ->assertPathIs('/login')
                ->assertSee('The email or password is incorrect.');
        });
    }

    public function test_tc_auth003_register_positive(): void
    {
        $region = Region::first();
        User::where('email', 'warga.dusk@airin.id')->delete();

        $this->browse(function (Browser $browser) use ($region) {
            $browser->visit('/register')
                ->assertSee('Create a Resident Account')
                ->type('name', 'Warga Dusk Test')
                ->type('email', 'warga.dusk@airin.id')
                ->type('phone', '081234567890')
                ->select('region_id', (string) $region->id)
                ->type('password', 'password123')
                ->type('password_confirmation', 'password123')
                ->press('Register Account')
                ->waitForLocation('/login')
                ->assertPathIs('/login')
                ->assertSee('Registration successful! Please sign in.');
        });

        User::where('email', 'warga.dusk@airin.id')->delete();
    }

    public function test_tc_auth004_register_negative_duplicate_email(): void
    {
        $region = Region::first();

        $this->browse(function (Browser $browser) use ($region) {
            $browser->visit('/register')
                ->type('name', 'Duplicate Admin')
                ->type('email', 'admin@airin.id')
                ->select('region_id', (string) $region->id)
                ->type('password', 'password123')
                ->type('password_confirmation', 'password123')
                ->press('Register Account')
                ->assertPathIs('/register')
                ->assertSee('The email has already been taken.');
        });
    }
}
