<?php

namespace Tests\Browser;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class StatusTimelineTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_tc_status_timeline_001_resident_views_their_report_timeline_and_details_in_wib(): void
    {
        $resident = User::factory()->create(['name' => 'Dina Pratiwi', 'role' => 'resident']);
        $officer = User::factory()->create(['name' => 'Arif Hidayat', 'role' => 'officer']);
        $technician = User::factory()->create(['name' => 'Budi Santoso', 'role' => 'technician']);

        $report = Report::factory()
            ->for($resident, 'resident')
            ->for(Region::factory()->state(['name' => 'Cilodong']), 'region')
            ->for(IssueCategory::factory()->state(['name' => 'Pipe Leak']), 'category')
            ->create([
                'ticket_number' => 'AIR-261008-011',
                'status' => ReportStatus::InProgress,
                'address' => 'Jl. Melati No. 18, RT 03/RW 02',
                'created_at' => '2026-10-08 00:45:00',
            ]);

        foreach ([
            [null, ReportStatus::Pending, $resident->id, '2026-10-08 00:45:00', 'Report submitted.'],
            [ReportStatus::Pending, ReportStatus::Accepted, $officer->id, '2026-10-08 02:10:00', 'Report verified and accepted.'],
            [ReportStatus::Accepted, ReportStatus::Assigned, $officer->id, '2026-10-08 03:00:00', 'Assigned to Budi Santoso.'],
            [ReportStatus::Assigned, ReportStatus::InProgress, $technician->id, '2026-10-09 01:30:00', 'Pipe repair started.'],
        ] as [$from, $to, $changedBy, $createdAt, $note]) {
            ReportStatusHistory::factory()->for($report)->create([
                'changed_by' => $changedBy,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'created_at' => $createdAt,
            ]);
        }

        $this->browse(function (Browser $browser) use ($resident, $report) {
            $browser->loginAs($resident)
                ->resize(1280, 800)
                ->visit('/reports')
                ->clickLink('Report History')
                ->waitFor('[data-test="report-row"]')
                ->assertSee('AIR-261008-011')
                ->click('[data-test="timeline-link"]')
                ->waitFor('[data-test="status-timeline-page"]')
                ->assertPathIs('/reports/'.$report->id.'/timeline')
                ->assertSee('Status timeline')
                ->assertSee('AIR-261008-011')
                ->assertSeeIn('[data-test="timeline-history"]', 'Pending Verification')
                ->assertSeeIn('[data-test="timeline-history"]', 'Accepted')
                ->assertSeeIn('[data-test="timeline-history"]', 'Assigned')
                ->assertSeeIn('[data-test="timeline-history"]', 'In Progress')
                ->assertSeeIn('[data-test="timeline-history"]', 'Dina Pratiwi')
                ->assertSeeIn('[data-test="timeline-history"]', 'Resident')
                ->assertSeeIn('[data-test="timeline-history"]', 'Arif Hidayat')
                ->assertSeeIn('[data-test="timeline-history"]', 'Officer')
                ->assertSeeIn('[data-test="timeline-history"]', 'Budi Santoso')
                ->assertSeeIn('[data-test="timeline-history"]', 'Technician')
                ->assertSeeIn('[data-test="timeline-history"]', 'Pipe repair started.')
                ->assertSeeIn('[data-test="timeline-history"]', '8 Oct 2026, 07:45 WIB')
                ->assertSeeIn('[data-test="timeline-history"]', '8 Oct 2026, 09:10 WIB')
                ->assertSeeIn('[data-test="timeline-history"]', '8 Oct 2026, 10:00 WIB')
                ->assertSeeIn('[data-test="timeline-history"]', '9 Oct 2026, 08:30 WIB')
                ->assertSeeIn('[data-test="ticket-number"]', 'AIR-261008-011')
                ->assertSee('Category')
                ->assertSee('Pipe Leak')
                ->assertSee('Region')
                ->assertSee('Cilodong')
                ->assertSee('Submitted')
                ->assertSee('8 Oct 2026, 07:45 WIB')
                ->assertSee('Reported by')
                ->assertSee('Dina Pratiwi')
                ->assertSee('Address')
                ->assertSee('Jl. Melati No. 18, RT 03/RW 02')
                ->screenshot('TC.StatusTimeline.001');

            $timeline = $browser->text('[data-test="timeline-history"]');
            $this->assertLessThan(strpos($timeline, 'Accepted'), strpos($timeline, 'Pending Verification'));
            $this->assertLessThan(strpos($timeline, 'Assigned'), strpos($timeline, 'Accepted'));
            $this->assertLessThan(strpos($timeline, 'In Progress'), strpos($timeline, 'Assigned'));
        });
    }

    public function test_tc_status_timeline_002_repair_completed_timeline_shows_the_review_section(): void
    {
        $resident = User::factory()->create(['name' => 'Dina Pratiwi', 'role' => 'resident']);
        $officer = User::factory()->create(['name' => 'Arif Hidayat', 'role' => 'officer']);
        $technician = User::factory()->create(['name' => 'Budi Santoso', 'role' => 'technician']);

        $report = Report::factory()
            ->for($resident, 'resident')
            ->for(Region::factory()->state(['name' => 'Cilodong']), 'region')
            ->for(IssueCategory::factory()->state(['name' => 'Pipe Leak']), 'category')
            ->create([
                'ticket_number' => 'AIR-261008-012',
                'status' => ReportStatus::Completed,
                'address' => 'Jl. Melati No. 18, RT 03/RW 02',
                'created_at' => '2026-10-08 00:45:00',
            ]);

        foreach ([
            [null, ReportStatus::Pending, $resident->id, '2026-10-08 00:45:00', 'Report submitted.'],
            [ReportStatus::Pending, ReportStatus::Accepted, $officer->id, '2026-10-08 02:10:00', 'Report verified and accepted.'],
            [ReportStatus::Accepted, ReportStatus::Assigned, $officer->id, '2026-10-08 03:00:00', 'Assigned to Budi Santoso.'],
            [ReportStatus::Assigned, ReportStatus::InProgress, $technician->id, '2026-10-09 01:30:00', 'Pipe repair started.'],
            [ReportStatus::InProgress, ReportStatus::Completed, $technician->id, '2026-10-12 05:22:00', 'Pipe repair completed.'],
        ] as [$from, $to, $changedBy, $createdAt, $note]) {
            ReportStatusHistory::factory()->for($report)->create([
                'changed_by' => $changedBy,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'created_at' => $createdAt,
            ]);
        }

        $this->browse(function (Browser $browser) use ($resident, $report) {
            $browser->loginAs($resident)
                ->resize(1280, 800)
                ->visit('/reports/'.$report->id.'/timeline')
                ->waitFor('[data-test="status-timeline-page"]')
                ->assertSee('Status timeline')
                ->assertSee('AIR-261008-012')
                ->assertSeeIn('[data-test="current-status"]', 'Repair Completed')
                ->assertSeeIn('[data-test="completion-banner"]', 'Repair completed')
                ->assertSeeIn('[data-test="completion-banner"]', 'Awaiting your confirmation')
                ->assertSeeIn('[data-test="history-count"]', '5 recorded updates')
                ->assertSeeIn('[data-test="timeline-history"]', 'Pending Verification')
                ->assertSeeIn('[data-test="timeline-history"]', 'Repair Completed')
                ->assertSeeIn('[data-test="review-repair-card"]', 'Review the repair')
                ->assertSeeIn('[data-test="review-repair-card"]', 'Budi Santoso')
                ->assertSee('Confirm Resolution')
                ->assertAttribute('[data-test="confirm-resolution"]', 'disabled', 'true')
                ->screenshot('TC.StatusTimeline.002');
        });
    }

    public function test_tc_status_timeline_003_resident_cannot_open_another_residents_timeline(): void
    {
        $resident = User::factory()->create(['name' => 'First Resident', 'role' => 'resident']);
        $report = Report::factory()->create(['ticket_number' => 'AIR-261008-013']);

        $this->browse(function (Browser $browser) use ($resident, $report) {
            $browser->loginAs($resident)
                ->resize(1280, 800)
                ->visit('/reports/'.$report->id.'/timeline')
                ->assertTitle('Forbidden')
                ->assertSee('403')
                ->assertDontSee('AIR-261008-013')
                ->screenshot('TC.StatusTimeline.003');
        });
    }

    public function test_tc_status_timeline_004_guest_is_redirected_to_login_from_the_report_timeline(): void
    {
        $report = Report::factory()->create(['ticket_number' => 'AIR-261008-014']);

        $this->browse(function (Browser $browser) use ($report) {
            $browser->logout()
                ->resize(1280, 800)
                ->visit('/reports/'.$report->id.'/timeline')
                ->assertPathIs('/login')
                ->assertSee('Sign In to Dashboard')
                ->assertDontSee('AIR-261008-014')
                ->screenshot('TC.StatusTimeline.004');
        });
    }
}
