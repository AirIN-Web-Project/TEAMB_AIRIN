<?php

namespace Tests\Browser;

use App\Models\Region;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi01CreateRegionTest extends DuskTestCase
{
    public function test_tc_pbi01_001_create_region_positive(): void
    {
        $admin = User::where('email', 'admin@airin.id')->firstOrFail();
        Region::where('code', 'DSK-DUSK')->delete();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/regions/create')
                ->assertSee('Add New Region')
                ->select('level', 'district')
                ->type('name', 'Dusk Test District')
                ->type('code', 'DSK-DUSK')
                ->press('Save Region')
                ->waitForLocation('/admin/regions')
                ->assertSee('Region added successfully.')
                ->assertSee('DSK-DUSK')
                ->assertSee('Dusk Test District');
        });

        Region::where('code', 'DSK-DUSK')->delete();
    }

    public function test_tc_pbi01_002_create_region_negative_duplicate_code(): void
    {
        $admin = User::where('email', 'admin@airin.id')->firstOrFail();
        Region::firstOrCreate(
            ['code' => 'DSK-DUP'],
            [
                'parent_id' => null,
                'name' => 'Existing Dusk District',
                'level' => 'district',
            ]
        );

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/regions/create')
                ->select('level', 'district')
                ->type('name', 'Duplicate Dusk District')
                ->type('code', 'DSK-DUP')
                ->press('Save Region')
                ->assertPathIs('/admin/regions/create')
                ->assertSee('This region code is already in use.');
        });

        Region::where('code', 'DSK-DUP')->delete();
    }
}
