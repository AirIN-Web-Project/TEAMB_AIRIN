<?php

namespace Tests\Browser;

use App\Models\Region;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi04DeleteRegionTest extends DuskTestCase
{
    public function testTcPbi04_001_DeleteUnusedRegionPositive(): void
    {
        $admin = User::where('email', 'admin@airin.id')->first();
        Region::where('code', 'ZZZ-DEL')->delete();
        $unusedRegion = Region::create([
            'parent_id' => null,
            'code' => 'ZZZ-DEL',
            'name' => 'Wilayah Siap Hapus',
            'level' => 'district',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $unusedRegion) {
            $browser->loginAs($admin)
                ->visit('/admin/regions?search=ZZZ-DEL')
                ->waitForText('Wilayah Siap Hapus')
                ->press('Delete')
                ->whenAvailable('#confirmDeleteModal', function (Browser $modal) {
                    $modal->assertSee('Delete region Wilayah Siap Hapus?')
                        ->press('Yes, delete region');
                })
                ->waitForLocation('/admin/regions')
                ->assertSee('Wilayah Wilayah Siap Hapus berhasil dihapus.');
        });
    }

    public function testTcPbi04_002_DeleteUsedRegionNegativeBlocked(): void
    {
        $admin = User::where('email', 'admin@airin.id')->first();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/regions?search=CLD')
                ->waitForText('Cilodong')
                ->press('Delete')
                ->whenAvailable('#lockedDeleteModal', function (Browser $modal) {
                    $modal->assertSee('Cilodong cannot be deleted')
                        ->press('Understood');
                })
                ->assertSee('Cilodong');
        });
    }
}
