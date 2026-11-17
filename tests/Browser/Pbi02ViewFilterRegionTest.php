<?php

namespace Tests\Browser;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi02ViewFilterRegionTest extends DuskTestCase
{
    public function testTcPbi02_001_SearchAndFilterRegionPositive(): void
    {
        $admin = User::where('email', 'admin@airin.id')->first();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/regions')
                ->type('search', 'Sukamaju')
                ->select('level', 'sub_district')
                ->press('Apply Filter')
                ->assertSee('CLD-01')
                ->assertSee('Sukamaju');
        });
    }

    public function testTcPbi02_002_SearchRegionNegativeNotFound(): void
    {
        $admin = User::where('email', 'admin@airin.id')->first();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/regions')
                ->type('search', 'ZZZ-999-TIDAK-ADA')
                ->press('Apply Filter')
                ->assertSee('No regions found matching your criteria.');
        });
    }
}
