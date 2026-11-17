<?php

namespace Tests\Browser;

use App\Models\Region;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi03UpdateRegionTest extends DuskTestCase
{
    public function testTcPbi03_001_UpdateRegionPositive(): void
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
                ->assertSee('Data wilayah berhasil diperbarui.')
                ->assertSee('Wilayah Baru Updated');
        });

        $region->delete();
    }

    public function testTcPbi03_002_UpdateRegionNegativeDuplicateCode(): void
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
                ->assertSee('Kode wilayah sudah digunakan.');
        });

        $region->delete();
    }
}
