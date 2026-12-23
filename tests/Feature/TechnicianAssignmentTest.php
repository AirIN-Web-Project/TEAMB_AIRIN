<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Livewire\TechnicianAssignmentManage;
use App\Livewire\TechnicianAssignments;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TechnicianAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private Region $regionA;

    private Region $regionB;

    private IssueCategory $category;

    private User $officer;

    private User $resident;

    private Technician $techAvailableA1;

    private Technician $techAvailableA2;

    private Technician $techUnavailableA;

    private Technician $techRegionB;

    private Report $acceptedReport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->regionA = Region::factory()->create(['name' => 'Kebayoran Baru']);
        $this->regionB = Region::factory()->create(['name' => 'Cilandak']);

        $this->category = IssueCategory::factory()->create([
            'name' => 'Pipe leak',
            'default_priority' => 'high',
            'target_hours' => 12,
            'is_active' => true,
        ]);

        $this->officer = User::factory()->create([
            'name' => 'Budi Officer',
            'role' => 'officer',
            'region_id' => $this->regionA->id,
            'is_active' => true,
        ]);

        $this->resident = User::factory()->create([
            'name' => 'Rina Resident',
            'role' => 'resident',
            'region_id' => $this->regionA->id,
            'is_active' => true,
        ]);

        $this->techAvailableA1 = Technician::factory()->create([
            'name' => 'Andi Tech',
            'region_id' => $this->regionA->id,
            'is_active' => true,
            'is_available' => true,
            'availability' => 'available',
            'max_active_tasks' => 3,
        ]);

        $this->techAvailableA2 = Technician::factory()->create([
            'name' => 'Rizky Tech',
            'region_id' => $this->regionA->id,
            'is_active' => true,
            'is_available' => true,
            'availability' => 'available',
            'max_active_tasks' => 3,
        ]);

        $this->techUnavailableA = Technician::factory()->unavailable()->create([
            'name' => 'Dika Unavailable',
            'region_id' => $this->regionA->id,
            'is_active' => true,
            'max_active_tasks' => 3,
        ]);

        $this->techRegionB = Technician::factory()->create([
            'name' => 'Fajar Cilandak',
            'region_id' => $this->regionB->id,
            'is_active' => true,
            'is_available' => true,
            'availability' => 'available',
            'max_active_tasks' => 3,
        ]);

        $this->acceptedReport = Report::factory()->create([
            'ticket_number' => 'AIR-261222-001',
            'resident_id' => $this->resident->id,
            'region_id' => $this->regionA->id,
            'category_id' => $this->category->id,
            'title' => 'Main pipe leak on Jl. Wijaya',
            'description' => 'Water leaking heavily from main pipe.',
            'status' => ReportStatus::Accepted,
            'priority' => 'high',
        ]);
    }

    public function test_non_officer_cannot_access_technician_assignments(): void
    {
        $this->actingAs($this->resident)
            ->get(route('officer.assignments.index'))
            ->assertForbidden();
    }

    /**
     * PBI 25: Officer sees technicians available in the report's region.
     */
    public function test_officer_sees_only_available_technicians_in_report_region(): void
    {
        $this->actingAs($this->officer);

        Livewire::test(TechnicianAssignmentManage::class, ['report' => $this->acceptedReport])
            ->assertSee('Andi Tech')
            ->assertSee('Rizky Tech')
            ->assertDontSee('Dika Unavailable')
            ->assertDontSee('Fajar Cilandak')
            ->set('onlyAvailable', false)
            ->assertSee('Dika Unavailable')
            ->assertDontSee('Fajar Cilandak');
    }

    /**
     * PBI 26: Officer can assign a technician and set a handling deadline.
     */
    public function test_officer_can_assign_available_technician_with_handling_deadline(): void
    {
        $this->actingAs($this->officer);

        $deadline = now()->addHours(10)->format('Y-m-d\TH:i');

        Livewire::test(TechnicianAssignmentManage::class, ['report' => $this->acceptedReport])
            ->call('selectTechnician', $this->techAvailableA1->id)
            ->set('deadline', $deadline)
            ->call('assignTechnician')
            ->assertHasNoErrors()
            ->assertSee('Technician assigned successfully');

        $this->acceptedReport->refresh();

        $this->assertEquals(ReportStatus::Assigned, $this->acceptedReport->status);
        $this->assertEquals($this->techAvailableA1->user_id, $this->acceptedReport->technician_id);
        $this->assertDatabaseHas('report_assignments', [
            'report_id' => $this->acceptedReport->id,
            'technician_id' => $this->techAvailableA1->id,
            'assigned_by' => $this->officer->id,
            'status' => ReportAssignment::STATUS_ACTIVE,
        ]);

        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $this->acceptedReport->id,
            'changed_by' => $this->officer->id,
            'from_status' => ReportStatus::Accepted->value,
            'to_status' => ReportStatus::Assigned->value,
        ]);

        $assignment = $this->acceptedReport->activeAssignment()->firstOrFail();
        $task = $assignment->task()->firstOrFail();
        $this->actingAs($this->techAvailableA1->user)
            ->get(route('technician.tasks.index'))
            ->assertOk()
            ->assertSee($this->acceptedReport->ticket_number);
        $this->patch(route('technician.tasks.start', $task))->assertRedirect(route('technician.tasks.show', $task));
        $this->get(route('technician.tasks.show', $task))
            ->assertSee(route('technician.tasks.complete', $this->acceptedReport), escape: false)
            ->assertSee(route('technician.tasks.postpone', $this->acceptedReport), escape: false);

        Livewire::test('pages::technician.tasks.postpone', ['report' => $this->acceptedReport->fresh()])
            ->set('reason', 'Materials are not available.')
            ->call('postpone')->assertHasNoErrors();

        $this->assertSame('postponed', $task->fresh()->status);
        $this->assertSame(ReportAssignment::STATUS_POSTPONED, $assignment->fresh()->status);

        $this->actingAs($this->officer);
        Livewire::test(TechnicianAssignmentManage::class, ['report' => $this->acceptedReport->fresh()])
            ->call('selectTechnician', $this->techAvailableA2->id)
            ->set('deadline', $deadline)
            ->call('assignTechnician')->assertHasNoErrors();

        $replacement = $this->acceptedReport->activeAssignment()->firstOrFail();
        $replacementTask = $replacement->task()->firstOrFail();
        $this->assertSame($this->techAvailableA2->id, $replacementTask->technician_id);

        Storage::fake('local');
        $this->actingAs($this->techAvailableA2->user)
            ->patch(route('technician.tasks.start', $replacementTask))
            ->assertRedirect(route('technician.tasks.show', $replacementTask));
        Livewire::test('pages::technician.tasks.complete', ['report' => $this->acceptedReport->fresh()])
            ->set('notes', 'The pipe was replaced and tested.')
            ->set('photo', UploadedFile::fake()->image('proof.jpg'))
            ->call('complete')->assertHasNoErrors();

        $this->assertSame('completed', $replacementTask->fresh()->status);
        $this->assertSame(ReportAssignment::STATUS_COMPLETED, $replacement->fresh()->status);
        $this->assertSame(ReportStatus::Completed, $this->acceptedReport->fresh()->status);
        $this->assertFalse($this->acceptedReport->activeAssignment()->exists());
    }

    /**
     * PBI 26: Handling deadline must be in the future.
     */
    public function test_assignment_requires_future_handling_deadline(): void
    {
        $this->actingAs($this->officer);

        Livewire::test(TechnicianAssignmentManage::class, ['report' => $this->acceptedReport])
            ->set('selectedTechnicianId', $this->techAvailableA1->id)
            ->set('deadline', now()->subHour()->format('Y-m-d\TH:i'))
            ->call('assignTechnician')
            ->assertHasErrors(['deadline']);

        $this->assertDatabaseCount('report_assignments', 0);
    }

    /**
     * PBI 27: Officer can replace a technician if they are unavailable.
     */
    public function test_officer_can_replace_unavailable_technician(): void
    {
        $this->actingAs($this->officer);

        $oldAssignment = ReportAssignment::create([
            'report_id' => $this->acceptedReport->id,
            'technician_id' => $this->techUnavailableA->id,
            'assigned_by' => $this->officer->id,
            'deadline' => now()->addHours(12),
            'status' => ReportAssignment::STATUS_ACTIVE,
        ]);
        $this->acceptedReport->update(['status' => ReportStatus::Assigned->value]);

        Livewire::test(TechnicianAssignmentManage::class, ['report' => $this->acceptedReport])
            ->assertSee('Technician Unavailable')
            ->set('replacementTechnicianId', $this->techAvailableA2->id)
            ->set('replacementReason', 'Assigned technician is currently on sick leave.')
            ->set('replacementDeadline', now()->addHours(16)->format('Y-m-d\TH:i'))
            ->call('replaceTechnician')
            ->assertHasNoErrors()
            ->assertSee('Technician replaced successfully');

        $oldAssignment->refresh();
        $this->assertEquals(ReportAssignment::STATUS_REPLACED, $oldAssignment->status);
        $this->assertEquals('Assigned technician is currently on sick leave.', $oldAssignment->replacement_reason);
        $this->assertNotNull($oldAssignment->replaced_by_assignment_id);
        $this->assertEquals($this->techAvailableA2->user_id, $this->acceptedReport->fresh()->technician_id);

        $this->assertDatabaseHas('report_assignments', [
            'report_id' => $this->acceptedReport->id,
            'technician_id' => $this->techAvailableA2->id,
            'status' => ReportAssignment::STATUS_ACTIVE,
        ]);

        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $this->acceptedReport->id,
            'to_status' => ReportStatus::Assigned->value,
        ]);
    }

    /**
     * PBI 28: Officer is prevented from assigning a technician who reached active task limit.
     */
    public function test_officer_cannot_assign_technician_who_reached_active_task_limit(): void
    {
        $this->actingAs($this->officer);

        $this->techAvailableA1->update(['max_active_tasks' => 2]);

        for ($i = 1; $i <= 2; $i++) {
            $otherReport = Report::factory()->create([
                'region_id' => $this->regionA->id,
                'category_id' => $this->category->id,
                'status' => ReportStatus::Assigned,
            ]);

            ReportAssignment::create([
                'report_id' => $otherReport->id,
                'technician_id' => $this->techAvailableA1->id,
                'assigned_by' => $this->officer->id,
                'deadline' => now()->addHours(12),
                'status' => ReportAssignment::STATUS_ACTIVE,
            ]);
        }

        Livewire::test(TechnicianAssignmentManage::class, ['report' => $this->acceptedReport])
            ->assertSee('Task Limit Reached (2/2)')
            ->set('selectedTechnicianId', $this->techAvailableA1->id)
            ->set('deadline', now()->addHours(10)->format('Y-m-d\TH:i'))
            ->call('assignTechnician')
            ->assertHasErrors(['technician_id']);

        $this->assertEquals(ReportStatus::Accepted, $this->acceptedReport->fresh()->status);
    }

    /**
     * PBI 28: Officer cannot replace with a technician who reached active task limit or is from another region.
     */
    public function test_officer_cannot_assign_technician_from_different_region_or_unavailable(): void
    {
        $this->actingAs($this->officer);

        Livewire::test(TechnicianAssignmentManage::class, ['report' => $this->acceptedReport])
            ->set('selectedTechnicianId', $this->techRegionB->id)
            ->set('deadline', now()->addHours(10)->format('Y-m-d\TH:i'))
            ->call('assignTechnician')
            ->assertHasErrors(['technician_id']);

        Livewire::test(TechnicianAssignmentManage::class, ['report' => $this->acceptedReport])
            ->set('selectedTechnicianId', $this->techUnavailableA->id)
            ->set('deadline', now()->addHours(10)->format('Y-m-d\TH:i'))
            ->call('assignTechnician')
            ->assertHasErrors(['technician_id']);
    }

    /**
     * Queue filtering: Officer can filter Technician Assignments list by status and region.
     */
    public function test_officer_can_filter_technician_assignments_queue(): void
    {
        $this->actingAs($this->officer);

        $assignedReport = Report::factory()->create([
            'ticket_number' => 'AIR-261222-002',
            'region_id' => $this->regionA->id,
            'category_id' => $this->category->id,
            'title' => 'Needs replacement report',
            'status' => ReportStatus::Assigned,
        ]);

        ReportAssignment::create([
            'report_id' => $assignedReport->id,
            'technician_id' => $this->techUnavailableA->id,
            'assigned_by' => $this->officer->id,
            'deadline' => now()->addHours(12),
            'status' => ReportAssignment::STATUS_ACTIVE,
        ]);

        Livewire::test(TechnicianAssignments::class)
            ->assertSee('AIR-261222-001')
            ->assertSee('AIR-261222-002')
            ->set('statusFilter', 'needs_replacement')
            ->call('applyFilters')
            ->assertSee('AIR-261222-002')
            ->assertDontSee('AIR-261222-001')
            ->call('resetFilters')
            ->assertSee('AIR-261222-001')
            ->assertSee('AIR-261222-002');
    }
}
