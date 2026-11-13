<?php

namespace Tests\Feature;

use App\Models\IssueCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-05: Add Issue Category — Feature Tests
 *
 * Note: The project does not have Laravel Dusk installed (it is not in composer.json).
 * These PHPUnit HTTP tests cover every scenario specified in the PBI-05 acceptance
 * criteria and run with the standard `php artisan test` command.
 *
 * Scenarios covered:
 *   1. Admin can successfully add a valid category.
 *   2. Empty name shows the required-name error.
 *   3. Duplicate name shows the unique-name error.
 *   4. Target hours = 0 shows the min-hours error.
 *   5. Missing priority shows the required-priority error.
 *   6. Non-admin (role = user) receives 403 on the create page.
 *   7. Guest is redirected to login.
 */
class AddIssueCategoryTest extends TestCase
{
    use RefreshDatabase;

    // ── Helpers ──────────────────────────────────────────────────────────────

    /** Create and return an admin user. */
    private function adminUser(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    /** Create and return a regular (non-admin) user. */
    private function regularUser(): User
    {
        return User::factory()->create(['role' => 'user']);
    }

    /** Build a valid payload for the store endpoint. */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name'             => 'No Water',
            'default_priority' => 'high',
            'target_hours'     => 24,
            'description'      => 'Area has no water supply.',
        ], $overrides);
    }

    // ── Scenario 1: Admin successfully adds a valid category ─────────────────

    public function test_admin_can_view_create_page(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.create'));

        $response->assertOk();
        $response->assertSee('Add Issue Category');
        $response->assertSee('Category Details');
    }

    public function test_admin_can_store_a_valid_category(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)
            ->post(route('admin.issue-categories.store'), $this->validPayload());

        $response->assertRedirect(route('admin.issue-categories.index'));
        $response->assertSessionHas('success', 'Category added successfully.');

        $this->assertDatabaseHas('issue_categories', [
            'name'             => 'No Water',
            'default_priority' => 'high',
            'target_hours'     => 24,
            'is_active'        => true,
        ]);
    }

    public function test_new_category_is_always_created_as_active(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post(route('admin.issue-categories.store'), $this->validPayload(['name' => 'Turbid Water']));

        $this->assertDatabaseHas('issue_categories', [
            'name'      => 'Turbid Water',
            'is_active' => true,
        ]);
    }

    // ── Scenario 2: Empty name shows the required-name error ─────────────────

    public function test_empty_name_shows_required_error(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)
            ->post(route('admin.issue-categories.store'), $this->validPayload(['name' => '']));

        $response->assertSessionHasErrors([
            'name' => 'Category name is required.',
        ]);
        $this->assertDatabaseEmpty('issue_categories');
    }

    // ── Scenario 3: Duplicate name shows the unique error ────────────────────

    public function test_duplicate_name_shows_unique_error(): void
    {
        $admin = $this->adminUser();

        // Seed an existing category with the same name.
        IssueCategory::create([
            'name'             => 'Leaking Pipe',
            'default_priority' => 'urgent',
            'target_hours'     => 6,
            'is_active'        => true,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.issue-categories.store'), $this->validPayload(['name' => 'Leaking Pipe']));

        $response->assertSessionHasErrors([
            'name' => 'Category name is already in use. Please use a different name.',
        ]);

        // Only one record should exist.
        $this->assertDatabaseCount('issue_categories', 1);
    }

    // ── Scenario 4: Target hours = 0 shows the min-hours error ──────────────

    public function test_target_hours_zero_shows_error(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)
            ->post(route('admin.issue-categories.store'), $this->validPayload(['target_hours' => 0]));

        $response->assertSessionHasErrors([
            'target_hours' => 'Target time must be greater than 0 hours.',
        ]);
    }

    public function test_target_hours_negative_shows_error(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)
            ->post(route('admin.issue-categories.store'), $this->validPayload(['target_hours' => -5]));

        $response->assertSessionHasErrors('target_hours');
    }

    public function test_target_hours_missing_shows_error(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)
            ->post(route('admin.issue-categories.store'), $this->validPayload(['target_hours' => '']));

        $response->assertSessionHasErrors([
            'target_hours' => 'Target time must be greater than 0 hours.',
        ]);
    }

    // ── Scenario 5: Missing priority shows the required-priority error ────────

    public function test_missing_priority_shows_error(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)
            ->post(route('admin.issue-categories.store'), $this->validPayload(['default_priority' => '']));

        $response->assertSessionHasErrors([
            'default_priority' => 'Priority is required.',
        ]);
    }

    public function test_invalid_priority_value_shows_error(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)
            ->post(route('admin.issue-categories.store'), $this->validPayload(['default_priority' => 'critical']));

        $response->assertSessionHasErrors('default_priority');
    }

    // ── Scenario 6: Non-admin (role = user) gets 403 ────────────────────────

    public function test_non_admin_cannot_access_create_page(): void
    {
        $user = $this->regularUser();

        $response = $this->actingAs($user)->get(route('admin.issue-categories.create'));

        $response->assertForbidden(); // 403
    }

    public function test_non_admin_cannot_store_a_category(): void
    {
        $user = $this->regularUser();

        $response = $this->actingAs($user)
            ->post(route('admin.issue-categories.store'), $this->validPayload());

        $response->assertForbidden();
        $this->assertDatabaseEmpty('issue_categories');
    }

    // ── Scenario 7: Guest is redirected to login ─────────────────────────────

    public function test_guest_is_redirected_to_login_from_create(): void
    {
        $response = $this->get(route('admin.issue-categories.create'));

        $response->assertRedirect(route('login'));
    }

    public function test_guest_cannot_post_to_store(): void
    {
        $response = $this->post(route('admin.issue-categories.store'), $this->validPayload());

        $response->assertRedirect(route('login'));
    }

    // ── Old input is retained after validation failure ────────────────────────

    public function test_old_input_is_retained_after_validation_failure(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)
            ->post(route('admin.issue-categories.store'), $this->validPayload([
                'name'             => 'Leaking Pipe',
                'default_priority' => 'urgent',
                'target_hours'     => 0, // invalid
            ]));

        $response->assertSessionHasErrors('target_hours');
        $response->assertSessionHasInput('name', 'Leaking Pipe');
        $response->assertSessionHasInput('default_priority', 'urgent');
    }

    // ── Index placeholder shows success message ───────────────────────────────

    public function test_index_placeholder_is_accessible_to_admin(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index'));

        $response->assertOk();
        $response->assertSee('Manage Issue Categories');
    }

    public function test_success_message_appears_after_store(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)
            ->followingRedirects()
            ->post(route('admin.issue-categories.store'), $this->validPayload());

        $response->assertSee('Category added successfully.');
    }
}
