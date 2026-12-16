<?php

namespace Tests\Browser;

use App\Enums\ReportStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\CreatesTechnicianTasks;
use Tests\DuskTestCase;

/**
 * PBI-32: As a technician, I want to fill in repair notes,
 * so that the work done on a task is recorded.
 */
class Pbi32RepairNotesTest extends DuskTestCase
{
    use CreatesTechnicianTasks, DatabaseMigrations;

    public function test_tc32_01_technician_records_repair_notes(): void
    {
        [$technician, $report] = $this->createTask();
        $photo = $this->createPng('proof.png');

        try {
            $this->browse(function (Browser $browser) use ($technician, $report, $photo) {
                $browser->loginAs($technician)
                    ->visit("/technician/tasks/{$report->id}/complete")
                    ->assertSee('Repair notes *')
                    ->type('notes', 'Replaced the cracked pipe joint and tested the water pressure.')
                    ->attach('input[type=file]', $photo)
                    ->waitForText('Uploaded successfully')
                    ->press('Complete task')
                    ->waitForText('Repair recorded successfully')
                    ->assertSee('Saved repair result')
                    ->assertSee('Replaced the cracked pipe joint and tested the water pressure.');
            });

            $this->assertSame(
                'Replaced the cracked pipe joint and tested the water pressure.',
                $report->fresh()->repair_notes,
            );
        } finally {
            @unlink($photo);
            $this->deleteRepairPhotos();
        }
    }

    public function test_tc32_02_empty_notes_show_an_error_and_block_completion(): void
    {
        [$technician, $report] = $this->createTask();

        $this->browse(function (Browser $browser) use ($technician, $report) {
            $browser->loginAs($technician)
                ->visit("/technician/tasks/{$report->id}/complete")
                ->press('Complete task')
                ->waitForText('Repair notes are required.')
                ->assertSee('The task cannot be completed yet');
                
        });

        $this->assertSame(ReportStatus::InProgress, $report->fresh()->status);
        $this->assertNull($report->fresh()->repair_notes);
    }

    public function test_tc32_03_notes_error_clears_while_typing(): void
    {
        [$technician, $report] = $this->createTask();

        $this->browse(function (Browser $browser) use ($technician, $report) {
            $browser->loginAs($technician)
                ->visit("/technician/tasks/{$report->id}/complete")
                ->press('Complete task')
                ->waitForText('Repair notes are required.')
                ->type('notes', 'Pipe replaced.')
                ->waitUntilMissingText('Repair notes are required.')
                ->assertSee('14/2000');
        });
    }

    public function test_tc32_04_other_technicians_cannot_open_the_form(): void
    {
        [, $report] = $this->createTask();
        $other = User::factory()->create(['role' => 'technician']);

        $this->browse(function (Browser $browser) use ($other, $report) {
            $browser->loginAs($other)
                ->visit("/technician/tasks/{$report->id}/complete")
                ->assertSee('403');
        });
    }
}
