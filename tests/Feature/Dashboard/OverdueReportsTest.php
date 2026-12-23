<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * PBI-43: As an officer, I want to see reports past their handling deadline and the average handling time.
 */
class OverdueReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $officer;

    private IssueCategory $pipeLeak;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-09 03:00:00');

        $this->officer = User::factory()->create(['role' => 'officer', 'region_id' => Region::factory()]);
        $this->pipeLeak = IssueCategory::factory()->create(['name' => 'Pipe Leak', 'target_hours' => 12]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Create a report that moved through the given statuses at the given times.
     *
     * @param  array<string, string>  $changes  [status value => time]
     */
    private function reportWithHistory(string $ticket, ReportStatus $status, array $changes, ?IssueCategory $category = null): Report
    {
        $report = Report::factory()
            ->for($category ?? $this->pipeLeak, 'category')
            ->create([
                'ticket_number' => $ticket,
                'region_id' => $this->officer->region_id,
                'status' => $status,
                'created_at' => '2026-12-01 00:00:00',
            ]);

        $from = ReportStatus::Pending;

        foreach ($changes as $to => $time) {
            $history = ReportStatusHistory::create([
                'report_id' => $report->id,
                'changed_by' => $this->officer->id,
                'from_status' => $from,
                'to_status' => ReportStatus::from($to),
            ]);
            $history->forceFill(['created_at' => $time])->save();

            $from = ReportStatus::from($to);
        }

        return $report;
    }

    public function test_officer_sees_reports_still_being_handled_after_the_deadline(): void
    {
        // Accepted 2026-12-08 10:00, 12 target hours → deadline 22:00, now 03:00 next day → 5 hours late.
        $this->reportWithHistory('AIR-261208-001', ReportStatus::InProgress, [
            'accepted' => '2026-12-08 10:00:00',
            'assigned' => '2026-12-08 11:00:00',
            'in_progress' => '2026-12-08 12:00:00',
        ]);

        // Accepted 2026-12-08 20:00 → deadline 2026-12-09 08:00, still on time.
        $this->reportWithHistory('AIR-261208-002', ReportStatus::Accepted, [
            'accepted' => '2026-12-08 20:00:00',
        ]);

        $response = $this->actingAs($this->officer)
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertViewHas('overdueCount', 1)
            ->assertSee('AIR-261208-001')
            ->assertDontSee('AIR-261208-002')
            ->assertSee('09 Dec 2026, 05:00 WIB')
            ->assertSee('5.0 hrs');

        $row = $response->viewData('overdueReports')->first();
        $this->assertSame('AIR-261208-001', $row['report']->ticket_number);
        $this->assertSame(5.0, $row['hours_overdue']);
    }

    public function test_overdue_reports_are_listed_most_overdue_first_and_link_to_the_report(): void
    {
        $lessLate = $this->reportWithHistory('AIR-261207-001', ReportStatus::Assigned, [
            'accepted' => '2026-12-07 03:00:00',
        ]);
        $moreLate = $this->reportWithHistory('AIR-261205-001', ReportStatus::Accepted, [
            'accepted' => '2026-12-05 03:00:00',
        ]);

        $this->actingAs($this->officer)
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertViewHas('overdueCount', 2)
            ->assertSeeInOrder(['AIR-261205-001', 'AIR-261207-001'])
            ->assertSee('3 d 12 hrs')
            ->assertSee('1 d 12 hrs')
            ->assertSee(route('officer.reports.show', $moreLate), false)
            ->assertSee(route('officer.reports.show', $lessLate), false);
    }

    public function test_finished_or_unverified_reports_are_never_overdue(): void
    {
        foreach ([ReportStatus::Pending, ReportStatus::Completed, ReportStatus::Closed, ReportStatus::Rejected, ReportStatus::Cancelled] as $i => $status) {
            $this->reportWithHistory('AIR-261201-00'.$i, $status, ['accepted' => '2026-12-01 01:00:00']);
        }

        $this->actingAs($this->officer)
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertViewHas('overdueCount', 0)
            ->assertSee('No reports are past their handling deadline.');
    }

    public function test_deadline_uses_the_issue_category_target_hours(): void
    {
        $slowCategory = IssueCategory::factory()->create(['name' => 'Low Pressure', 'target_hours' => 72]);

        // Accepted 20 hours ago: late for a 12-hour category, on time for a 72-hour category.
        $this->reportWithHistory('AIR-261208-010', ReportStatus::Accepted, ['accepted' => '2026-12-08 07:00:00']);
        $this->reportWithHistory('AIR-261208-011', ReportStatus::Accepted, ['accepted' => '2026-12-08 07:00:00'], $slowCategory);

        $this->actingAs($this->officer)
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertViewHas('overdueCount', 1)
            ->assertSee('AIR-261208-010')
            ->assertDontSee('AIR-261208-011');
    }

    public function test_reports_without_an_accepted_history_count_from_submission(): void
    {
        Report::factory()->for($this->pipeLeak, 'category')->create([
            'ticket_number' => 'AIR-261201-099',
            'status' => ReportStatus::InProgress,
            'created_at' => '2026-12-08 00:00:00',
        ]);

        $this->actingAs($this->officer)
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertViewHas('overdueCount', 1)
            ->assertSee('AIR-261201-099')
            ->assertSee('15.0 hrs');
    }

    public function test_officer_sees_the_average_time_from_acceptance_to_repair_completion(): void
    {
        $this->reportWithHistory('AIR-261202-001', ReportStatus::Closed, [
            'accepted' => '2026-12-02 00:00:00',
            'completed' => '2026-12-02 10:00:00',
            'closed' => '2026-12-03 00:00:00',
        ]);
        $this->reportWithHistory('AIR-261203-001', ReportStatus::Completed, [
            'accepted' => '2026-12-03 00:00:00',
            'completed' => '2026-12-03 20:00:00',
        ]);
        // Not completed yet: left out of the average.
        $this->reportWithHistory('AIR-261204-001', ReportStatus::InProgress, [
            'accepted' => '2026-12-04 00:00:00',
        ]);

        $this->actingAs($this->officer)
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertViewHas('averageHandling', ['hours' => 15.0, 'reports' => 2])
            ->assertSee('15.0 hrs')
            ->assertSee('Based on 2 reports that reached Repair Completed.');
    }

    public function test_average_handling_time_shows_a_dash_when_no_report_is_completed(): void
    {
        $this->reportWithHistory('AIR-261208-020', ReportStatus::Accepted, ['accepted' => '2026-12-08 20:00:00']);

        $this->actingAs($this->officer)
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertViewHas('averageHandling', ['hours' => null, 'reports' => 0])
            ->assertSee('No reports have reached Repair Completed yet.');
    }

    public function test_only_the_ten_most_overdue_reports_are_listed(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->reportWithHistory(sprintf('AIR-261201-%03d', $i), ReportStatus::Accepted, [
                'accepted' => Carbon::parse('2026-12-01 00:00:00')->addHours($i)->toDateTimeString(),
            ]);
        }

        $this->actingAs($this->officer)
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertViewHas('overdueCount', 12)
            ->assertViewHas('overdueReports', fn ($rows) => $rows->count() === 10)
            ->assertSee('Showing the 10 most overdue of 12')
            ->assertSee('AIR-261201-001')
            ->assertDontSee('AIR-261201-012');
    }

    public function test_officer_cannot_follow_an_overdue_link_outside_their_region(): void
    {
        $report = $this->reportWithHistory('AIR-261205-020', ReportStatus::Accepted, [
            'accepted' => '2026-12-05 10:00:00',
        ]);
        $this->officer->update(['region_id' => Region::factory()->create()->id]);

        $this->actingAs($this->officer)->get(route('officer.dashboard'))
            ->assertSee($report->ticket_number)
            ->assertDontSee(route('officer.reports.show', $report), false);
    }

    public function test_admin_sees_overdue_reports_without_officer_links(): void
    {
        $report = $this->reportWithHistory('AIR-261205-001', ReportStatus::Accepted, ['accepted' => '2026-12-05 03:00:00']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('overdueCount', 1)
            ->assertSee('AIR-261205-001')
            ->assertDontSee(route('officer.reports.show', $report), false);
    }

    public function test_technicians_cannot_see_overdue_reports(): void
    {
        $this->reportWithHistory('AIR-261205-001', ReportStatus::Accepted, ['accepted' => '2026-12-05 03:00:00']);

        $this->actingAs(User::factory()->create(['role' => 'technician']))
            ->get(route('officer.dashboard'))
            ->assertForbidden()
            ->assertDontSee('AIR-261205-001');
    }
}
