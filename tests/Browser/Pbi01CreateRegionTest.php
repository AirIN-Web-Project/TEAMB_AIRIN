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
        $admin = User::where('email', 'admin@airin.id')->first();
        Region::where('code', 'DSK-DUSK')->delete();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/regions/create')
                ->assertSee('Add New Region')
                ->select('level', 'district')
                ->type('name', 'Kecamatan Dusk')
                ->type('code', 'DSK-DUSK')
                ->press('Save Region')
                ->waitForLocation('/admin/regions')
                ->assertSee('Wilayah berhasil ditambahkan.')
                ->assertSee('DSK-DUSK')
                ->assertSee('Kecamatan Dusk');
        });
    }

    public function test_tc_pbi01_002_create_region_negative_duplicate_code(): void
    {
        $admin = User::where('email', 'admin@airin.id')->first();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/regions/create')
                ->select('level', 'district')
                ->type('name', 'Kecamatan Duplikat')
                ->type('code', 'DSK-DUSK') // Kode sudah dipakai di test sebelumnya
                ->press('Save Region')
                ->assertPathIs('/admin/regions/create')
                ->assertSee('Kode wilayah sudah digunakan.');
        });

        Region::where('code', 'DSK-DUSK')->delete();
    }
}
