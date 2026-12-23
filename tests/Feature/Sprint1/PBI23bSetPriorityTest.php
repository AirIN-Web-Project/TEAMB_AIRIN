<?php

namespace Tests\Feature\Sprint1;

use App\Enums\ReportStatus;

class PBI23bSetPriorityTest extends PbiReportVerificationTestCase
{
    public function test_officer_selected_priority_is_saved_when_accepting_a_report(): void
    {
        $report = $this->pendingReport();

        $this->actingAs($this->officer)
            ->post(route('officer.reports.accept', $report), ['priority' => 'urgent'])
            ->assertRedirect(route('officer.reports.show', $report));

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => ReportStatus::Accepted->value,
            'priority' => 'urgent',
        ]);
    }

    public function test_priority_is_required_and_must_be_an_allowed_value(): void
    {
        $report = $this->pendingReport();

        $this->actingAs($this->officer)
            ->post(route('officer.reports.accept', $report), [])
            ->assertSessionHasErrors('priority');

        $this->post(route('officer.reports.accept', $report), ['priority' => 'critical'])
            ->assertSessionHasErrors('priority');

        $this->assertSame(ReportStatus::Pending, $report->fresh()->status);
    }
}
