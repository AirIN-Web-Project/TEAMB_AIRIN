<?php

namespace Tests\Browser;

use App\Models\Region;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class FilterTechniciansTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_admin_can_filter_technicians_by_region(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $semarang = Region::query()->where('name', 'Semarang')->firstOrFail();
        $bandung = Region::query()->where('name', 'Bandung')->firstOrFail();

        $tech1User = User::factory()->create(['name' => 'Bambang Semarang', 'role' => 'technician']);
        Technician::create([
            'user_id' => $tech1User->id,
            'name' => $tech1User->name,
            'email' => $tech1User->email,
            'region_id' => $semarang->id,
            'availability' => 'available',
            'is_active' => true,
        ]);

        $tech2User = User::factory()->create(['name' => 'Asep Bandung', 'role' => 'technician']);
        Technician::create([
            'user_id' => $tech2User->id,
            'name' => $tech2User->name,
            'email' => $tech2User->email,
            'region_id' => $bandung->id,
            'availability' => 'available',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $semarang): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.index')
                ->assertSee('Bambang Semarang')
                ->assertSee('Asep Bandung')
                ->select('#filter-region', (string) $semarang->id)
                ->press('Apply Filters')
                ->waitUntilMissingText('Asep Bandung')
                ->assertSee('Bambang Semarang')
                ->assertDontSee('Asep Bandung');
        });
    }

    public function test_admin_can_filter_technicians_by_status_and_reset(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $semarang = Region::query()->where('name', 'Semarang')->firstOrFail();

        $activeUser = User::factory()->create(['name' => 'Active Technician', 'role' => 'technician', 'is_active' => true]);
        Technician::create([
            'user_id' => $activeUser->id,
            'name' => $activeUser->name,
            'email' => $activeUser->email,
            'region_id' => $semarang->id,
            'availability' => 'available',
            'is_active' => true,
        ]);

        $inactiveUser = User::factory()->create(['name' => 'Inactive Technician', 'role' => 'technician', 'is_active' => false]);
        Technician::create([
            'user_id' => $inactiveUser->id,
            'name' => $inactiveUser->name,
            'email' => $inactiveUser->email,
            'region_id' => $semarang->id,
            'availability' => 'unavailable',
            'is_active' => false,
        ]);

        $this->browse(function (Browser $browser) use ($admin): void {
            $browser->loginAs($admin)
                ->visitRoute('technicians.index')
                ->assertSee('Active Technician')
                ->assertSee('Inactive Technician')
                ->select('#filter-status', 'inactive')
                ->press('Apply Filters')
                ->waitUntilMissingText('Active Technician')
                ->assertSee('Inactive Technician')
                ->assertDontSee('Active Technician')
                ->press('Reset')
                ->waitForText('Active Technician')
                ->assertSee('Active Technician')
                ->assertSee('Inactive Technician');
        });
    }
}
