<?php

namespace Tests\Browser;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-43: As an officer, I want to see reports past their handling deadline and the average handling time.
 */
class OverdueReportsTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * Create a report that moved through the given statuses, each a number of hours ago.
     *
     * @param  array<string, int>  $changes  [status value => hours ago]
     */
    private function reportWithHistory(User $officer, IssueCategory $category, string $ticket, ReportStatus $status, array $changes): Report
    {
        $report = Report::factory()->for($category, 'category')->create([
            'ticket_number' => $ticket,
            'status' => $status,
            'created_at' => now()->subDays(10),
        ]);

        $from = ReportStatus::Pending;

        foreach ($changes as $to => $hoursAgo) {
            $history = ReportStatusHistory::create([
                'report_id' => $report->id,
                'changed_by' => $officer->id,
                'from_status' => $from,
                'to_status' => ReportStatus::from($to),
            ]);
            $history->forceFill(['created_at' => now()->subHours($hoursAgo)])->save();

            $from = ReportStatus::from($to);
        }

        return $report;
    }

    public function test_officer_sees_overdue_reports_and_the_average_handling_time(): void
    {
        $officer = User::factory()->create(['name' => 'Budi Officer', 'role' => 'officer']);
        $pipeLeak = IssueCategory::factory()->create(['name' => 'Pipe Leak', 'target_hours' => 12]);

        // Accepted 20 hours ago with a 12-hour target: 8 hours overdue.
        $late = $this->reportWithHistory($officer, $pipeLeak, 'AIR-261208-001', ReportStatus::InProgress, [
            'accepted' => 20,
            'in_progress' => 18,
        ]);
        // Accepted 2 hours ago: still on time.
        $this->reportWithHistory($officer, $pipeLeak, 'AIR-261209-002', ReportStatus::Accepted, ['accepted' => 2]);
        // Completed 10 hours after acceptance.
        $this->reportWithHistory($officer, $pipeLeak, 'AIR-261205-003', ReportStatus::Completed, [
            'accepted' => 50,
            'completed' => 40,
        ]);

        $this->browse(function (Browser $browser) use ($officer, $late) {
            $browser->loginAs($officer)
                ->resize(1440, 1400)
                ->visit('/officer/dashboard')
                ->waitForText('Handling performance')
                ->assertSeeIn('@overdue-count', '1')
                ->assertSeeIn('@average-handling-time', '10.0 hrs')
                ->assertSeeIn('@overdue-table', 'AIR-261208-001')
                ->assertSeeIn('@overdue-table', 'In Progress')
                ->assertSeeIn('@overdue-table', '8.0 hrs')
                ->assertDontSee('AIR-261209-002')
                ->scrollIntoView('@overdue-card')
                ->screenshot('TC.Dashboard.006')
                ->clickLink('AIR-261208-001')
                ->assertPathIs('/officer/reports/'.$late->id);
        });
    }

    public function test_officer_sees_no_overdue_reports_when_every_report_is_on_time(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);
        $pipeLeak = IssueCategory::factory()->create(['name' => 'Pipe Leak', 'target_hours' => 12]);

        $this->reportWithHistory($officer, $pipeLeak, 'AIR-261209-010', ReportStatus::Assigned, ['accepted' => 3]);
        // Finished reports are never overdue, even long after the deadline.
        $this->reportWithHistory($officer, $pipeLeak, 'AIR-261201-011', ReportStatus::Closed, ['accepted' => 200]);

        $this->browse(function (Browser $browser) use ($officer) {
            $browser->loginAs($officer)
                ->resize(1440, 1400)
                ->visit('/officer/dashboard')
                ->waitForText('Handling performance')
                ->assertSeeIn('@overdue-count', '0')
                ->assertSeeIn('@no-overdue-reports', 'No reports are past their handling deadline.')
                ->assertMissing('@overdue-table')
                ->assertSeeIn('@average-handling-time', '–')
                ->scrollIntoView('@overdue-card')
                ->screenshot('TC.Dashboard.007');
        });
    }
}
