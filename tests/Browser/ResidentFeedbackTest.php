<?php

namespace Tests\Browser;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ResidentFeedbackTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function makeReport(User $resident, Region $region, IssueCategory $category, array $attributes = []): Report
    {
        return Report::create(array_merge([
            'ticket_number' => 'AIR-261016-042',
            'resident_id' => $resident->id,
            'region_id' => $region->id,
            'category_id' => $category->id,
            'title' => 'Pipe leak on Melati street',
            'description' => 'Water leaks from the pipe near the kitchen window.',
            'address' => 'Jl. Melati No. 18',
            'detailed_address' => 'Jl. Melati No. 18',
            'reporter_name' => $resident->name,
            'status' => ReportStatus::Completed,
        ], $attributes));
    }

    private function makeCompletedReport(): array
    {
        $resident = User::factory()->create(['name' => 'Rina Sari', 'role' => 'resident']);
        $region = Region::factory()->create(['name' => 'Dago']);
        $category = IssueCategory::factory()->create(['name' => 'No Water Supply']);
        $report = $this->makeReport($resident, $region, $category);

        return [$resident, $report];
    }

    public function test_resident_confirms_resolution_with_rating_and_comment(): void
    {
        [$resident, $report] = $this->makeCompletedReport();

        $this->browse(function (Browser $browser) use ($resident, $report) {
            $browser->loginAs($resident)
                ->resize(1280, 900)
                ->visit('/feedback/'.$report->id)
                ->assertSee('Resolution Feedback')
                ->assertSee('AIR-261016-042')
                ->assertSee('No Water Supply')
                ->assertSee('Completed')
                ->click('[data-test="rating-star-5"]')
                ->waitForText('5/5')
                ->type('#comment', 'The technician arrived on time and water flows normally again.')
                ->screenshot('TC.Feedback.000')
                ->click('[data-test="submit-feedback"]')
                ->waitForText('Thank you! Your feedback has been submitted.')
                ->assertSee('Closed')
                ->assertSee('5/5')
                ->assertSee('The technician arrived on time and water flows normally again.')
                ->screenshot('TC.Feedback.001');
        });

        $this->assertDatabaseHas('feedback', [
            'report_id' => $report->id,
            'is_resolved' => 1,
            'rating' => 5,
            'comment' => 'The technician arrived on time and water flows normally again.',
        ]);

        $this->assertSame(ReportStatus::Closed, $report->fresh()->status);

        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $report->id,
            'changed_by' => $resident->id,
            'from_status' => 'completed',
            'to_status' => 'closed',
        ]);
    }

    public function test_resident_requests_reopen_with_a_reason(): void
    {
        [$resident, $report] = $this->makeCompletedReport();

        $this->browse(function (Browser $browser) use ($resident, $report) {
            $browser->loginAs($resident)
                ->resize(1280, 900)
                ->visit('/feedback/'.$report->id)
                ->click('[data-test="open-reopen-form"]')
                ->waitForText('Reopen this report?')
                ->screenshot('TC.Feedback.002a')
                ->click('[data-test="submit-reopen"]')
                ->waitForText('Reopen reason is required (at least 10 characters).')
                ->type('#reopenReason', 'Water is still turbid after the repair.')
                ->click('[data-test="submit-reopen"]')
                ->waitForText('Reopen request sent. Report status changed to Reopened and is awaiting officer review.')
                ->assertSee('Reopened')
                ->assertSee('Water is still turbid after the repair.')
                ->screenshot('TC.Feedback.002b');
        });

        $this->assertDatabaseHas('feedback', [
            'report_id' => $report->id,
            'is_resolved' => 0,
            'rating' => null,
            'comment' => 'Water is still turbid after the repair.',
        ]);

        $this->assertSame(ReportStatus::Reopened, $report->fresh()->status);

        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $report->id,
            'changed_by' => $resident->id,
            'from_status' => 'completed',
            'to_status' => 'reopened',
            'note' => 'Water is still turbid after the repair.',
        ]);
    }

    public function test_resident_opens_feedback_form_from_the_feedback_menu(): void
    {
        [$resident, $report] = $this->makeCompletedReport();

        $this->browse(function (Browser $browser) use ($resident, $report) {
            $browser->loginAs($resident)
                ->resize(1280, 900)
                ->visit('/feedback')
                ->assertSee('Resolution Feedback')
                ->assertSee('AIR-261016-042')
                ->assertSee('Give Feedback')
                ->click('[data-test="give-feedback-link"]')
                ->waitForText('Service Rating')
                ->assertPathIs('/feedback/'.$report->id);
        });
    }
}
