<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\Task;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Tests\TestCase;

class TechnicianTaskTest extends TestCase
{
    use RefreshDatabase;

    private Region $district;

    private Region $subDistrict;

    private Region $unit;

    private IssueCategory $category;

    private User $resident;

    private User $officer;

    private User $techUser;

    private Technician $technician;

    protected function setUp(): void
    {
        parent::setUp();

        $this->district = Region::create([
            'code' => 'CLD-T',
            'name' => 'Cilodong Test',
            'level' => 'district',
        ]);

        $this->subDistrict = Region::create([
            'parent_id' => $this->district->id,
            'code' => 'CLD-T-01',
            'name' => 'Sukamaju Test',
            'level' => 'sub_district',
        ]);

        $this->unit = Region::create([
            'parent_id' => $this->subDistrict->id,
            'code' => 'CLD-T-01-0104',
            'name' => 'RT 01/RW 04',
            'level' => 'neighborhood_unit',
        ]);

        $this->category = IssueCategory::create([
            'name' => 'Smelly water test',
            'description' => 'Unusual odor in tap water',
            'default_priority' => 'urgent',
            'target_hours' => 6,
            'is_active' => true,
        ]);

        $this->resident = User::factory()->create([
            'name' => 'Rudi Hartono',
            'phone' => '081234562741',
            'role' => 'resident',
            'region_id' => $this->unit->id,
            'is_active' => true,
        ]);

        $this->officer = User::factory()->create([
            'name' => 'Budi Santoso',
            'role' => 'officer',
            'is_active' => true,
        ]);

        $this->techUser = User::factory()->create([
            'name' => 'Andi Saputra',
            'role' => 'technician',
            'is_active' => true,
        ]);

        $this->technician = Technician::create([
            'user_id' => $this->techUser->id,
            'name' => $this->techUser->name,
            'email' => $this->techUser->email,
            'region_id' => $this->unit->id,
            'is_active' => true,
            'is_available' => true,
            'availability' => 'available',
            'max_active_tasks' => 3,
        ]);
    }

    public function test_pbi29_lists_only_own_tasks_sorted_with_dynamic_quota_and_priority_fallback(): void
    {
        $otherUser = User::factory()->create(['role' => 'technician', 'is_active' => true]);
        $otherTech = Technician::create([
            'user_id' => $otherUser->id,
            'name' => $otherUser->name,
            'email' => $otherUser->email,
            'region_id' => $this->unit->id,
            'is_active' => true,
            'is_available' => true,
            'availability' => 'available',
            'max_active_tasks' => 3,
        ]);

        $reportNullPriority = Report::create([
            'ticket_number' => 'AIR-TEST-001',
            'resident_id' => $this->resident->id,
            'region_id' => $this->unit->id,
            'category_id' => $this->category->id,
            'description' => 'Water smells strongly of rust.',
            'address' => 'Jl. Kenanga No. 5',
            'priority' => null, // falls back to category urgent
            'status' => 'assigned',
        ]);

        $laterReport = Report::create([
            'ticket_number' => 'AIR-TEST-002',
            'resident_id' => $this->resident->id,
            'region_id' => $this->unit->id,
            'category_id' => $this->category->id,
            'description' => 'Secondary report in progress.',
            'address' => 'Jl. Melati No. 2',
            'priority' => 'medium',
            'status' => 'in_progress',
        ]);

        $otherReport = Report::create([
            'ticket_number' => 'AIR-OTHER-999',
            'resident_id' => $this->resident->id,
            'region_id' => $this->unit->id,
            'category_id' => $this->category->id,
            'description' => 'Belongs to someone else.',
            'address' => 'Jl. Rahasia No. 9',
            'priority' => 'high',
            'status' => 'assigned',
        ]);

        Task::create([
            'report_id' => $laterReport->id,
            'technician_id' => $this->technician->id,
            'assigned_by' => $this->officer->id,
            'deadline' => now()->addHours(17),
            'status' => 'in_progress',
            'started_at' => now()->subHour(),
        ]);

        Task::create([
            'report_id' => $reportNullPriority->id,
            'technician_id' => $this->technician->id,
            'assigned_by' => $this->officer->id,
            'deadline' => now()->addHours(3),
            'status' => 'assigned',
        ]);

        Task::create([
            'report_id' => $otherReport->id,
            'technician_id' => $otherTech->id,
            'assigned_by' => $this->officer->id,
            'deadline' => now()->addHours(1),
            'status' => 'assigned',
        ]);

        $this->actingAs($this->techUser)
            ->get(route('technician.tasks.index'))
            ->assertOk()
            ->assertSee('2 active tasks')
            ->assertSee('limit 3')
            ->assertSee('Sub-district: Sukamaju Test')
            ->assertSee('Urgent')
            ->assertSeeInOrder(['AIR-TEST-001', 'AIR-TEST-002'])
            ->assertDontSee('AIR-OTHER-999');

        // Filtering by urgent includes the report inheriting category default_priority
        $this->actingAs($this->techUser)
            ->get(route('technician.tasks.index', ['priority' => 'urgent']))
            ->assertOk()
            ->assertSee('AIR-TEST-001')
            ->assertDontSee('AIR-TEST-002');
    }

