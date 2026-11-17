<?php

namespace Tests\Feature;

use App\Models\IssueCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-08: Deactivate Issue Category — Feature Tests
 *
 * Scenarios covered:
 *   1. Guest is redirected to login.
 *   2. Non-admin receives 403 and the category stays active.
 *   3. Unknown category returns 404.
 *   4. Admin can deactivate an active category (success message, redirect to list).
 *   5. Deactivation never deletes the record.
 *   6. Deactivating an already inactive category is a safe no-op.
 *   7. The active/inactive counter reflects the change.
 *   8. List shows the Deactivate trigger for active categories and disabled "Inactive" for inactive ones.
 *   9. The confirmation modal contains the expected text and targets the deactivate route.
 */
class DeactivateIssueCategoryTest extends TestCase
{
    use RefreshDatabase;

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function adminUser(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function regularUser(): User
    {
        return User::factory()->create(['role' => 'resident']);
    }

    private function createCategory(array $attributes = []): IssueCategory
    {
        static $counter = 1;

        return IssueCategory::create(array_merge([
            'name' => 'Category '.$counter++,
            'description' => 'Description for category',
            'default_priority' => 'medium',
            'target_hours' => 24,
            'is_active' => true,
        ], $attributes));
    }

    // ── Authorization & Access ───────────────────────────────────────────────

    public function test_guest_is_redirected_to_login(): void
    {
        $category = $this->createCategory();

        $response = $this->patch(route('admin.issue-categories.deactivate', $category));

        $response->assertRedirect(route('login'));
        $this->assertTrue($category->fresh()->is_active);
    }

    public function test_non_admin_receives_403_forbidden(): void
    {
        $category = $this->createCategory();

        $response = $this->actingAs($this->regularUser())
            ->patch(route('admin.issue-categories.deactivate', $category));

        $response->assertForbidden();
        $this->assertTrue($category->fresh()->is_active);
    }

    public function test_unknown_category_returns_404(): void
    {
        $response = $this->actingAs($this->adminUser())
            ->patch(route('admin.issue-categories.deactivate', 99999));

        $response->assertNotFound();
    }

    // ── Deactivate Logic ─────────────────────────────────────────────────────

    public function test_admin_can_deactivate_active_category(): void
    {
        $category = $this->createCategory(['name' => 'Pipe leak']);

        $response = $this->actingAs($this->adminUser())
            ->patch(route('admin.issue-categories.deactivate', $category));

        $response->assertRedirect(route('admin.issue-categories.index'));
        $response->assertSessionHas('success', 'Category deactivated successfully.');
        $this->assertDatabaseHas('issue_categories', [
            'id' => $category->id,
            'is_active' => false,
        ]);
    }

    public function test_success_message_is_shown_after_deactivation(): void
    {
        $category = $this->createCategory();

        $response = $this->actingAs($this->adminUser())
            ->followingRedirects()
            ->patch(route('admin.issue-categories.deactivate', $category));

        $response->assertOk();
        $response->assertSee('Category deactivated successfully.');
    }

    public function test_deactivation_does_not_delete_the_category(): void
    {
        $category = $this->createCategory([
            'name' => 'Turbid water',
            'description' => 'Water is discolored',
            'default_priority' => 'high',
            'target_hours' => 12,
        ]);

        $this->actingAs($this->adminUser())
            ->patch(route('admin.issue-categories.deactivate', $category));

        $this->assertDatabaseCount('issue_categories', 1);
        $this->assertDatabaseHas('issue_categories', [
            'id' => $category->id,
            'name' => 'Turbid water',
            'description' => 'Water is discolored',
            'default_priority' => 'high',
            'target_hours' => 12,
            'is_active' => false,
        ]);
    }

    public function test_deactivating_inactive_category_is_safe(): void
    {
        $category = $this->createCategory(['is_active' => false]);

        $response = $this->actingAs($this->adminUser())
            ->patch(route('admin.issue-categories.deactivate', $category));

        $response->assertRedirect(route('admin.issue-categories.index'));
        $response->assertSessionHas('success', 'Category is already inactive.');
        $this->assertFalse($category->fresh()->is_active);
        $this->assertDatabaseCount('issue_categories', 1);
    }

    public function test_counter_is_updated_after_deactivation(): void
    {
        $admin = $this->adminUser();
        $category = $this->createCategory();
        $this->createCategory();
        $this->createCategory(['is_active' => false]);

        $this->actingAs($admin)
            ->get(route('admin.issue-categories.index'))
            ->assertSee('2 active • 1 inactive');

        $this->actingAs($admin)
            ->patch(route('admin.issue-categories.deactivate', $category));

        $this->actingAs($admin)
            ->get(route('admin.issue-categories.index'))
            ->assertSee('1 active • 2 inactive');
    }

    // ── List & Modal UI ──────────────────────────────────────────────────────

    public function test_list_shows_deactivate_for_active_and_disabled_inactive_for_inactive(): void
    {
        $active = $this->createCategory(['name' => 'Active Cat']);
        $inactive = $this->createCategory(['name' => 'Inactive Cat', 'is_active' => false]);

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.issue-categories.index'));

        $response->assertOk();
        $response->assertSee('id="btn-deactivate-'.$active->id.'"', false);
        $response->assertSee('data-open-dialog="deactivate-dialog-'.$active->id.'"', false);
        $response->assertDontSee('id="btn-deactivate-'.$inactive->id.'"', false);
        $response->assertDontSee('id="deactivate-dialog-'.$inactive->id.'"', false);
        $response->assertSee('cursor: not-allowed;">Inactive</span>', false);
    }

    public function test_modal_contains_confirmation_text_and_targets_deactivate_route(): void
    {
        $category = $this->createCategory([
            'name' => 'Pipe leak',
            'default_priority' => 'urgent',
            'target_hours' => 6,
        ]);

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.issue-categories.index'));

        $response->assertOk();
        $response->assertSee('id="deactivate-dialog-'.$category->id.'"', false);
        $response->assertSee('Nonaktifkan kategori ini?');
        $response->assertSee('Pipe leak tidak lagi dapat dipilih warga pada formulir laporan baru.');
        $response->assertSee('Prioritas Darurat • Target penanganan 6 jam');
        $response->assertSee('Aktif');
        $response->assertSee('Status kategori menjadi Nonaktif. Kategori pada laporan terdahulu tetap tersimpan dan dapat dilihat. Tidak ada riwayat laporan yang dihapus.');
        $response->assertSee('Batal');
        $response->assertSee('Nonaktifkan kategori');
        $response->assertSee('action="'.route('admin.issue-categories.deactivate', $category).'"', false);
        $response->assertSee('name="_method" value="PATCH"', false);
    }
}
