<?php

namespace Tests\Browser;

use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\Task;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PBI29_ViewAssignedTasksList extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\TechnicianTaskSeeder::class);
    }

    /**
     * Positive Test: Technician can view their assigned tasks list sorted by earliest deadline.
     */
    public function test_technician_can_view_assigned_tasks_list(): void
    {
        $technicianUser = User::where('email', 'andi.teknisi@airin.id')->first();

        $this->browse(function (Browser $browser) use ($technicianUser) {
            $browser->loginAs($technicianUser)
                ->visit('/technician/tasks')
                ->assertSee('My repair tasks')
                ->assertSee('AIR-261010-021')
                ->assertSee('AIR-261008-012')
                ->assertSee('2 active tasks • limit 3')
                ->screenshot('pbi29-view-assigned-tasks-positive');
        });
    }

    /**
     * Positive Test: Technician can filter assigned tasks by status and priority.
     */
    public function test_technician_can_filter_assigned_tasks(): void
    {
        $technicianUser = User::where('email', 'andi.teknisi@airin.id')->first();

        $this->browse(function (Browser $browser) use ($technicianUser) {
            $browser->loginAs($technicianUser)
                ->visit('/technician/tasks')
                ->select('status', 'assigned')
                ->select('priority', 'urgent')
                ->press('Apply filters')
                ->assertSee('AIR-261010-021')
                ->assertDontSee('AIR-261008-012')
                ->screenshot('pbi29-filter-assigned-tasks-positive');
        });
    }

    /**
     * Negative Test: Technician cannot see tasks assigned to another technician.
     */
    public function test_technician_cannot_see_other_technicians_tasks(): void
    {
        $region = Region::first();
        $category = IssueCategory::first();
        $resident = User::where('role', 'resident')->first();
        $officer = User::where('role', 'officer')->first();

        $otherTechUser = User::create([
            'name' => 'Bambang Teknisi',
            'email' => 'bambang.teknisi@airin.id',
            'password' => Hash::make('password'),
            'role' => 'technician',
            'is_active' => true,
        ]);

        $otherTechnician = Technician::create([
            'user_id' => $otherTechUser->id,
            'name' => 'Bambang Teknisi',
            'email' => 'bambang.teknisi@airin.id',
            'region_id' => $region->id,
            'is_active' => true,
            'is_available' => true,
            'availability' => 'available',
            'max_active_tasks' => 3,
        ]);

        // $otherTechnician = Technician::create([
        //     'user_id' => $otherTechUser->id,
        //     'region_id' => $region->id,
        //     'availability' => 'available',
        //     'max_active_tasks' => 3,
        // ]);

        $otherReport = Report::create([
            'ticket_number' => 'AIR-999999-999',
            'resident_id' => $resident->id,
            'region_id' => $region->id,
            'category_id' => $category->id,
            'description' => 'Task belonging to another technician',
            'address' => 'Jl. Melati No. 99',
            'priority' => 'high',
            'status' => 'assigned',
        ]);

        Task::create([
            'report_id' => $otherReport->id,
            'technician_id' => $otherTechnician->id,
            'assigned_by' => $officer->id,
            'deadline' => now()->addHours(5),
            'status' => 'assigned',
        ]);

        $andiUser = User::where('email', 'andi.teknisi@airin.id')->first();

        $this->browse(function (Browser $browser) use ($andiUser) {
            $browser->loginAs($andiUser)
                ->visit('/technician/tasks')
                ->assertSee('AIR-261010-021')
                ->assertDontSee('AIR-999999-999')
                ->screenshot('pbi29-other-technician-task-hidden-negative');
        });
    }
}