    public function test_pbi30_shows_real_timeline_photo_metadata_and_blocks_unauthorized_or_cancelled_tasks(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('reports/smelly-tap.jpg', str_repeat('x', 2048));

        $report = Report::create([
            'ticket_number' => 'AIR-DETAIL-021',
            'resident_id' => $this->resident->id,
            'region_id' => $this->unit->id,
            'category_id' => $this->category->id,
            'description' => 'Tap water smells like rust since yesterday.',
            'address' => 'Jl. Kenanga No. 5, RT 01/RW 04',
            'photo_path' => 'reports/smelly-tap.jpg',
            'priority' => 'urgent',
            'status' => 'assigned',
        ]);

        ReportStatusHistory::create([
            'report_id' => $report->id,
            'changed_by' => $this->resident->id,
            'from_status' => null,
            'to_status' => ReportStatus::Pending,
        ]);

        ReportStatusHistory::create([
            'report_id' => $report->id,
            'changed_by' => $this->officer->id,
            'from_status' => ReportStatus::Pending,
            'to_status' => ReportStatus::Accepted,
            'note' => 'Accepted as urgent',
        ]);

        ReportStatusHistory::create([
            'report_id' => $report->id,
            'changed_by' => $this->officer->id,
            'from_status' => ReportStatus::Accepted,
            'to_status' => ReportStatus::Assigned,
        ]);

        $task = Task::create([
            'report_id' => $report->id,
            'technician_id' => $this->technician->id,
            'assigned_by' => $this->officer->id,
            'deadline' => now()->addHours(3),
            'status' => 'assigned',
        ]);

        $this->actingAs($this->techUser)
            ->get(route('technician.tasks.show', $task))
            ->assertOk()
            ->assertSee('Smelly water test in RT 01/RW 04, Sukamaju Test')
            ->assertSee('smelly-tap.jpg')
            ->assertSee('JPG')
            ->assertSee(Number::fileSize(2048, precision: 1))
            ->assertSee('0812-****-2741')
            ->assertSee('Budi Santoso (officer)')
            ->assertSee(route('technician.tasks.photo', $task), false);

        // Authorized photo streaming works
        $this->actingAs($this->techUser)
            ->get(route('technician.tasks.photo', $task))
            ->assertOk();

        // Another technician cannot view task details or photo
        $otherUser = User::factory()->create(['role' => 'technician', 'is_active' => true]);
        Technician::create([
            'user_id' => $otherUser->id,
            'name' => $otherUser->name,
            'email' => $otherUser->email,
            'region_id' => $this->unit->id,
            'is_active' => true,
            'is_available' => true,
            'availability' => 'available',
            'max_active_tasks' => 3,
        ]);

        $this->actingAs($otherUser)
            ->get(route('technician.tasks.show', $task))
            ->assertRedirect(route('technician.tasks.index'))
            ->assertSessionHas('error', 'This task is no longer assigned to you.');

        $this->actingAs($otherUser)
            ->get(route('technician.tasks.photo', $task))
            ->assertForbidden();

        // Cancelled task is blocked
        $task->update(['status' => 'cancelled']);
        $this->actingAs($this->techUser)
            ->get(route('technician.tasks.show', $task))
            ->assertRedirect(route('technician.tasks.index'));
    }

    public function test_pbi31_start_task_updates_task_report_and_history_atomically(): void
    {
        $report = Report::create([
            'ticket_number' => 'AIR-START-031',
            'resident_id' => $this->resident->id,
            'region_id' => $this->unit->id,
            'category_id' => $this->category->id,
            'description' => 'Starting task test report.',
            'address' => 'Jl. Kenanga No. 5',
            'priority' => 'urgent',
            'status' => 'assigned',
        ]);

        $task = Task::create([
            'report_id' => $report->id,
            'technician_id' => $this->technician->id,
            'assigned_by' => $this->officer->id,
            'deadline' => now()->addHours(3),
            'status' => 'assigned',
        ]);

        $this->actingAs($this->techUser)
            ->patch(route('technician.tasks.start', $task))
            ->assertRedirect(route('technician.tasks.show', $task))
            ->assertSessionHas('success', 'Task has been marked as in progress.');

        $task->refresh();
        $report->refresh();

        $this->assertSame('in_progress', $task->status);
        $this->assertNotNull($task->started_at);
        $this->assertSame(ReportStatus::InProgress, $report->status);

        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $report->id,
            'changed_by' => $this->techUser->id,
            'from_status' => 'assigned',
            'to_status' => 'in_progress',
        ]);

        // Second start attempt is rejected
        $this->actingAs($this->techUser)
            ->patch(route('technician.tasks.start', $task))
            ->assertRedirect(route('technician.tasks.show', $task))
            ->assertSessionHas('error', 'Only assigned tasks can be marked as in progress.');
    }

    public function test_non_technician_cannot_access_technician_routes(): void
    {
        $this->actingAs($this->resident)
            ->get(route('technician.tasks.index'))
            ->assertForbidden();
    }
}
