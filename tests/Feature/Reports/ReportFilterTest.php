<?php

namespace Tests\Feature\Reports;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class ReportFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create();

        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261011-001', 'status' => ReportStatus::InProgress]);
        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261011-002', 'status' => ReportStatus::Pending]);

        $this->actingAs($user);

        Livewire::test('pages::reports.index')
            ->set('status', ReportStatus::InProgress->value)
            ->call('applyFilters')
            ->assertHasNoErrors()
            ->assertSee('AIR-261011-001')
            ->assertDontSee('AIR-261011-002')
            ->assertSee('1 report');
    }

    public function test_date_range_includes_whole_days_in_wib(): void
    {
        $user = User::factory()->create();

        // Stored in UTC; WIB is UTC+7.
        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-260930-001', 'created_at' => '2026-09-30 16:59:59']); // 30 Sep 23:59 WIB
        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261001-001', 'created_at' => '2026-09-30 17:00:00']); // 1 Oct 00:00 WIB
        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261011-001', 'created_at' => '2026-10-11 16:59:59']); // 11 Oct 23:59 WIB
        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261012-001', 'created_at' => '2026-10-11 17:00:00']); // 12 Oct 00:00 WIB

        $this->actingAs($user);

        Livewire::test('pages::reports.index')
            ->set('startDate', '2026-10-01')
            ->set('endDate', '2026-10-11')
            ->call('applyFilters')
            ->assertHasNoErrors()
            ->assertSee('AIR-261001-001')
            ->assertSee('AIR-261011-001')
            ->assertDontSee('AIR-260930-001')
            ->assertDontSee('AIR-261012-001')
            ->assertSee('2 reports');
    }

    public function test_status_and_date_filters_can_be_combined(): void
    {
        $user = User::factory()->create();

        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261005-001', 'status' => ReportStatus::Closed, 'created_at' => '2026-10-05 03:00:00']);
        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261005-002', 'status' => ReportStatus::Pending, 'created_at' => '2026-10-05 03:00:00']);
        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-260905-001', 'status' => ReportStatus::Closed, 'created_at' => '2026-09-05 03:00:00']);

        $this->actingAs($user);

        Livewire::test('pages::reports.index')
            ->set('status', ReportStatus::Closed->value)
            ->set('startDate', '2026-10-01')
            ->call('applyFilters')
            ->assertSee('AIR-261005-001')
            ->assertDontSee('AIR-261005-002')
            ->assertDontSee('AIR-260905-001');
    }

    public function test_filters_never_show_reports_of_other_residents(): void
    {
        $user = User::factory()->create();

        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261011-001', 'status' => ReportStatus::Pending]);
        Report::factory()->create(['ticket_number' => 'AIR-261011-002', 'status' => ReportStatus::Pending]);

        $this->actingAs($user);

        Livewire::test('pages::reports.index')
            ->set('status', ReportStatus::Pending->value)
            ->call('applyFilters')
            ->assertSee('AIR-261011-001')
            ->assertDontSee('AIR-261011-002');
    }

    public function test_end_date_before_start_date_is_rejected_and_the_list_is_unchanged(): void
    {
        $user = User::factory()->create();

        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261011-001', 'created_at' => '2026-10-11 03:00:00']);

        $this->actingAs($user);

        Livewire::test('pages::reports.index')
            ->set('startDate', '2026-10-11')
            ->set('endDate', '2026-10-01')
            ->call('applyFilters')
            ->assertHasErrors(['endDate' => 'after_or_equal'])
            ->assertSee('The end date must be on or after the start date.')
            ->assertSee('AIR-261011-001');
    }

    public function test_unknown_status_is_rejected(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test('pages::reports.index')
            ->set('status', 'not-a-status')
            ->call('applyFilters')
            ->assertHasErrors(['status']);
    }

    public function test_filters_are_only_used_after_they_are_applied(): void
    {
        $user = User::factory()->create();

        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261011-001', 'status' => ReportStatus::Pending]);

        $this->actingAs($user);

        Livewire::test('pages::reports.index')
            ->set('status', ReportStatus::Closed->value)
            ->assertSee('AIR-261011-001');
    }

    public function test_message_is_shown_when_no_report_matches_the_filters(): void
    {
        $user = User::factory()->create();

        Report::factory()->for($user, 'resident')->create(['status' => ReportStatus::Pending]);

        $this->actingAs($user);

        Livewire::test('pages::reports.index')
            ->set('status', ReportStatus::Closed->value)
            ->call('applyFilters')
            ->assertSee('No reports found.')
            ->assertSee('Try changing or resetting the filters.')
            ->assertSee('0 reports');
    }

    public function test_reset_clears_the_filters_and_shows_every_report(): void
    {
        $user = User::factory()->create();

        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261011-001', 'status' => ReportStatus::Pending]);
        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261011-002', 'status' => ReportStatus::Closed]);

        $this->actingAs($user);

        Livewire::test('pages::reports.index')
            ->set('status', ReportStatus::Closed->value)
            ->set('startDate', '2026-10-01')
            ->call('applyFilters')
            ->call('resetFilters')
            ->assertSet('status', '')
            ->assertSet('startDate', '')
            ->assertSet('endDate', '')
            ->assertSee('AIR-261011-001')
            ->assertSee('AIR-261011-002')
            ->assertSee('2 reports');
    }

    public function test_applying_filters_returns_to_the_first_page(): void
    {
        $user = User::factory()->create();

        Report::factory()->count(11)->for($user, 'resident')->create(['status' => ReportStatus::Pending]);
        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261011-999', 'status' => ReportStatus::Closed]);

        $this->actingAs($user);

        Livewire::test('pages::reports.index')
            ->call('gotoPage', 2)
            ->set('status', ReportStatus::Closed->value)
            ->call('applyFilters')
            ->assertSee('AIR-261011-999')
            ->assertSee('1 report');
    }

    public function test_applied_filters_cannot_be_changed_from_the_browser(): void
    {
        $this->actingAs(User::factory()->create());

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test('pages::reports.index')->set('applied.startDate', 'not-a-date');
    }
}
