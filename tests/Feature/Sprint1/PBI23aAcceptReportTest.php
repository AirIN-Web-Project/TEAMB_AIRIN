<?php

namespace Tests\Feature\Sprint1;

use App\Enums\ReportStatus;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;

class PBI23aAcceptReportTest extends PbiReportVerificationTestCase
{
    public function test_officer_can_accept_a_pending_report_and_it_leaves_the_queue(): void
    {
        $report = $this->pendingReport();

        $this->actingAs($this->officer)
            ->post(route('officer.reports.accept', $report), ['priority' => 'low'])
            ->assertRedirect(route('officer.reports.show', $report));

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => ReportStatus::Accepted->value,
            'verified_by' => $this->officer->id,
        ]);
        $this->assertNotNull($report->fresh()->verified_at);
        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $report->id,
            'changed_by' => $this->officer->id,
            'from_status' => ReportStatus::Pending->value,
            'to_status' => ReportStatus::Accepted->value,
        ]);
        $this->assertSame(0, Report::whereKey($report->id)
            ->whereIn('status', [ReportStatus::Pending->value, 'New'])->count());
    }

    public function test_opening_acceptance_confirmation_does_not_accept_the_report(): void
    {
        $report = $this->pendingReport();

        $this->actingAs($this->officer)
            ->get(route('officer.reports.show', $report))
            ->assertOk()
            ->assertSee('onclick="openModal(\'accept-modal\')"', false)
            ->assertSee('type="button"', false)
            ->assertSee('Confirm Report Acceptance')
            ->assertSee('type="submit" form="accept-report-form"', false);

        $this->assertSame(ReportStatus::Pending, $report->fresh()->status);
        $this->assertNull($report->fresh()->priority);
    }

    public function test_officer_cannot_accept_a_report_outside_their_assigned_region(): void
    {
        $outsideRegionReport = $this->pendingReport([
            'region_id' => Region::factory()->create()->id,
        ]);

        $this->actingAs($this->officer)
            ->get(route('reports.verification.details', $outsideRegionReport))
            ->assertNotFound();

        $this->post(route('officer.reports.accept', $outsideRegionReport), ['priority' => 'high'])
            ->assertNotFound();

        $this->assertSame(ReportStatus::Pending, $outsideRegionReport->fresh()->status);
        $this->assertSame(0, ReportStatusHistory::where('report_id', $outsideRegionReport->id)->count());
    }

    public function test_only_officers_can_open_the_verification_queue(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'resident']))
            ->get(route('reports.verification'))
            ->assertForbidden();

        $this->actingAs($this->officer)
            ->get(route('reports.verification'))
            ->assertOk();
    }
}
