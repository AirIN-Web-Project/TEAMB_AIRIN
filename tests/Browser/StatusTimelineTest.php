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

    public function test_resident_opens_the_completed_report_timeline(): void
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
                ->assertSeeIn('[data-test="history-count"]', '5 recorded updates')
                ->assertSeeIn('[data-test="timeline-history"]', 'Pending Verification')
                ->assertSeeIn('[data-test="timeline-history"]', 'Repair Completed')
                ->assertSeeIn('[data-test="review-repair-card"]', 'Budi Santoso')
                ->assertSee('Confirm Resolution')
                ->assertAttribute('[data-test="confirm-resolution"]', 'disabled', 'true')
                ->screenshot('TC-UC14-PBI35-M-01');
        });
    }
}
