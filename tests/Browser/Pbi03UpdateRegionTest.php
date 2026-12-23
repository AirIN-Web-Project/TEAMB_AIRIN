<?php

namespace Tests\Browser;

use App\Models\Region;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi03UpdateRegionTest extends DuskTestCase
{
    public function test_tc_pbi03_001_update_region_positive(): void
    {
        $admin = User::where('email', 'admin@airin.id')->first();
        $region = Region::create([
            'parent_id' => null,
            'code' => 'UPD-01',
            'name' => 'Wilayah Lama',
            'level' => 'district',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $region) {
            $browser->loginAs($admin)
                ->visit("/admin/regions/{$region->id}/edit")
                ->assertSee('Update Region Data')
                ->clear('name')
                ->type('name', 'Wilayah Baru Updated')
                ->press('Save Changes')
                ->waitForLocation('/admin/regions')
                ->assertSee('Region updated successfully.')
                ->assertSee('Wilayah Baru Updated');
        });

        $region->delete();
    }

    public function test_tc_pbi03_002_update_region_negative_duplicate_code(): void
    {
        $admin = User::where('email', 'admin@airin.id')->first();
        $region = Region::create([
            'parent_id' => null,
            'code' => 'UPD-02',
            'name' => 'Wilayah Uji Conflict',
            'level' => 'district',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $region) {
            $browser->loginAs($admin)
                ->visit("/admin/regions/{$region->id}/edit")
                ->clear('code')
                ->type('code', 'CLD') // Kode milik Cilodong
                ->press('Save Changes')
                ->assertPathIs("/admin/regions/{$region->id}/edit")
                ->assertSee('This region code is already in use.');
        });

        $region->delete();
    }
}
