<?php

namespace Tests\Browser;

use App\Models\IssueCategory;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-05: Add Issue Category (E2E, black-box).
 *
 * Preparation: run `php artisan migrate:fresh --seed --env=dusk.local` and `php artisan serve`.
 * Login: seeded admin (admin@airin.test) via loginAs().
 *
 * Test strategy (equivalence partitioning + boundary value):
 * - TC.AddCategory.001 (positive): valid unique name, priority Medium, target 1 hour (lowest valid value)
 * - TC.AddCategory.002 (negative): name that already exists in the seeder ("Pipe leak")
 *
 * The positive case adds a time-based suffix to the name so it can be re-run without a duplicate error.
 */
class AddIssueCategoryTest extends DuskTestCase
{
    public function test_add_valid_category(): void
    {
        $admin = User::where('email', 'admin@airin.test')->first();
        $name = 'Low water pressure '.time();

        $this->browse(function (Browser $browser) use ($admin, $name) {
            $browser->loginAs($admin)
                ->visit('/admin/issue-categories/create')
                ->assertSee('Add Issue Category')
                ->type('name', $name)
                ->select('default_priority', 'medium')
                ->type('target_hours', '1')
                ->type('description', 'Water flows but the pressure is very low')
                ->press('Add Category')
                ->waitForText('Category added successfully.')
                ->assertPathIs('/admin/issue-categories')
                ->assertSee($name);
        });

        $this->assertDatabaseHas('issue_categories', [
            'name' => $name,
            'default_priority' => 'medium',
            'target_hours' => 1,
            'is_active' => true,
        ]);
    }

    public function test_add_duplicate_name(): void
    {
        $admin = User::where('email', 'admin@airin.test')->first();
        $countBefore = IssueCategory::count();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/issue-categories/create')
                ->type('name', 'Pipe leak')
                ->select('default_priority', 'urgent')
                ->type('target_hours', '6')
                ->press('Add Category')
                ->waitForText('Category name is already in use. Please use a different name.')
                ->assertPathIs('/admin/issue-categories/create')
                ->assertInputValue('name', 'Pipe leak');
        });

        $this->assertSame($countBefore, IssueCategory::count());
    }
}
