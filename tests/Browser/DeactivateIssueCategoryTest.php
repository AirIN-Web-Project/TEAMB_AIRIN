<?php

namespace Tests\Browser;

use App\Models\IssueCategory;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-08: Deactivate Issue Category (E2E, black-box).
 *
 * Preparation: run `php artisan migrate:fresh --seed --env=dusk.local` and `php artisan serve`.
 * Login: seeded admin (admin@airin.test) via loginAs().
 *
 * Test strategy (equivalence partitioning):
 * - TC.DeactivateCategory.001 (positive): deactivate an active category through the confirmation modal;
 *   status becomes Inactive, counter is updated, record is not deleted.
 *   Uses the first category that is still active, so run migrate:fresh --seed again when none is left.
 * - TC.DeactivateCategory.002 (negative): an already inactive category ("Smelly water")
 *   has no Deactivate button, only grey "Inactive" text.
 */
class DeactivateIssueCategoryTest extends DuskTestCase
{
    public function test_deactivate_category(): void
    {
        $admin = User::where('email', 'admin@airin.test')->first();
        $category = IssueCategory::where('is_active', true)->orderBy('id')->firstOrFail();
        $active = IssueCategory::where('is_active', true)->count();
        $inactive = IssueCategory::where('is_active', false)->count();
        $total = IssueCategory::count();

        $this->browse(function (Browser $browser) use ($admin, $category, $active, $inactive) {
            $browser->loginAs($admin)
                ->visit('/admin/issue-categories')
                ->assertSee("{$active} active • {$inactive} inactive")
                ->click('#btn-deactivate-'.$category->id)
                ->waitFor('#deactivate-dialog-'.$category->id)
                ->assertSee('Nonaktifkan kategori ini?')
                ->press('Nonaktifkan kategori')
                ->waitForText('Category deactivated successfully.')
                ->assertPathIs('/admin/issue-categories')
                ->assertSee(($active - 1).' active • '.($inactive + 1).' inactive')
                ->assertMissing('#btn-deactivate-'.$category->id);
        });

        $this->assertFalse($category->fresh()->is_active);
        $this->assertSame($total, IssueCategory::count());
    }

    public function test_inactive_category_has_no_deactivate_button(): void
    {
        $admin = User::where('email', 'admin@airin.test')->first();
        $category = IssueCategory::where('name', 'Smelly water')->first();

        $this->browse(function (Browser $browser) use ($admin, $category) {
            $browser->loginAs($admin)
                ->visit('/admin/issue-categories')
                ->assertSee('Smelly water')
                ->assertMissing('#btn-deactivate-'.$category->id)
                ->assertSee('Inactive');
        });

        $this->assertFalse($category->fresh()->is_active);
    }
}
