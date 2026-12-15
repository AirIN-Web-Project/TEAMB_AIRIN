<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SprintTwoTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    public function test_admin_can_filter_recap_and_pagination_preserves_filters(): void
    {
        $admin = $this->account('admin');
        $region = Region::create(['name' => 'Recap region', 'code' => 'RC', 'level' => 'district']);
        $category = IssueCategory::create(['name' => 'Recap category', 'default_priority' => 'low', 'target_hours' => 24, 'is_active' => true]);
        Report::factory()->create(['region_id' => $region->id, 'category_id' => $category->id, 'status' => 'pending', 'title' => 'Filtered water issue']);
        $response = $this->actingAs($admin)->get(route('admin.recap.index', ['region_id' => $region->id, 'category_id' => $category->id, 'status' => 'pending']));
        $response->assertOk()->assertSee('Filtered water issue')->assertSee('Recap region')->assertSee('Recap category');
        $this->assertStringContainsString('region_id='.$region->id, $response->getContent());
    }

    public function test_admin_can_create_edit_and_publish_announcement_and_resident_sees_it(): void
    {
        $admin = $this->account('admin');
        $resident = $this->account('resident');
        $response = $this->actingAs($admin)->post(route('admin.announcements.store'), ['title' => 'Water service notice', 'body' => 'Service resumes soon.']);
        $announcement = Announcement::firstOrFail();
        $this->assertDatabaseHas('announcements', ['id' => $announcement->id, 'created_by' => $admin->id, 'is_published' => false]);
        $this->actingAs($resident)->get(route('resident.announcements.index'))->assertDontSee('Water service notice');
        $this->actingAs($admin)->patch(route('admin.announcements.publish', $announcement))->assertRedirect();
        $this->actingAs($resident)->get(route('resident.announcements.index'))->assertSee('Water service notice');
    }

    public function test_residents_cannot_manage_announcements_and_officers_only_access_verification(): void
    {
        $resident = $this->account('resident');
        $this->actingAs($resident)->get(route('admin.announcements.index'))->assertForbidden();
        $this->actingAs($resident)->get(route('reports.verification'))->assertForbidden();
        $this->actingAs($this->account('officer'))->get(route('reports.verification'))->assertOk();
    }

    public function test_report_recap_rejects_invalid_date_range(): void
    {
        $this->actingAs($this->account('admin'))->get(route('admin.recap.index', ['start_date' => '2026-12-20', 'end_date' => '2026-12-01']))->assertSessionHasErrors('end_date');
    }

    public function test_recap_filters_reports_by_inclusive_date_range(): void
    {
        $admin = $this->account('admin');
        $insideStart = Report::factory()->create(['title' => 'Start boundary report', 'created_at' => '2026-12-10 00:00:00']);
        $insideEnd = Report::factory()->create(['title' => 'End boundary report', 'created_at' => '2026-12-11 23:59:59']);
        Report::factory()->create(['title' => 'Before range report', 'created_at' => '2026-12-09 23:59:59']);
        Report::factory()->create(['title' => 'After range report', 'created_at' => '2026-12-12 00:00:00']);

        $this->actingAs($admin)->get(route('admin.recap.index', ['start_date' => '2026-12-10', 'end_date' => '2026-12-11']))
            ->assertOk()->assertSee($insideStart->title)->assertSee($insideEnd->title)
            ->assertDontSee('Before range report')->assertDontSee('After range report');
    }

    public function test_recap_filters_by_region_individually(): void
    {
        $admin = $this->account('admin');
        $region = \App\Models\Region::factory()->create();
        $target = Report::factory()->create(['region_id' => $region->id, 'title' => 'Target region report']);
        Report::factory()->create(['title' => 'Other region report']);

        $this->actingAs($admin)->get(route('admin.recap.index', ['region_id' => $region->id]))
            ->assertOk()->assertSee($target->title)->assertDontSee('Other region report');
    }

    public function test_recap_filters_by_category_individually(): void
    {
        $admin = $this->account('admin');
        $category = \App\Models\IssueCategory::factory()->create();
        $target = Report::factory()->create(['category_id' => $category->id, 'title' => 'Target category report']);
        Report::factory()->create(['title' => 'Other category report']);

        $this->actingAs($admin)->get(route('admin.recap.index', ['category_id' => $category->id]))
            ->assertOk()->assertSee($target->title)->assertDontSee('Other category report');
    }

    public function test_recap_filters_by_status_individually(): void
    {
        $admin = $this->account('admin');
        $target = Report::factory()->create(['status' => 'accepted', 'title' => 'Accepted status report']);
        Report::factory()->create(['status' => 'pending', 'title' => 'Pending status report']);

        $this->actingAs($admin)->get(route('admin.recap.index', ['status' => 'accepted']))
            ->assertOk()->assertSee($target->title)->assertDontSee('Pending status report');
    }

    public function test_reset_route_clears_recap_filters_and_returns_all_records(): void
    {
        $admin = $this->account('admin');
        $region = \App\Models\Region::factory()->create();
        $visible = Report::factory()->create(['region_id' => $region->id, 'title' => 'Reset visible report']);
        $previouslyFiltered = Report::factory()->create(['title' => 'Reset restored report']);

        $filtered = $this->actingAs($admin)->get(route('admin.recap.index', ['region_id' => $region->id]));
        $filtered->assertSee($visible->title)->assertDontSee($previouslyFiltered->title);
        $filtered->assertSee('href="'.route('admin.recap.index').'"', false);

        $this->get(route('admin.recap.index'))
            ->assertOk()->assertSee($visible->title)->assertSee($previouslyFiltered->title);
    }

    public function test_recap_displays_paginated_report_records_and_preserves_filters_on_page_two(): void
    {
        $admin = $this->account('admin');
        $region = \App\Models\Region::factory()->create();
        $category = \App\Models\IssueCategory::factory()->create();
        foreach (range(1, 16) as $number) {
            Report::factory()->create([
                'region_id' => $region->id,
                'category_id' => $category->id,
                'status' => 'pending',
                'ticket_number' => 'RECAP-PAGE-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'title' => 'Paginated report '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            ]);
        }

        $query = ['region_id' => $region->id, 'category_id' => $category->id, 'status' => 'pending'];
        $firstPage = $this->actingAs($admin)->get(route('admin.recap.index', $query));
        $firstPage->assertOk()->assertSee('Paginated report 01')->assertDontSee('Paginated report 16');
        $firstPage->assertSee('region_id='.$region->id, false)
            ->assertSee('category_id='.$category->id, false)
            ->assertSee('status=pending', false)
            ->assertSee('page=2', false);

        $this->get(route('admin.recap.index', $query + ['page' => 2]))
            ->assertOk()->assertSee('Paginated report 16')->assertDontSee('Paginated report 01');
    }

    public function test_recap_summary_counts_match_the_filtered_records(): void
    {
        $admin = $this->account('admin');
        $region = \App\Models\Region::factory()->create();
        Report::factory()->count(2)->create(['region_id' => $region->id, 'status' => 'pending']);
        Report::factory()->create(['region_id' => $region->id, 'status' => 'accepted']);
        Report::factory()->create(['status' => 'pending']);

        $this->actingAs($admin)->get(route('admin.recap.index', ['region_id' => $region->id]))
            ->assertOk()
            ->assertViewHas('total', 3)
            ->assertViewHas('statuses', fn ($counts) => (int) ($counts['pending'] ?? 0) === 2 && (int) ($counts['accepted'] ?? 0) === 1);
    }

    public function test_recap_shows_empty_state_when_filters_match_no_reports(): void
    {
        $region = \App\Models\Region::factory()->create();
        $this->actingAs($this->account('admin'))->get(route('admin.recap.index', ['region_id' => $region->id]))
            ->assertOk()->assertSee('No reports match these filters.')->assertViewHas('total', 0);
    }
}
