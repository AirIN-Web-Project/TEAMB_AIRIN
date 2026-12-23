<?php

namespace Tests\Feature\Sprint1;

use App\Enums\ReportStatus;
use App\Models\Report;

class PBI24RejectReportTest extends PbiReportVerificationTestCase
{
    public function test_officer_can_reject_a_pending_report_and_the_reason_is_saved(): void
    {
        $report = $this->pendingReport();
        $reason = 'Location details could not be verified.';

        $this->actingAs($this->officer)
            ->post(route('officer.reports.reject', $report), ['rejection_reason' => $reason])
            ->assertRedirect(route('officer.reports.show', $report));

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => ReportStatus::Rejected->value,
            'rejection_reason' => $reason,
            'verified_by' => $this->officer->id,
        ]);
        $this->assertNotNull($report->fresh()->verified_at);
        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $report->id,
            'changed_by' => $this->officer->id,
            'from_status' => ReportStatus::Pending->value,
            'to_status' => ReportStatus::Rejected->value,
            'note' => $reason,
        ]);
        $this->assertSame(0, Report::whereKey($report->id)
            ->whereIn('status', [ReportStatus::Pending->value, 'New'])->count());
    }

    public function test_opening_rejection_confirmation_does_not_reject_the_report(): void
    {
        $report = $this->pendingReport();

        $this->actingAs($this->officer)
            ->get(route('officer.reports.show', $report))
            ->assertOk()
            ->assertSee('onclick="openModal(\'reject-modal\')"', false)
            ->assertSee('type="button"', false)
            ->assertSee('Confirm Report Rejection')
            ->assertSee('type="submit" form="reject-report-form"', false);

        $this->assertSame(ReportStatus::Pending, $report->fresh()->status);
        $this->assertNull($report->fresh()->rejection_reason);
    }

    public function test_rejection_reason_is_required_and_must_be_descriptive(): void
    {
        $report = $this->pendingReport();

        $this->actingAs($this->officer)
            ->post(route('officer.reports.reject', $report), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        $this->post(route('officer.reports.reject', $report), ['rejection_reason' => 'Nope'])
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame(ReportStatus::Pending, $report->fresh()->status);
    }
}
