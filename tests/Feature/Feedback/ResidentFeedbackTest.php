<?php

namespace Tests\Feature\Feedback;

use App\Enums\ReportStatus;
use App\Livewire\ReportVerificationQueue;
use App\Models\Feedback;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ResidentFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private User $resident;

    private User $officer;

    private Region $region;

    private IssueCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resident = User::factory()->create(['name' => 'Rina Sari', 'role' => 'resident']);
        $this->region = Region::create(['code' => 'CLD', 'name' => 'Cilodong', 'level' => 'district']);
        $this->officer = User::factory()->create(['name' => 'Budi', 'role' => 'officer', 'region_id' => $this->region->id]);
        $this->category = IssueCategory::create([
            'name' => 'Pipe Leak',
            'description' => 'Water is leaking from a pipe or meter',
            'default_priority' => 'medium',
            'target_hours' => 24,
            'is_active' => true,
        ]);
    }

    private function makeReport(User $resident, array $attributes = []): Report
    {
        return Report::create(array_merge([
            'ticket_number' => 'AIR-261016-001',
            'resident_id' => $resident->id,
            'region_id' => $this->region->id,
            'category_id' => $this->category->id,
            'title' => 'Pipe leak on Melati street',
            'description' => 'Water leaks from the pipe near the kitchen window.',
            'address' => 'Jl. Melati No. 18',
            'detailed_address' => 'Jl. Melati No. 18',
            'reporter_name' => $resident->name,
            'status' => ReportStatus::Completed,
        ], $attributes));
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $report = $this->makeReport($this->resident);

        $this->get(route('resident.feedback.index'))->assertRedirect(route('login'));
        $this->get(route('resident.feedback.show', $report))->assertRedirect(route('login'));
    }

    public function test_non_resident_users_cannot_access_feedback_pages(): void
    {
        $report = $this->makeReport($this->resident);

        $this->actingAs($this->officer)
            ->get(route('resident.feedback.index'))
            ->assertForbidden();

        $this->actingAs($this->officer)
            ->get(route('resident.feedback.show', $report))
            ->assertForbidden();
    }

    public function test_resident_cannot_open_feedback_for_another_residents_report(): void
    {
        $other = User::factory()->create(['role' => 'resident']);
        $report = $this->makeReport($other);

        $this->actingAs($this->resident)
            ->get(route('resident.feedback.show', $report))
            ->assertForbidden();
    }

    public function test_feedback_index_lists_completed_reports_and_feedback_history(): void
    {
        $completed = $this->makeReport($this->resident, ['ticket_number' => 'AIR-261016-001']);
        $closed = $this->makeReport($this->resident, ['ticket_number' => 'AIR-261016-002', 'status' => ReportStatus::Closed]);
        Feedback::create([
            'report_id' => $closed->id,
            'is_resolved' => true,
            'rating' => 5,
            'comment' => 'Fast response, thank you.',
        ]);

        $this->actingAs($this->resident)
            ->get(route('resident.feedback.index'))
            ->assertOk()
            ->assertSee('Resolution Feedback')
            ->assertSee('AIR-261016-001')
            ->assertSee('Give Feedback')
            ->assertSee(route('resident.feedback.show', $completed), escape: false)
            ->assertSee('Fast response, thank you.')
            ->assertSee('5/5');
    }

    public function test_feedback_index_shows_empty_states_when_there_is_nothing_yet(): void
    {
        $this->actingAs($this->resident)
            ->get(route('resident.feedback.index'))
            ->assertOk()
            ->assertSee('No completed reports are waiting for your confirmation.')
            ->assertSee('You have not given any feedback yet.');
    }

    public function test_resident_sees_feedback_form_for_completed_report(): void
    {
        $report = $this->makeReport($this->resident);

        $this->actingAs($this->resident)
            ->get(route('resident.feedback.show', $report))
            ->assertOk()
            ->assertSee('Resolution Feedback')
            ->assertSee('AIR-261016-001')
            ->assertSee('Pipe Leak')
            ->assertSee('Completed')
            ->assertSee('Service Rating')
            ->assertSee('Submit Feedback')
            ->assertSee('Problem not resolved?')
            ->assertSee('Request Reopen')
            ->assertSee(route('reports.show', $report), escape: false);
    }

    public function test_report_details_links_to_feedback_for_completed_report(): void
    {
        $report = $this->makeReport($this->resident);

        $this->actingAs($this->resident)
            ->get(route('reports.show', $report))
            ->assertOk()
            ->assertSee('Repair completed')
            ->assertSee('Give Feedback')
            ->assertSee(route('resident.feedback.show', $report), escape: false);
    }

    public function test_feedback_is_unavailable_for_reports_that_are_not_completed(): void
    {
        $report = $this->makeReport($this->resident, ['status' => ReportStatus::InProgress]);

        $this->actingAs($this->resident)
            ->get(route('resident.feedback.show', $report))
            ->assertOk()
            ->assertSee('Feedback can be given after the technician completes the repair.')
            ->assertDontSee('Submit Feedback')
            ->assertDontSee('Request Reopen');
    }

    public function test_resident_can_confirm_resolution_with_rating_and_comment(): void
    {
        $report = $this->makeReport($this->resident);

        $this->actingAs($this->resident);

        Livewire::test('pages::feedback.show', ['report' => $report])
            ->set('rating', 5)
            ->set('comment', 'Water flows normally again. Thank you.')
            ->call('submitFeedback')
            ->assertHasNoErrors()
            ->assertSee('Thank you! Your feedback has been submitted.')
            ->assertSee('Water flows normally again. Thank you.')
            ->assertSee('5/5');

        $this->assertDatabaseHas('feedback', [
            'report_id' => $report->id,
            'is_resolved' => 1,
            'rating' => 5,
            'comment' => 'Water flows normally again. Thank you.',
        ]);

        $this->assertSame(ReportStatus::Closed, $report->fresh()->status);

        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $report->id,
            'changed_by' => $this->resident->id,
            'from_status' => 'completed',
            'to_status' => 'closed',
        ]);
    }

    public function test_comment_is_optional_when_confirming_resolution(): void
    {
        $report = $this->makeReport($this->resident);

        $this->actingAs($this->resident);

        Livewire::test('pages::feedback.show', ['report' => $report])
            ->set('rating', 4)
            ->call('submitFeedback')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('feedback', [
            'report_id' => $report->id,
            'is_resolved' => 1,
            'rating' => 4,
            'comment' => null,
        ]);

        $this->assertSame(ReportStatus::Closed, $report->fresh()->status);
    }

    public function test_rating_is_required_before_submitting_feedback(): void
    {
        $report = $this->makeReport($this->resident);

        $this->actingAs($this->resident);

        Livewire::test('pages::feedback.show', ['report' => $report])
            ->set('comment', 'Water flows normally again.')
            ->call('submitFeedback')
            ->assertHasErrors(['rating' => 'required'])
            ->assertSee('Please select a rating before submitting.');

        $this->assertDatabaseCount('feedback', 0);
        $this->assertSame(ReportStatus::Completed, $report->fresh()->status);
    }

    public function test_feedback_cannot_be_submitted_twice_for_the_same_completion(): void
    {
        $report = $this->makeReport($this->resident, ['status' => ReportStatus::Closed]);
        Feedback::create(['report_id' => $report->id, 'is_resolved' => true, 'rating' => 5, 'comment' => 'All good.']);

        $this->actingAs($this->resident);

        Livewire::test('pages::feedback.show', ['report' => $report])
            ->set('rating', 3)
            ->set('comment', 'Second try.')
            ->call('submitFeedback')
            ->assertHasErrors('feedback')
            ->assertSee('Feedback has already been given for this report.');

        $this->assertDatabaseCount('feedback', 1);
        $this->assertSame(ReportStatus::Closed, $report->fresh()->status);
    }

    public function test_feedback_is_rejected_when_report_is_no_longer_completed(): void
    {
        $report = $this->makeReport($this->resident);

        $this->actingAs($this->resident);

        $page = Livewire::test('pages::feedback.show', ['report' => $report]);

        Report::whereKey($report->id)->update(['status' => ReportStatus::Closed->value]);

        $page->set('rating', 5)
            ->call('submitFeedback')
            ->assertHasErrors('feedback')
            ->assertSee('Feedback has already been given for this report.');

        $this->assertDatabaseCount('feedback', 0);
    }

    public function test_resident_can_request_reopen_with_reason(): void
    {
        $report = $this->makeReport($this->resident);

        $this->actingAs($this->resident);

        Livewire::test('pages::feedback.show', ['report' => $report])
            ->call('openReopenForm')
            ->assertSet('showReopenForm', true)
            ->assertSee('Reopen this report?')
            ->assertSee('An officer will review report AIR-261016-001 again.')
            ->set('reopenReason', 'Water is still turbid after the repair.')
            ->call('requestReopen')
            ->assertHasNoErrors()
            ->assertSee('Reopen request sent. Report status changed to Reopened and is awaiting officer review.')
            ->assertSee('Water is still turbid after the repair.');

        $this->assertDatabaseHas('feedback', [
            'report_id' => $report->id,
            'is_resolved' => 0,
            'rating' => null,
            'comment' => 'Water is still turbid after the repair.',
        ]);

        $this->assertSame(ReportStatus::Reopened, $report->fresh()->status);

        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $report->id,
            'changed_by' => $this->resident->id,
            'from_status' => 'completed',
            'to_status' => 'reopened',
            'note' => 'Water is still turbid after the repair.',
        ]);
    }

    public function test_reopen_reason_is_required_and_at_least_ten_characters(): void
    {
        $report = $this->makeReport($this->resident);

        $this->actingAs($this->resident);

        $page = Livewire::test('pages::feedback.show', ['report' => $report])
            ->call('openReopenForm')
            ->call('requestReopen')
            ->assertHasErrors(['reopenReason' => 'required'])
            ->assertSee('Reopen reason is required (at least 10 characters).');

        $page->set('reopenReason', 'Too short')
            ->call('requestReopen')
            ->assertHasErrors(['reopenReason' => 'min'])
            ->assertSee('Reopen reason is required (at least 10 characters).');

        $this->assertDatabaseCount('feedback', 0);
        $this->assertSame(ReportStatus::Completed, $report->fresh()->status);
    }

    public function test_resident_can_cancel_the_reopen_form(): void
    {
        $report = $this->makeReport($this->resident);

        $this->actingAs($this->resident);

        Livewire::test('pages::feedback.show', ['report' => $report])
            ->call('openReopenForm')
            ->set('reopenReason', 'Water is still turbid.')
            ->call('closeReopenForm')
            ->assertSet('showReopenForm', false)
            ->assertSet('reopenReason', '')
            ->assertDontSee('Reopen this report?');

        $this->assertDatabaseCount('feedback', 0);
        $this->assertSame(ReportStatus::Completed, $report->fresh()->status);
    }

    public function test_closed_report_cannot_be_reopened(): void
    {
        $report = $this->makeReport($this->resident, ['status' => ReportStatus::Closed]);

        $this->actingAs($this->resident);

        Livewire::test('pages::feedback.show', ['report' => $report])
            ->set('reopenReason', 'Water is still turbid after the repair.')
            ->call('requestReopen')
            ->assertHasErrors('feedback')
            ->assertSee('This report is already closed and cannot be reopened.');

        $this->assertDatabaseCount('feedback', 0);
        $this->assertSame(ReportStatus::Closed, $report->fresh()->status);
    }

    public function test_resident_can_give_feedback_again_after_a_reopened_report_is_completed(): void
    {
        $report = $this->makeReport($this->resident);

        $this->actingAs($this->resident);

        Livewire::test('pages::feedback.show', ['report' => $report])
            ->set('reopenReason', 'Water is still turbid after the repair.')
            ->call('requestReopen')
            ->assertHasNoErrors();

        $report->refresh();
        $report->update(['status' => ReportStatus::Completed]);
        $report->statusHistories()->create([
            'changed_by' => $this->officer->id,
            'from_status' => ReportStatus::Reopened,
            'to_status' => ReportStatus::Completed,
            'note' => 'Repair checked again.',
        ]);

        Livewire::test('pages::feedback.show', ['report' => $report->fresh()])
            ->set('rating', 5)
            ->set('comment', 'Water is clear now.')
            ->call('submitFeedback')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('feedback', 2);

        $this->assertDatabaseHas('feedback', [
            'report_id' => $report->id,
            'is_resolved' => 1,
            'rating' => 5,
            'comment' => 'Water is clear now.',
        ]);

        $this->assertSame(ReportStatus::Closed, $report->fresh()->status);
    }

    public function test_reopened_report_returns_to_the_officer_verification_queue(): void
    {
        $report = $this->makeReport($this->resident, ['ticket_number' => 'AIR-261016-009']);

        $this->actingAs($this->resident);

        Livewire::test('pages::feedback.show', ['report' => $report])
            ->set('reopenReason', 'Water is still turbid after the repair.')
            ->call('requestReopen')
            ->assertHasNoErrors();

        $this->actingAs($this->officer);

        Livewire::test(ReportVerificationQueue::class)
            ->set('appliedRegion', 'all')
            ->assertSee('AIR-261016-009')
            ->assertSee('Reopened');

        $this->get(route('reports.verification.details', $report))
            ->assertOk()
            ->assertSee('AIR-261016-009')
            ->assertSee('Status: Reopened');

        $this->post(route('officer.reports.accept', $report), ['priority' => 'high'])
            ->assertRedirect(route('officer.reports.show', $report));

        $this->assertSame(ReportStatus::Accepted, $report->fresh()->status);

        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $report->id,
            'changed_by' => $this->officer->id,
            'from_status' => 'reopened',
            'to_status' => 'accepted',
        ]);
    }
}
