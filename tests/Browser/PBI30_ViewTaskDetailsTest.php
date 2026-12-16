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

class PBI30_ViewTaskDetailsTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\TechnicianTaskSeeder::class);
    }

    /**
     * Positive Test: Technician can view full task details, timeline, and masked reporter contact.
     */
    public function test_technician_can_view_task_details(): void
    {
        $technicianUser = User::where('email', 'andi.teknisi@airin.id')->first();

        $this->browse(function (Browser $browser) use ($technicianUser) {
            $browser->loginAs($technicianUser)
                ->visit('/technician/tasks')
                ->clickLink('Details')
                ->assertSee('Task details')
                ->assertSee('Task information')
                ->assertSee('AIR-261010-021')
                ->assertSee('Task progress')
                ->assertSee('Reporter contact')
                ->assertSee('0812-****-2741')
                ->screenshot('pbi30-view-task-details-positive');
        });
    }

    /**
     * Negative Test: Technician is redirected with an error if accessing another technician's task.
     */
    public function test_technician_cannot_access_unassigned_task_details(): void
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
            'ticket_number' => 'AIR-888888-888',
            'resident_id' => $resident->id,
            'region_id' => $region->id,
            'category_id' => $category->id,
            'description' => 'Unauthorized task details test',
            'address' => 'Jl. Anggrek No. 88',
            'priority' => 'medium',
            'status' => 'assigned',
        ]);

        $otherTask = Task::create([
            'report_id' => $otherReport->id,
            'technician_id' => $otherTechnician->id,
            'assigned_by' => $officer->id,
            'deadline' => now()->addHours(8),
            'status' => 'assigned',
        ]);

        $andiUser = User::where('email', 'andi.teknisi@airin.id')->first();

        $this->browse(function (Browser $browser) use ($andiUser, $otherTask) {
            $browser->loginAs($andiUser)
                ->visit('/technician/tasks/' . $otherTask->id)
                ->assertPathIs('/technician/tasks')
                ->assertSee('This task is no longer assigned to you.')
                ->screenshot('pbi30-unauthorized-task-details-negative');
        });
    }
}
