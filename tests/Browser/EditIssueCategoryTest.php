<?php

namespace Tests\Browser;

use App\Models\IssueCategory;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-07: Edit Issue Category (E2E, black-box).
 *
 * Preparation: run `php artisan migrate:fresh --seed --env=dusk.local` and `php artisan serve`.
 * Login: seeded admin (admin@airin.test) via loginAs().
 * Edited record: seeded "Turbid water" (name and priority are not changed, so the test can be re-run).
 *
 * Test strategy (equivalence partitioning + boundary value):
 * - TC.EditCategory.001 (positive): valid target handling time (36 hours); status must not change
 * - TC.EditCategory.002 (negative): target 0, just below the lowest valid value 1; data must not change
 */
class EditIssueCategoryTest extends DuskTestCase
{
    public function test_edit_target_hours_successfully(): void
    {
        $admin = User::where('email', 'admin@airin.test')->first();
        $category = IssueCategory::where('name', 'Turbid water')->first();
        $statusBefore = $category->is_active;

        $this->browse(function (Browser $browser) use ($admin, $category) {
            $browser->loginAs($admin)
                ->visit('/admin/issue-categories/'.$category->id.'/edit')
                ->assertSee('Edit issue category')
                ->assertInputValue('name', 'Turbid water')
                ->type('target_hours', '36')
                ->type('description', 'Water is discolored or contains sediment')
                ->press('Save changes')
                ->waitForText('Category updated successfully.')
                ->assertPathIs('/admin/issue-categories')
                ->assertSee('36 hours');
        });

        $category->refresh();
        $this->assertSame(36, $category->target_hours);
        $this->assertSame($statusBefore, $category->is_active);
    }

    public function test_edit_zero_target_hours(): void
    {
        $admin = User::where('email', 'admin@airin.test')->first();
        $category = IssueCategory::where('name', 'Turbid water')->first();
        $hoursBefore = $category->target_hours;

        $this->browse(function (Browser $browser) use ($admin, $category) {
            $browser->loginAs($admin)
                ->visit('/admin/issue-categories/'.$category->id.'/edit')
                ->type('target_hours', '0')
                ->press('Save changes')
                ->waitForText('The target handling time must be at least 1.')
                ->assertInputValue('target_hours', '0');
        });

        $this->assertSame($hoursBefore, $category->fresh()->target_hours);
    }
}
