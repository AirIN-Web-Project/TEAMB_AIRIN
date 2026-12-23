<?php

namespace Tests\Browser;

use App\Enums\ReportStatus;
use App\Models\Feedback;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class OfficerFeedbackTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function makeFeedback(User $resident, Region $region, IssueCategory $category, string $ticket, array $feedback): void
    {
        $resolved = $feedback['is_resolved'] ?? true;

        $report = Report::create([
            'ticket_number' => $ticket,
            'resident_id' => $resident->id,
            'region_id' => $region->id,
            'category_id' => $category->id,
            'title' => 'Water disruption',
            'description' => 'Disruption reported by resident.',
            'address' => 'Jl. Melati No. 18',
            'detailed_address' => 'Jl. Melati No. 18',
            'reporter_name' => $resident->name,
            'status' => $resolved ? ReportStatus::Closed : ReportStatus::Reopened,
        ]);

        Feedback::create(array_merge([
            'report_id' => $report->id,
            'is_resolved' => true,
            'rating' => null,
            'comment' => null,
        ], $feedback));
    }

    private function seedFeedback(): array
    {
        $officer = User::factory()->create(['name' => 'Sample Officer', 'role' => 'officer']);
        $rina = User::factory()->create(['name' => 'Rina Sari', 'role' => 'resident']);
        $budi = User::factory()->create(['name' => 'Budi Santoso', 'role' => 'resident']);
        $regionA = Region::create(['code' => 'KBY', 'name' => 'Kebayoran Baru', 'level' => 'district']);
        $regionB = Region::create(['code' => 'CLD', 'name' => 'Cilandak', 'level' => 'district']);
        $category = IssueCategory::factory()->create(['name' => 'Pipe Leak']);

        $this->makeFeedback($rina, $regionA, $category, 'TKT-0031', [
            'is_resolved' => true,
            'rating' => 5,
            'comment' => 'Fast response, thank you.',
        ]);

        $this->makeFeedback($rina, $regionA, $category, 'TKT-0042', [
            'is_resolved' => true,
            'rating' => 4,
            'comment' => 'Technician on time, water back to normal.',
        ]);

        $this->makeFeedback($budi, $regionB, $category, 'TKT-0038', [
            'is_resolved' => false,
            'rating' => null,
            'comment' => 'Water is still turbid after the repair.',
        ]);

        return [$officer, $regionA];
    }

    public function test_officer_sees_resident_feedback_list_with_summary(): void
    {
        [$officer] = $this->seedFeedback();

        $this->browse(function (Browser $browser) use ($officer) {
            $browser->loginAs($officer)
                ->resize(1400, 900)
                ->visit('/officer/feedback')
                ->assertSee('Resident Feedback List')
                ->assertSee('Evaluate the service quality of water disruption handling.')
                ->assertSee('4.5')
                ->assertSee('TKT-0042')
                ->assertSee('Technician on time, water back to normal.')
                ->assertSee('TKT-0038')
                ->assertSee('Water is still turbid after the repair.')
                ->assertSee('Rina Sari')
                ->assertSee('Completed')
                ->assertSee('Reopen')
                ->assertSee('Feedback')
                ->screenshot('TC.Feedback.003');
        });
    }

    public function test_officer_filters_feedback_by_search_rating_and_region(): void
    {
        [$officer, $regionA] = $this->seedFeedback();

        $this->browse(function (Browser $browser) use ($officer, $regionA) {
            $browser->loginAs($officer)
                ->resize(1400, 900)
                ->visit('/officer/feedback')
                ->type('[data-test="feedback-search"]', 'TKT-0042')
                ->waitUntilMissingText('Fast response, thank you.')
                ->assertSee('Technician on time, water back to normal.')
                ->assertDontSee('Water is still turbid after the repair.')
                ->click('[data-test="reset-filters"]')
                ->waitForText('Fast response, thank you.')
                ->select('[data-test="feedback-rating-filter"]', '5')
                ->waitUntilMissingText('Technician on time, water back to normal.')
                ->assertSee('Fast response, thank you.')
                ->click('[data-test="reset-filters"]')
                ->waitForText('Technician on time, water back to normal.')
                ->select('[data-test="feedback-region-filter"]', (string) $regionA->id)
                ->waitUntilMissingText('Water is still turbid after the repair.')
                ->assertSee('Fast response, thank you.')
                ->screenshot('TC.Feedback.004');
        });
    }

    public function test_officer_sees_empty_state_and_can_reset_filters(): void
    {
        [$officer] = $this->seedFeedback();

        $this->browse(function (Browser $browser) use ($officer) {
            $browser->loginAs($officer)
                ->resize(1400, 900)
                ->visit('/officer/feedback')
                ->type('[data-test="feedback-search"]', 'TKT-9999')
                ->waitForText('No feedback found')
                ->assertSee('Change your keywords or filters.')
                ->click('[data-test="reset-filters-empty"]')
                ->waitForText('Fast response, thank you.')
                ->assertSee('TKT-0042');
        });
    }
}
