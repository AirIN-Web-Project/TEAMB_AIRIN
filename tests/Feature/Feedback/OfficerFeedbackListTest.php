<?php

namespace Tests\Feature\Feedback;

use App\Enums\ReportStatus;
use App\Models\Feedback;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OfficerFeedbackListTest extends TestCase
{
    use RefreshDatabase;

    private User $officer;

    private User $rina;

    private User $budi;

    private Region $regionA;

    private Region $regionB;

    private IssueCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->officer = User::factory()->create(['name' => 'Sample Officer', 'role' => 'officer']);
        $this->rina = User::factory()->create(['name' => 'Rina Sari', 'role' => 'resident']);
        $this->budi = User::factory()->create(['name' => 'Budi Santoso', 'role' => 'resident']);
        $this->regionA = Region::create(['code' => 'KBY', 'name' => 'Kebayoran Baru', 'level' => 'district']);
        $this->regionB = Region::create(['code' => 'CLD', 'name' => 'Cilandak', 'level' => 'district']);
        $this->category = IssueCategory::create([
            'name' => 'Pipe Leak',
            'description' => 'Water is leaking from a pipe or meter',
            'default_priority' => 'medium',
            'target_hours' => 24,
            'is_active' => true,
        ]);
    }

    private function makeFeedback(User $resident, Region $region, string $ticket, array $feedback): Feedback
    {
        $resolved = $feedback['is_resolved'] ?? true;

        $report = Report::create([
            'ticket_number' => $ticket,
            'resident_id' => $resident->id,
            'region_id' => $region->id,
            'category_id' => $this->category->id,
            'title' => 'Water disruption',
            'description' => 'Disruption reported by resident.',
            'address' => 'Jl. Melati No. 18',
            'detailed_address' => 'Jl. Melati No. 18',
            'reporter_name' => $resident->name,
            'status' => $resolved ? ReportStatus::Closed : ReportStatus::Reopened,
        ]);

        return Feedback::create(array_merge([
            'report_id' => $report->id,
            'is_resolved' => true,
            'rating' => null,
            'comment' => null,
        ], $feedback));
    }

    private function seedThreeFeedback(): void
    {
        $this->makeFeedback($this->rina, $this->regionA, 'TKT-0031', [
            'is_resolved' => true,
            'rating' => 5,
            'comment' => 'Fast response, thank you.',
        ]);

        $this->makeFeedback($this->rina, $this->regionA, 'TKT-0042', [
            'is_resolved' => true,
            'rating' => 4,
            'comment' => 'Technician on time, water back to normal.',
        ]);

        $this->makeFeedback($this->budi, $this->regionB, 'TKT-0038', [
            'is_resolved' => false,
            'rating' => null,
            'comment' => 'Water is still turbid after the repair.',
        ]);
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('officer.feedback.index'))->assertRedirect(route('login'));
    }

    public function test_residents_and_admins_cannot_open_the_officer_feedback_list(): void
    {
        $this->actingAs($this->rina)
            ->get(route('officer.feedback.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('officer.feedback.index'))
            ->assertForbidden();
    }

    public function test_officer_sees_feedback_list_with_comments_and_ratings(): void
    {
        $this->seedThreeFeedback();

        $this->actingAs($this->officer)
            ->get(route('officer.feedback.index'))
            ->assertOk()
            ->assertSee('Resident Feedback List')
            ->assertSee('Evaluate the service quality of water disruption handling.')
            ->assertSee('TKT-0031')
            ->assertSee('Fast response, thank you.')
            ->assertSee('TKT-0042')
            ->assertSee('Technician on time, water back to normal.')
            ->assertSee('TKT-0038')
            ->assertSee('Water is still turbid after the repair.')
            ->assertSee('Rina Sari')
            ->assertSee('Budi Santoso')
            ->assertSee('Kebayoran Baru')
            ->assertSee('Cilandak')
            ->assertSee('Completed')
            ->assertSee('Reopen');
    }

    public function test_officer_sees_summary_figures_for_the_feedback(): void
    {
        $this->seedThreeFeedback();

        $this->actingAs($this->officer);

        Livewire::test('pages::officer.feedback.index')
            ->assertSeeInOrder([
                'Average rating',
                '4.5',
                'From resident confirmations',
                'Total reviews',
                '2',
                'Resolved reports rated by residents',
                'Reopen requests',
                '1',
            ]);
    }

    public function test_officer_sees_placeholder_average_when_no_feedback_exists(): void
    {
        $this->actingAs($this->officer);

        Livewire::test('pages::officer.feedback.index')
            ->assertSee('No feedback found')
            ->assertSee('Change your keywords or filters.')
            ->assertSeeInOrder(['Average rating', '—', 'Total reviews', '0', 'Reopen requests', '0']);
    }

    public function test_officer_can_search_feedback_by_ticket_or_resident_name(): void
    {
        $this->seedThreeFeedback();

        $this->actingAs($this->officer);

        Livewire::test('pages::officer.feedback.index')
            ->set('search', 'TKT-0042')
            ->assertSee('Technician on time, water back to normal.')
            ->assertDontSee('Fast response, thank you.')
            ->assertDontSee('Water is still turbid after the repair.')
            ->set('search', 'Rina Sari')
            ->assertSee('Fast response, thank you.')
            ->assertDontSee('Water is still turbid after the repair.');
    }

    public function test_officer_can_filter_feedback_by_rating(): void
    {
        $this->seedThreeFeedback();

        $this->actingAs($this->officer);

        Livewire::test('pages::officer.feedback.index')
            ->set('rating', '5')
            ->assertSee('Fast response, thank you.')
            ->assertDontSee('Technician on time, water back to normal.')
            ->assertDontSee('Water is still turbid after the repair.');
    }

    public function test_officer_can_filter_feedback_by_region(): void
    {
        $this->seedThreeFeedback();

        $this->actingAs($this->officer);

        Livewire::test('pages::officer.feedback.index')
            ->set('regionId', (string) $this->regionA->id)
            ->assertSee('Fast response, thank you.')
            ->assertSee('Technician on time, water back to normal.')
            ->assertDontSee('Water is still turbid after the repair.');
    }

    public function test_officer_can_reset_filters_from_the_empty_state(): void
    {
        $this->seedThreeFeedback();

        $this->actingAs($this->officer);

        Livewire::test('pages::officer.feedback.index')
            ->set('search', 'TKT-9999')
            ->assertSee('No feedback found')
            ->assertSee('Reset Filter')
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSet('rating', '')
            ->assertSet('regionId', '')
            ->assertSee('Fast response, thank you.');
    }

    public function test_feedback_list_is_paginated_newest_first(): void
    {
        foreach (range(1, 12) as $i) {
            $this->makeFeedback($this->rina, $this->regionA, sprintf('TKT-10%02d', $i), [
                'is_resolved' => true,
                'rating' => 4,
                'comment' => 'Feedback number '.$i,
            ]);
        }

        $this->actingAs($this->officer);

        Livewire::test('pages::officer.feedback.index')
            ->assertSee('TKT-1012')
            ->assertDontSee('TKT-1001')
            ->call('gotoPage', 2)
            ->assertSee('TKT-1001');
    }
}
