<?php

namespace Tests\Feature\Technician;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * PBI-32: As a technician, I want to fill in repair notes,
 * so that the work done on a task is recorded.
 */
class Pbi32RepairNotesTest extends TestCase
{
    use RefreshDatabase;

    private User $technician;

    private Report $report;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->technician = User::factory()->create(['role' => 'technician', 'name' => 'Andi']);
        $this->report = Report::factory()->create([
            'technician_id' => $this->technician->id,
            'status' => ReportStatus::InProgress,
            'priority' => 'urgent',
        ]);
    }

    public function test_tc32_01_assigned_technician_sees_the_repair_notes_form(): void
    {
        $this->actingAs($this->technician)
            ->get(route('technician.tasks.complete', $this->report))
            ->assertOk()
            ->assertSee('Complete task')
            ->assertSee($this->report->ticket_number)
            ->assertSee('Urgent')
            ->assertSee('In progress')
            ->assertSee('Repair notes *')
            ->assertSee('Describe the actions taken and the repair result...');
    }

    public function test_tc32_02_valid_notes_are_saved_trimmed_on_the_report(): void
    {
        $this->submit('  Replaced the cracked pipe joint and tested the water pressure.  ')
            ->assertHasNoErrors();

        $this->assertSame(
            'Replaced the cracked pipe joint and tested the water pressure.',
            $this->report->fresh()->repair_notes,
        );
    }

    public function test_tc32_03_empty_notes_are_rejected(): void
    {
        $this->submit('')
            ->assertHasErrors(['notes' => 'required'])
            ->assertSee('Repair notes are required.')
            ->assertSee('The task cannot be completed yet');

        $this->assertNotRecorded();
    }

    public function test_tc32_04_whitespace_only_notes_are_rejected(): void
    {
        $this->submit("   \n  ")
            ->assertHasErrors(['notes'])
            ->assertSee('Repair notes are required.');

        $this->assertNotRecorded();
    }

    public function test_tc32_05_notes_of_exactly_2000_characters_are_accepted(): void
    {
        $this->submit(str_repeat('a', 2000))->assertHasNoErrors();

        $this->assertSame(2000, mb_strlen($this->report->fresh()->repair_notes));
    }

    public function test_tc32_06_notes_longer_than_2000_characters_are_rejected(): void
    {
        $this->submit(str_repeat('a', 2001))
            ->assertHasErrors(['notes' => 'max'])
            ->assertSee('Repair notes may not exceed 2,000 characters.');

        $this->assertNotRecorded();
    }

    public function test_tc32_07_notes_error_updates_live_after_first_attempt(): void
    {
        $this->actingAs($this->technician);

        Livewire::test('pages::technician.tasks.complete', ['report' => $this->report])
            ->call('complete')
            ->assertHasErrors(['notes'])
            ->set('notes', 'Pipe replaced.')
            ->assertHasNoErrors(['notes']);
    }

    public function test_tc32_08_character_counter_follows_the_notes(): void
    {
        $this->actingAs($this->technician);

        Livewire::test('pages::technician.tasks.complete', ['report' => $this->report])
            ->assertSee('0/2000')
            ->set('notes', 'Pipe replaced.')
            ->assertSee('14/2000');
    }

    public function test_tc32_09_notes_are_recorded_in_the_status_history(): void
    {
        $this->submit('Replaced the pipe joint.')->assertHasNoErrors();

        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $this->report->id,
            'changed_by' => $this->technician->id,
            'to_status' => ReportStatus::Completed->value,
            'note' => 'Replaced the pipe joint.',
        ]);
    }

    public function test_tc32_10_long_notes_are_shortened_in_the_history_but_kept_whole_on_the_report(): void
    {
        $notes = str_repeat('Long note. ', 100);

        $this->submit($notes)->assertHasNoErrors();

        $this->assertSame(trim($notes), $this->report->fresh()->repair_notes);
        $this->assertLessThanOrEqual(253, mb_strlen($this->report->statusHistories()->sole()->note));
    }

    public function test_tc32_11_saved_notes_are_shown_on_the_result_page(): void
    {
        $this->submit('The pipe joint was replaced.')->assertHasNoErrors();

        $this->get(route('technician.tasks.completed', $this->report))
            ->assertOk()
            ->assertSee('Saved repair result')
            ->assertSee('The pipe joint was replaced.');
    }

    public function test_tc32_12_guests_are_redirected_to_login(): void
    {
        $this->get(route('technician.tasks.complete', $this->report))
            ->assertRedirect(route('login'));
    }

    public function test_tc32_13_other_technicians_cannot_fill_in_notes(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'technician']))
            ->get(route('technician.tasks.complete', $this->report))
            ->assertForbidden();
    }

    public function test_tc32_14_non_technicians_cannot_fill_in_notes(): void
    {
        foreach (['resident', 'officer', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('technician.tasks.complete', $this->report))
                ->assertForbidden();
        }
    }

    private function submit(string $notes)
    {
        $this->actingAs($this->technician);

        return Livewire::test('pages::technician.tasks.complete', ['report' => $this->report])
            ->set('notes', $notes)
            ->set('photo', UploadedFile::fake()->image('proof.jpg'))
            ->call('complete');
    }

    private function assertNotRecorded(): void
    {
        $report = $this->report->fresh();

        $this->assertSame(ReportStatus::InProgress, $report->status);
        $this->assertNull($report->repair_notes);
        $this->assertSame(0, $report->statusHistories()->count());
    }
}
