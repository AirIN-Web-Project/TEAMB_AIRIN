<?php

namespace Tests\Browser;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-06: View and Search Issue Categories (E2E, black-box).
 *
 * Preparation: run `php artisan migrate:fresh --seed --env=dusk.local` and `php artisan serve`.
 * Login: seeded admin (admin@airin.test) via loginAs().
 *
 * Test strategy (equivalence partitioning):
 * - TC.CategoryList.001 (positive): keyword that matches a category, typed in a different case ("PIPE")
 * - TC.CategoryList.002 (negative): keyword that matches no category (empty state)
 */
class ManageIssueCategoriesTest extends DuskTestCase
{
    public function test_search_category_by_name(): void
    {
        $admin = User::where('email', 'admin@airin.test')->first();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/issue-categories')
                ->assertSee('Manage Issue Categories')
                ->type('search', 'PIPE')
                ->press('Search')
                ->waitForText('Pipe leak')
                ->assertDontSee('Turbid water')
                ->assertInputValue('search', 'PIPE');
        });
    }

    public function test_search_category_not_found(): void
    {
        $admin = User::where('email', 'admin@airin.test')->first();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/issue-categories')
                ->type('search', 'does-not-exist')
                ->press('Search')
                ->waitForText('No categories found.')
                ->assertDontSee('Pipe leak');
        });
    }
}
