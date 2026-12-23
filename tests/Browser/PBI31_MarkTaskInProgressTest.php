<?php

namespace Tests\Browser;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PBI31_MarkTaskInProgressTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\TechnicianTaskSeeder::class);
    }

    /**
     * Positive Test: Technician can mark an assigned task as in progress.
     */
    public function test_technician_can_mark_assigned_task_as_in_progress(): void
    {
        $technicianUser = User::where('email', 'andi.teknisi@airin.id')->first();
        $task = Task::where('status', 'assigned')->first();

        $this->browse(function (Browser $browser) use ($technicianUser, $task) {
            $browser->loginAs($technicianUser)
                ->visit('/technician/tasks/' . $task->id)
                ->assertSee('Assigned')
                ->press('Start task')
                ->assertPathIs('/technician/tasks/' . $task->id)
                ->assertSee('Task marked as in progress')
                ->assertSee('In progress')
                ->assertSee('Started by you')
                ->assertSee('Complete task')
                ->assertSee('Postpone task')
                ->screenshot('pbi31-mark-in-progress-positive');
        });

        $task->refresh();
        $this->assertSame('in_progress', $task->status);
        $this->assertNotNull($task->started_at);
        $this->assertDatabaseHas('reports', [
            'id' => $task->report_id,
            'status' => 'in_progress',
        ]);
        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $task->report_id,
            'changed_by' => $technicianUser->id,
            'from_status' => 'assigned',
            'to_status' => 'in_progress',
        ]);
    }

    /**
     * Negative Test: Start task button is not shown for a task already in progress.
     */
    public function test_start_task_button_hidden_when_already_in_progress(): void
    {
        $technicianUser = User::where('email', 'andi.teknisi@airin.id')->first();
        $task = Task::where('status', 'in_progress')->first();

        $this->browse(function (Browser $browser) use ($technicianUser, $task) {
            $browser->loginAs($technicianUser)
                ->visit('/technician/tasks/' . $task->id)
                ->assertSee('In progress')
                ->assertDontSee('Start task')
                ->screenshot('pbi31-already-in-progress-negative');
        });
    }
}
