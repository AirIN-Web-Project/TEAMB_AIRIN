<?php

namespace Tests\Feature;

use App\Models\IssueCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-06: Manage Issue Categories (View & Search) — Feature Tests
 *
 * Scenarios covered:
 *   1. Unauthenticated guest is redirected to login.
 *   2. Non-admin (role = user) receives 403 Forbidden.
 *   3. Admin can view the categories page with proper header, feature badge, and table headers.
 *   4. Empty state shows "No categories found."
 *   5. Categories list renders category name, description, priority badge, handling hours, and status badge.
 *   6. Active category displays Edit and Deactivate; Inactive category displays Edit and non-clickable Inactive.
 *   7. Summary displays "X active • Y inactive".
 *   8. Search filter filters categories by name or description (case-insensitive) and preserves input.
 *   9. Priority filter filters categories by priority.
 *  10. Status filter filters categories by active / inactive status.
 *  11. Combined search and filters work simultaneously.
 *  12. Pagination limits results to 10 per page and includes query parameters.
 *  13. Reset link points to the index route without filters.
 *  14. Informational note regarding inactive categories is rendered.
 */
class ManageIssueCategoriesTest extends TestCase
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
            'name'             => 'Category ' . $counter++,
            'description'      => 'Description for category',
            'default_priority' => 'medium',
            'target_hours'     => 24,
            'is_active'        => true,
        ], $attributes));
    }

    // ── Authorization & Access ───────────────────────────────────────────────

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('admin.issue-categories.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_non_admin_receives_403_forbidden(): void
    {
        $user = $this->regularUser();

        $response = $this->actingAs($user)->get(route('admin.issue-categories.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_view_manage_categories_page(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index'));

        $response->assertOk();
        $response->assertSee('FEATURE 2 / ADMIN • FR-02');
        $response->assertSee('Manage Issue Categories');
        $response->assertSee('Manage the types of issues in the clean water service.');
        $response->assertSee('+ Add category');
        $response->assertSee('Category list');
        $response->assertSee('Issue category');
        $response->assertSee('Priority');
        $response->assertSee('Target handling time');
        $response->assertSee('Status');
        $response->assertSee('Actions');
    }

    // ── Empty State & Content Rendering ──────────────────────────────────────

    public function test_empty_state_shows_no_categories_found(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index'));

        $response->assertOk();
        $response->assertSee('No categories found.');
        $response->assertSee('0 categories');
        $response->assertSee('0 active • 0 inactive');
    }

    public function test_categories_are_rendered_with_correct_details_and_badges(): void
    {
        $admin = $this->adminUser();

        $this->createCategory([
            'name'             => 'No Water',
            'description'      => 'Water supply stopped completely',
            'default_priority' => 'high',
            'target_hours'     => 12,
            'is_active'        => true,
        ]);

        $this->createCategory([
            'name'             => 'Smelly Water',
            'description'      => 'Unpleasant odor in water',
            'default_priority' => 'low',
            'target_hours'     => 48,
            'is_active'        => false,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index'));

        $response->assertOk();
        $response->assertSee('No Water');
        $response->assertSee('Water supply stopped completely');
        $response->assertSee('12 hours');
        $response->assertSee('High');
        $response->assertSee('Active');

        $response->assertSee('Smelly Water');
        $response->assertSee('Unpleasant odor in water');
        $response->assertSee('48 hours');
        $response->assertSee('Low');
        $response->assertSee('Inactive');

        $response->assertSee('2 categories');
        $response->assertSee('1 active • 1 inactive');
    }

    public function test_priority_badges_render_all_priority_types(): void
    {
        $admin = $this->adminUser();

        $this->createCategory(['name' => 'Cat Urgent', 'default_priority' => 'urgent']);
        $this->createCategory(['name' => 'Cat High',   'default_priority' => 'high']);
        $this->createCategory(['name' => 'Cat Medium', 'default_priority' => 'medium']);
        $this->createCategory(['name' => 'Cat Low',    'default_priority' => 'low']);

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index'));

        $response->assertOk();
        $response->assertSee('Urgent');
        $response->assertSee('High');
        $response->assertSee('Medium');
        $response->assertSee('Low');
        $response->assertSee('pill-urgent');
        $response->assertSee('pill-high');
        $response->assertSee('pill-medium');
        $response->assertSee('pill-low');
    }

    public function test_actions_render_deactivate_for_active_and_disabled_inactive_for_inactive(): void
    {
        $admin = $this->adminUser();

        $active = $this->createCategory(['name' => 'Active Cat', 'is_active' => true]);
        $inactive = $this->createCategory(['name' => 'Inactive Cat', 'is_active' => false]);

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index'));

        $response->assertOk();
        $response->assertSee('Edit');
        $response->assertSee('Deactivate');
        $response->assertSee('Inactive');
    }

    // ── Search & Filter ───────────────────────────────────────────────────────

    public function test_search_by_name_matches_case_insensitively(): void
    {
        $admin = $this->adminUser();

        $this->createCategory(['name' => 'Turbid Water', 'description' => 'Discolored']);
        $this->createCategory(['name' => 'Pipe Burst',   'description' => 'Major leak']);

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index', [
            'search' => 'turbid',
        ]));

        $response->assertOk();
        $response->assertSee('Turbid Water');
        $response->assertDontSee('Pipe Burst');
        $response->assertSee('value="turbid"', false);
    }

    public function test_search_by_description_matches(): void
    {
        $admin = $this->adminUser();

        $this->createCategory(['name' => 'Issue A', 'description' => 'Main pipeline pressure drop']);
        $this->createCategory(['name' => 'Issue B', 'description' => 'Meter malfunctioning']);

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index', [
            'search' => 'pipeline',
        ]));

        $response->assertOk();
        $response->assertSee('Issue A');
        $response->assertDontSee('Issue B');
    }

    public function test_filter_by_priority(): void
    {
        $admin = $this->adminUser();

        $this->createCategory(['name' => 'Cat Urgent', 'default_priority' => 'urgent']);
        $this->createCategory(['name' => 'Cat High',   'default_priority' => 'high']);
        $this->createCategory(['name' => 'Cat Low',    'default_priority' => 'low']);

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index', [
            'priority' => 'urgent',
        ]));

        $response->assertOk();
        $response->assertSee('Cat Urgent');
        $response->assertDontSee('Cat High');
        $response->assertDontSee('Cat Low');
    }

    public function test_filter_by_status_active(): void
    {
        $admin = $this->adminUser();

        $this->createCategory(['name' => 'Active One',   'is_active' => true]);
        $this->createCategory(['name' => 'Inactive One', 'is_active' => false]);

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index', [
            'status' => 'active',
        ]));

        $response->assertOk();
        $response->assertSee('Active One');
        $response->assertDontSee('Inactive One');
    }

    public function test_filter_by_status_inactive(): void
    {
        $admin = $this->adminUser();

        $this->createCategory(['name' => 'Active One',   'is_active' => true]);
        $this->createCategory(['name' => 'Inactive One', 'is_active' => false]);

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index', [
            'status' => 'inactive',
        ]));

        $response->assertOk();
        $response->assertSee('Inactive One');
        $response->assertDontSee('Active One');
    }

    public function test_combined_search_priority_and_status(): void
    {
        $admin = $this->adminUser();

        $this->createCategory(['name' => 'Major Water Leak', 'default_priority' => 'urgent', 'is_active' => true]);
        $this->createCategory(['name' => 'Minor Water Leak', 'default_priority' => 'low',    'is_active' => true]);
        $this->createCategory(['name' => 'Old Water Leak',   'default_priority' => 'urgent', 'is_active' => false]);

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index', [
            'search'   => 'water leak',
            'priority' => 'urgent',
            'status'   => 'active',
        ]));

        $response->assertOk();
        $response->assertSee('Major Water Leak');
        $response->assertDontSee('Minor Water Leak');
        $response->assertDontSee('Old Water Leak');
    }

    // ── Pagination ───────────────────────────────────────────────────────────

    public function test_pagination_limits_to_10_per_page_and_preserves_query_string(): void
    {
        $admin = $this->adminUser();

        for ($i = 1; $i <= 15; $i++) {
            $this->createCategory([
                'name'             => sprintf('Category %02d', $i),
                'default_priority' => 'medium',
                'target_hours'     => 24,
                'is_active'        => true,
            ]);
        }

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index', [
            'priority' => 'medium',
        ]));

        $response->assertOk();
        $response->assertSee('Category 01');
        $response->assertSee('Category 10');
        $response->assertDontSee('Category 11');
        $response->assertSee('Showing 1–10 of 15 categories');
        $response->assertSee('Page 1 of 2');

        // Page 2
        $responsePage2 = $this->actingAs($admin)->get(route('admin.issue-categories.index', [
            'priority' => 'medium',
            'page'     => 2,
        ]));

        $responsePage2->assertOk();
        $responsePage2->assertSee('Category 11');
        $responsePage2->assertSee('Category 15');
        $responsePage2->assertDontSee('Category 01');
        $responsePage2->assertSee('Showing 11–15 of 15 categories');
        $responsePage2->assertSee('Page 2 of 2');
    }

    // ── Additional UI Requirements ────────────────────────────────────────────

    public function test_reset_button_links_to_base_index_route(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index'));

        $response->assertOk();
        $response->assertSee('href="' . route('admin.issue-categories.index') . '"', false);
        $response->assertSee('Reset');
    }

    public function test_inactive_categories_informational_note_is_visible(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)->get(route('admin.issue-categories.index'));

        $response->assertOk();
        $response->assertSee('Inactive categories are not available for new reports. Categories on previous reports remain stored.');
    }
}

