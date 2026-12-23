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
 * PBI-34: As a technician, I want to mark a task as completed or postponed
 * along with the reason, so that the task status is clear to the office.
 */
class Pbi34CompleteOrPostponeTaskTest extends TestCase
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
        ]);
    }

    // Completing a task

    public function test_tc34_01_completing_marks_the_task_as_repair_completed(): void
    {
        $this->complete()
            ->assertHasNoErrors()
            ->assertRedirect(route('technician.tasks.completed', $this->report));

        $report = $this->report->fresh();

        $this->assertSame(ReportStatus::Completed, $report->status);
        $this->assertNotNull($report->completed_at);
        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $report->id,
            'changed_by' => $this->technician->id,
            'from_status' => ReportStatus::InProgress->value,
            'to_status' => ReportStatus::Completed->value,
        ]);
    }

    public function test_tc34_02_result_page_confirms_the_completion(): void
    {
        $this->complete();

        $this->get(route('technician.tasks.completed', $this->report))
            ->assertOk()
            ->assertSee('Repair recorded successfully')
            ->assertSee('Your task is complete')
            ->assertSee('Recorded by Andi')
            ->assertSee('WIB')
            ->assertSee('Repair completed')
            ->assertSee('Awaiting resident confirmation')
            ->assertSee('Back to my tasks');
    }

    public function test_tc34_03_result_page_is_not_available_before_completion(): void
    {
        $this->actingAs($this->technician)
            ->get(route('technician.tasks.completed', $this->report))
            ->assertForbidden();
    }

    public function test_tc34_04_other_technicians_cannot_see_the_result_page(): void
    {
        $this->complete();

        $this->actingAs(User::factory()->create(['role' => 'technician']))
            ->get(route('technician.tasks.completed', $this->report))
            ->assertForbidden();
    }

    public function test_tc34_05_submit_button_is_disabled_after_a_failed_attempt_until_fixed(): void
    {
        $this->actingAs($this->technician);

        $hint = 'Fill in the notes and upload a valid photo to continue.';

        $page = Livewire::test('pages::technician.tasks.complete', ['report' => $this->report])
            ->assertDontSee($hint)
            ->call('complete')
            ->assertSee($hint);

        $this->assertFalse($page->instance()->isReady());

        $page->set('notes', 'The pipe has been replaced.')
            ->set('photo', UploadedFile::fake()->image('proof.jpg'))
            ->assertDontSee($hint);

        $this->assertTrue($page->instance()->isReady());
    }

    // Postponing a task

    public function test_tc34_06_completion_page_offers_postponing(): void
    {
        $this->actingAs($this->technician)
            ->get(route('technician.tasks.complete', $this->report))
            ->assertSee('Postpone task')
            ->assertSee(route('technician.tasks.postpone', $this->report), escape: false);
    }

    public function test_tc34_07_postpone_page_shows_the_form_and_resulting_status(): void
    {
        $this->actingAs($this->technician)
            ->get(route('technician.tasks.postpone', $this->report))
            ->assertOk()
            ->assertSee('Postponement reason *')
            ->assertSee('Task summary')
            ->assertSee('Returned to the officer')
            ->assertSee('Status after sending')
            ->assertSee('Postponed')
            ->assertSee('Send postponement')
            ->assertSee('Cancel, back to repair');
    }

    public function test_tc34_08_postponing_with_a_reason_marks_the_task_as_postponed(): void
    {
        $this->postpone('  The special joint is not available yet.  ')
            ->assertHasNoErrors()
            ->assertRedirect(route('technician.tasks.index'));

        $report = $this->report->fresh();

        $this->assertSame(ReportStatus::Postponed, $report->status);
        $this->assertSame('The special joint is not available yet.', $report->postpone_reason);
        $this->assertNotNull($report->postponed_at);
        $this->assertNull($report->completed_at);
        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $report->id,
            'changed_by' => $this->technician->id,
            'from_status' => ReportStatus::InProgress->value,
            'to_status' => ReportStatus::Postponed->value,
            'note' => 'The special joint is not available yet.',
        ]);
    }

    public function test_tc34_09_postpone_reason_is_required(): void
    {
        $this->postpone('')
            ->assertHasErrors(['reason' => 'required'])
            ->assertSee('A postponement reason is required.');

        $this->assertSame(ReportStatus::InProgress, $this->report->fresh()->status);
    }

    public function test_tc34_10_whitespace_only_reason_is_rejected(): void
    {
        $this->postpone('    ')->assertHasErrors(['reason']);

        $this->assertSame(ReportStatus::InProgress, $this->report->fresh()->status);
    }

    public function test_tc34_11_reason_of_exactly_1000_characters_is_accepted(): void
    {
        $this->postpone(str_repeat('a', 1000))->assertHasNoErrors();

        $this->assertSame(ReportStatus::Postponed, $this->report->fresh()->status);
    }

    public function test_tc34_12_reason_longer_than_1000_characters_is_rejected(): void
    {
        $this->postpone(str_repeat('a', 1001))
            ->assertHasErrors(['reason' => 'max'])
            ->assertSee('The postponement reason may not exceed 1,000 characters.');
    }

    public function test_tc34_13_other_technicians_cannot_postpone(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'technician']))
            ->get(route('technician.tasks.postpone', $this->report))
            ->assertForbidden();
    }

    public function test_tc34_14_guests_are_redirected_to_login(): void
    {
        $this->get(route('technician.tasks.postpone', $this->report))
            ->assertRedirect(route('login'));
    }

    // Only tasks in progress can change

    public function test_tc34_15_tasks_not_in_progress_cannot_be_completed_or_postponed(): void
    {
        $this->actingAs($this->technician);

        foreach ([ReportStatus::Assigned, ReportStatus::Postponed, ReportStatus::Completed, ReportStatus::Closed] as $status) {
            $this->report->update(['status' => $status->value]);

            $this->get(route('technician.tasks.complete', $this->report))->assertForbidden();
            $this->get(route('technician.tasks.postpone', $this->report))->assertForbidden();
        }
    }

    public function test_tc34_16_postponing_is_refused_when_the_task_changed_meanwhile(): void
    {
        $this->actingAs($this->technician);

        $page = Livewire::test('pages::technician.tasks.postpone', ['report' => $this->report])
            ->set('reason', 'Materials are not available.');

        $this->report->update(['status' => ReportStatus::Completed->value]);

        $page->call('postpone')->assertForbidden();

        $this->assertNull($this->report->fresh()->postpone_reason);
    }

    // My tasks list

    public function test_tc34_17_task_list_shows_the_right_action_and_status_per_task(): void
    {
        $completed = Report::factory()->create(['technician_id' => $this->technician->id, 'status' => ReportStatus::Completed]);
        $postponed = Report::factory()->create([
            'technician_id' => $this->technician->id,
            'status' => ReportStatus::Postponed,
            'postpone_reason' => 'Site access is blocked.',
        ]);
        $othersTask = Report::factory()->create(['status' => ReportStatus::InProgress]);

        $this->actingAs($this->technician)
            ->get(route('technician.tasks.index'))
            ->assertOk()
            ->assertSee(route('technician.tasks.complete', $this->report), escape: false)
            ->assertSee(route('technician.tasks.completed', $completed), escape: false)
            ->assertDontSee('href="'.route('technician.tasks.complete', $completed).'"', escape: false)
            ->assertSee($postponed->ticket_number)
            ->assertSee('Postponed because: Site access is blocked.')
            ->assertDontSee('href="'.route('technician.tasks.complete', $postponed).'"', escape: false)
            ->assertDontSee($othersTask->ticket_number);
    }

    public function test_tc34_18_task_list_shows_the_postpone_notice(): void
    {
        $this->postpone('Materials are not available.', Report::factory()->create([
            'technician_id' => $this->technician->id,
            'status' => ReportStatus::InProgress,
            'ticket_number' => 'AIR-261216-999',
        ]));

        $this->get(route('technician.tasks.index'))
            ->assertSee('Task AIR-261216-999 was postponed and returned to the officer.');
    }

    public function test_tc34_19_technician_dashboard_redirects_to_my_tasks(): void
    {
        $this->actingAs($this->technician)
            ->get(route('dashboard'))
            ->assertRedirect(route('technician.tasks.index'));
    }

    private function complete()
    {
        $this->actingAs($this->technician);

        return Livewire::test('pages::technician.tasks.complete', ['report' => $this->report])
            ->set('notes', 'The pipe has been replaced.')
            ->set('photo', UploadedFile::fake()->image('proof.jpg'))
            ->call('complete');
    }

    private function postpone(string $reason, ?Report $report = null)
    {
        $this->actingAs($this->technician);

        return Livewire::test('pages::technician.tasks.postpone', ['report' => $report ?? $this->report])
            ->set('reason', $reason)
            ->call('postpone');
    }
}
