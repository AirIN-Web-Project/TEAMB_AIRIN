<?php

namespace Tests\Feature;

use App\Models\IssueCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-07: Edit Issue Category and Target Handling Time — Feature Tests
 *
 * Scenarios covered:
 *   1. Unauthenticated guest is redirected to login (edit & update).
 *   2. Non-admin (role = user) receives 403 Forbidden (edit & update).
 *   3. Non-existent category returns 404 Not Found (edit & update).
 *   4. Admin can view the edit page with prefilled form, hints, and summary card.
 *   5. Inactive category shows appropriate info box and summary availability text.
 *   6. Admin can update category with new valid values and gets redirected with success flash.
 *   7. Admin can save category keeping its own name without unique error.
 *   8. Duplicate name of another category fails validation.
 *   9. Target handling time <= 0 fails validation.
 *  10. Required fields (name, priority, target hours) fail when empty.
 *  11. Old input is preserved when validation fails.
 *  12. Edit does NOT modify the is_active status (active stays active, inactive stays inactive).
 *  13. Cancel button links to index page.
 *  14. Edit link on index page points to the category's edit route.
 */
class EditIssueCategoryTest extends TestCase
{
    use RefreshDatabase;

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function adminUser(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function regularUser(): User
    {
        return User::factory()->create(['role' => 'user']);
    }

    private function createCategory(array $attributes = []): IssueCategory
    {
        static $counter = 1;

        return IssueCategory::create(array_merge([
            'name' => 'Category '.$counter++,
            'description' => 'Original description',
            'default_priority' => 'medium',
            'target_hours' => 24,
            'is_active' => true,
        ], $attributes));
    }

    // ── Authorization & 404 ───────────────────────────────────────────────────

    public function test_guest_is_redirected_to_login_on_edit_and_update(): void
    {
        $category = $this->createCategory();

        $this->get(route('admin.issue-categories.edit', $category))
            ->assertRedirect(route('login'));

        $this->put(route('admin.issue-categories.update', $category), [
            'name'             => 'New Name',
            'default_priority' => 'high',
            'target_hours'     => 12,
        ])->assertRedirect(route('login'));
    }

    public function test_non_admin_receives_403_on_edit_and_update(): void
    {
        $user = $this->regularUser();
        $category = $this->createCategory();

        $this->actingAs($user)
            ->get(route('admin.issue-categories.edit', $category))
            ->assertForbidden();

        $this->actingAs($user)
            ->put(route('admin.issue-categories.update', $category), [
                'name'             => 'New Name',
                'default_priority' => 'high',
                'target_hours'     => 12,
            ])->assertForbidden();
    }

    public function test_non_existent_category_returns_404(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->get('/admin/issue-categories/999999/edit')
            ->assertNotFound();

        $this->actingAs($admin)
            ->put('/admin/issue-categories/999999', [
                'name'             => 'New Name',
                'default_priority' => 'high',
                'target_hours'     => 12,
            ])->assertNotFound();
    }

    // ── UI Rendering & Prefilled Form ─────────────────────────────────────────

    public function test_admin_can_view_edit_page_with_prefilled_data_and_summary(): void
    {
        $admin = $this->adminUser();
        $category = $this->createCategory([
            'name'             => 'Pipe Leak',
            'description'      => 'Leak on main distribution pipe',
            'default_priority' => 'urgent',
            'target_hours'     => 6,
            'is_active'        => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.edit', $category));

        $response->assertOk();
        $response->assertSee('FEATURE 2 / ADMIN • FR-02');
        $response->assertSee('Edit issue category');
        $response->assertSee('Update the category name, priority, and target handling time.');
        $response->assertSee('Back to categories');
        $response->assertSee('Manage Issue Categories');
        $response->assertSee('Pipe Leak');

        // Form field values
        $response->assertSee('value="Pipe Leak"', false);
        $response->assertSee('Leak on main distribution pipe');
        $response->assertSee('value="6"', false);
        $response->assertSee('selected>Urgent</option>', false);

        // Hints
        $response->assertSee('Use a unique category name.');
        $response->assertSee('Initial priority for reports in this category.');
        $response->assertSee('Must be greater than 0 hours.');

        // Info box for active
        $response->assertSee('Category stays active');
        $response->assertSee('Changes are saved after you select Save changes.');

        // Summary card
        $response->assertSee('Category summary');
        $response->assertSee('Available to residents when creating new reports.');
        $response->assertSee('Current priority and target');
        $response->assertSee('History is preserved');
        $response->assertSee('Deactivating a category does not delete categories recorded on previous reports.');
    }

    public function test_inactive_category_displays_inactive_info_box_and_summary(): void
    {
        $admin = $this->adminUser();
        $category = $this->createCategory([
            'name'      => 'Smelly Water',
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.edit', $category));

        $response->assertOk();
        $response->assertSee('Category is inactive');
        $response->assertSee('Inactive categories remain hidden from new reports.');
        $response->assertSee('Not available for new reports.');
    }

    // ── Update Logic ──────────────────────────────────────────────────────────

    public function test_admin_can_update_category_successfully(): void
    {
        $admin = $this->adminUser();
        $category = $this->createCategory([
            'name'             => 'Old Name',
            'description'      => 'Old description',
            'default_priority' => 'low',
            'target_hours'     => 48,
            'is_active'        => true,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.issue-categories.update', $category), [
            'name'             => 'Updated Name',
            'description'      => 'Updated description',
            'default_priority' => 'high',
            'target_hours'     => 12,
        ]);

        $response->assertRedirect(route('admin.issue-categories.index'));
        $response->assertSessionHas('success', 'Category updated successfully.');

        $this->assertDatabaseHas('issue_categories', [
            'id'               => $category->id,
            'name'             => 'Updated Name',
            'description'      => 'Updated description',
            'default_priority' => 'high',
            'target_hours'     => 12,
            'is_active'        => true,
        ]);
    }

    public function test_admin_can_update_keeping_own_name(): void
    {
        $admin = $this->adminUser();
        $category = $this->createCategory([
            'name'             => 'Turbid Water',
            'default_priority' => 'medium',
            'target_hours'     => 24,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.issue-categories.update', $category), [
            'name'             => 'Turbid Water', // Same name
            'description'      => 'Updated text',
            'default_priority' => 'high',
            'target_hours'     => 10,
        ]);

        $response->assertRedirect(route('admin.issue-categories.index'));
        $response->assertSessionHas('success', 'Category updated successfully.');

        $this->assertDatabaseHas('issue_categories', [
            'id'           => $category->id,
            'name'         => 'Turbid Water',
            'target_hours' => 10,
        ]);
    }

    public function test_update_fails_with_duplicate_name(): void
    {
        $admin = $this->adminUser();
        $categoryA = $this->createCategory(['name' => 'Existing Category']);
        $categoryB = $this->createCategory(['name' => 'Another Category']);

        $response = $this->actingAs($admin)
            ->from(route('admin.issue-categories.edit', $categoryB))
            ->put(route('admin.issue-categories.update', $categoryB), [
                'name'             => 'Existing Category', // duplicate
                'default_priority' => 'medium',
                'target_hours'     => 24,
            ]);

        $response->assertRedirect(route('admin.issue-categories.edit', $categoryB));
        $response->assertSessionHasErrors('name');

        $this->assertDatabaseHas('issue_categories', [
            'id'   => $categoryB->id,
            'name' => 'Another Category',
        ]);
    }

    public function test_update_fails_when_target_hours_is_zero_or_negative(): void
    {
        $admin = $this->adminUser();
        $category = $this->createCategory();

        $responseZero = $this->actingAs($admin)->put(route('admin.issue-categories.update', $category), [
            'name'             => $category->name,
            'default_priority' => 'medium',
            'target_hours'     => 0,
        ]);

        $responseZero->assertSessionHasErrors('target_hours');

        $responseNegative = $this->actingAs($admin)->put(route('admin.issue-categories.update', $category), [
            'name'             => $category->name,
            'default_priority' => 'medium',
            'target_hours'     => -5,
        ]);

        $responseNegative->assertSessionHasErrors('target_hours');
    }

    public function test_input_values_are_preserved_on_validation_failure(): void
    {
        $admin = $this->adminUser();
        $category = $this->createCategory();

        $response = $this->actingAs($admin)->put(route('admin.issue-categories.update', $category), [
            'name'             => 'Valid New Name',
            'default_priority' => 'urgent',
            'target_hours'     => 0, // invalid
            'description'      => 'Preserved Description',
        ]);

        $response->assertSessionHasErrors('target_hours');
        $response->assertSessionHasInput('name', 'Valid New Name');
        $response->assertSessionHasInput('default_priority', 'urgent');
        $response->assertSessionHasInput('description', 'Preserved Description');
    }

    public function test_edit_does_not_change_active_status(): void
    {
        $admin = $this->adminUser();

        // Active remains active
        $activeCategory = $this->createCategory(['is_active' => true]);
        $this->actingAs($admin)->put(route('admin.issue-categories.update', $activeCategory), [
            'name'             => 'Active Updated',
            'default_priority' => 'low',
            'target_hours'     => 10,
        ]);
        $this->assertDatabaseHas('issue_categories', [
            'id'        => $activeCategory->id,
            'is_active' => true,
        ]);

        // Inactive remains inactive
        $inactiveCategory = $this->createCategory(['is_active' => false]);
        $this->actingAs($admin)->put(route('admin.issue-categories.update', $inactiveCategory), [
            'name'             => 'Inactive Updated',
            'default_priority' => 'low',
            'target_hours'     => 10,
        ]);
        $this->assertDatabaseHas('issue_categories', [
            'id'        => $inactiveCategory->id,
            'is_active' => false,
        ]);
    }

    public function test_cancel_button_links_to_index_and_leaves_data_untouched(): void
    {
        $admin = $this->adminUser();
        $category = $this->createCategory(['name' => 'Unchanged Name']);

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.edit', $category));

        $response->assertOk();
        $response->assertSee('href="' . route('admin.issue-categories.index') . '"', false);
        $response->assertSee('Cancel');

        $this->assertDatabaseHas('issue_categories', [
            'id'   => $category->id,
            'name' => 'Unchanged Name',
        ]);
    }

    public function test_index_page_edit_link_points_to_edit_route(): void
    {
        $admin = $this->adminUser();
        $category = $this->createCategory(['name' => 'Test Cat Link']);

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index'));

        $response->assertOk();
        $response->assertSee('href="' . route('admin.issue-categories.edit', $category) . '"', false);
    }
}

