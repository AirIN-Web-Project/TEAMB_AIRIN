<?php

namespace Tests\Browser;

use App\Enums\ReportStatus;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\CreatesTechnicianTasks;
use Tests\DuskTestCase;

/**
 * PBI-34: As a technician, I want to mark a task as completed or postponed
 * along with the reason, so that the task status is clear to the office.
 */
class Pbi34CompleteOrPostponeTaskTest extends DuskTestCase
{
    use CreatesTechnicianTasks, DatabaseMigrations;

    public function test_tc34_01_technician_completes_a_task_from_my_tasks(): void
    {
        [$technician, $report] = $this->createTask();
        $photo = $this->createPng('proof.png');

        try {
            $this->browse(function (Browser $browser) use ($technician, $report, $photo) {
                $browser->loginAs($technician)
                    ->visit('/technician/tasks')
                    ->assertSee($report->ticket_number)
                    ->clickLink('Complete')
                    ->waitForText('Repair notes *')
                    ->type('notes', 'The pipe joint was replaced.')
                    ->attach('input[type=file]', $photo)
                    ->waitForText('Uploaded successfully', 20)
                    ->press('Complete task')
                    ->waitForText('Your task is complete')
                    ->assertSee('Recorded by Andi')
                    ->assertSee('Repair completed')
                    ->assertSee('Awaiting resident confirmation')
                    ->clickLink('Back to my tasks')
                    ->waitForText('View result');
            });

            $this->assertSame(ReportStatus::Completed, $report->fresh()->status);
        } finally {
            @unlink($photo);
            $this->deleteRepairPhotos();
        }
    }

    public function test_tc34_02_technician_postpones_a_task_with_a_reason(): void
    {
        [$technician, $report] = $this->createTask();

        $this->browse(function (Browser $browser) use ($technician, $report) {
            $browser->loginAs($technician)
                ->visit("/technician/tasks/{$report->id}/complete")
                ->clickLink('Postpone task')
                ->waitForText('Postponement reason *')
                ->assertSee('Returned to the officer')
                ->assertSee('Status after sending')
                ->type('reason', 'The special joint is not available yet.')
                ->press('Send postponement')
                ->waitForText("Task {$report->ticket_number} was postponed and returned to the officer.")
                ->assertSee('Postponed because: The special joint is not available yet.');
        });

        $report->refresh();

        $this->assertSame(ReportStatus::Postponed, $report->status);
        $this->assertSame('The special joint is not available yet.', $report->postpone_reason);
    }

    public function test_tc34_03_postponing_without_a_reason_is_blocked(): void
    {
        [$technician, $report] = $this->createTask();

        $this->browse(function (Browser $browser) use ($technician, $report) {
            $browser->loginAs($technician)
                ->visit("/technician/tasks/{$report->id}/postpone")
                ->press('Send postponement')
                ->waitForText('A postponement reason is required.');
        });

        $this->assertSame(ReportStatus::InProgress, $report->fresh()->status);
    }

    public function test_tc34_04_cancel_returns_to_the_repair_form(): void
    {
        [$technician, $report] = $this->createTask();

        $this->browse(function (Browser $browser) use ($technician, $report) {
            $browser->loginAs($technician)
                ->visit("/technician/tasks/{$report->id}/postpone")
                ->clickLink('Cancel, back to repair')
                ->waitForText('Repair notes *')
                ->assertPathIs("/technician/tasks/{$report->id}/complete");
        });

        $this->assertSame(ReportStatus::InProgress, $report->fresh()->status);
    }

    public function test_tc34_05_postponed_task_can_no_longer_be_completed(): void
    {
        [$technician, $report] = $this->createTask(['status' => ReportStatus::Postponed]);

        $this->browse(function (Browser $browser) use ($technician, $report) {
            $browser->loginAs($technician)
                ->visit('/technician/tasks')
                ->assertSee($report->ticket_number)
                ->assertDontSeeLink('Complete')
                ->visit("/technician/tasks/{$report->id}/complete")
                ->assertSee('403');
        });
    }
}
