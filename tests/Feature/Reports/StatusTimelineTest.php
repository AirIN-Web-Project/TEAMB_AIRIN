<?php

namespace Tests\Feature\Reports;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusTimelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_sees_own_timeline_in_oldest_first_order(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $officer = User::factory()->create(['role' => 'officer']);
        $technician = User::factory()->create(['role' => 'technician', 'name' => 'Budi Santoso']);
        $report = Report::factory()
            ->for($resident, 'resident')
            ->for(Region::factory()->state(['name' => 'Cilodong']), 'region')
            ->for(IssueCategory::factory()->state(['name' => 'Pipe Leak']), 'category')
            ->create([
                'ticket_number' => 'AIR-261008-012',
                'status' => ReportStatus::Completed,
                'created_at' => '2026-10-08 00:45:00',
            ]);

        ReportStatusHistory::factory()->for($report)->create([
            'changed_by' => $resident->id,
            'from_status' => null,
            'to_status' => ReportStatus::Pending,
            'created_at' => '2026-10-08 00:45:00',
        ]);
        ReportStatusHistory::factory()->for($report)->create([
            'changed_by' => $officer->id,
            'from_status' => ReportStatus::Pending,
            'to_status' => ReportStatus::Accepted,
            'created_at' => '2026-10-08 02:10:00',
        ]);
        ReportStatusHistory::factory()->for($report)->create([
            'changed_by' => $officer->id,
            'from_status' => ReportStatus::Accepted,
            'to_status' => ReportStatus::Assigned,
            'created_at' => '2026-10-08 03:00:00',
        ]);
        ReportStatusHistory::factory()->for($report)->create([
            'changed_by' => $technician->id,
            'from_status' => ReportStatus::Assigned,
            'to_status' => ReportStatus::InProgress,
            'created_at' => '2026-10-09 01:30:00',
        ]);
        ReportStatusHistory::factory()->for($report)->create([
            'changed_by' => $technician->id,
            'from_status' => ReportStatus::InProgress,
            'to_status' => ReportStatus::Completed,
            'created_at' => '2026-10-12 05:22:00',
        ]);

        $this->actingAs($resident)
            ->get(route('reports.timeline', $report))
            ->assertOk()
            ->assertSee('Status timeline')
            ->assertSee('AIR-261008-012')
            ->assertSee('5 recorded updates')
            ->assertSeeInOrder([
                'Pending Verification',
                'Accepted',
                'Assigned',
                'In Progress',
                'Repair Completed',
            ])
            ->assertSee('Budi Santoso')
            ->assertSee('Repair completed')
            ->assertSee('Confirm Resolution')
            ->assertSee('Next: resident confirmation. Closed has not been recorded yet.')
            ->assertSee('data-test="confirm-resolution"', false);
    }

    public function test_other_resident_cannot_open_the_timeline(): void
    {
        $report = Report::factory()->create();

        $this->actingAs(User::factory()->create(['role' => 'resident']))
            ->get(route('reports.timeline', $report))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $report = Report::factory()->create();

        $this->get(route('reports.timeline', $report))
            ->assertRedirect(route('login'));
    }
}
