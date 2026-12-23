<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-41: As an officer, I want to see the number of reports per status.
 */
class ReportStatusSummaryTest extends TestCase
{
    use RefreshDatabase;

    private function officer(): User
    {
        return User::factory()->create(['role' => 'officer']);
    }

    /**
     * Create reports for a set of statuses: [status value => number of reports].
     *
     * @param  array<string, int>  $counts
     */
    private function createReports(array $counts): void
    {
        foreach ($counts as $status => $count) {
            Report::factory()->count($count)->create(['status' => $status]);
        }
    }

    public function test_officer_sees_the_number_of_reports_per_status(): void
    {
        $this->createReports([
            ReportStatus::Pending->value => 3,
            ReportStatus::Accepted->value => 2,
            ReportStatus::Assigned->value => 1,
            ReportStatus::InProgress->value => 4,
            ReportStatus::Completed->value => 2,
            ReportStatus::Closed->value => 5,
            ReportStatus::Reopened->value => 1,
            ReportStatus::Rejected->value => 1,
            ReportStatus::Cancelled->value => 1,
        ]);

        $response = $this->actingAs($this->officer())
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertSee('Report summary by status')
            ->assertViewHas('totalReports', 20);

        $expected = [
            ReportStatus::Pending->value => 3,
            ReportStatus::Accepted->value => 2,
            ReportStatus::Assigned->value => 1,
            ReportStatus::InProgress->value => 4,
            ReportStatus::Postponed->value => 0,
            ReportStatus::Completed->value => 2,
            ReportStatus::Closed->value => 5,
            ReportStatus::Reopened->value => 1,
            ReportStatus::Rejected->value => 1,
            ReportStatus::Cancelled->value => 1,
        ];

        $response->assertViewHas('statusCounts', function (array $statusCounts) use ($expected) {
            return array_map(fn (array $card) => $card['count'], $statusCounts) === $expected;
        });

        $response->assertSeeTextInOrder([
            'Pending Verification', '3',
            'Accepted', '2',
            'Assigned', '1',
            'In Progress', '4',
            'Repair Completed', '2',
            'Closed', '5',
            'Reopened', '1',
            'Rejected', '1',
            'Cancelled', '1',
            'Total Reports Received', '20',
        ]);
    }

    public function test_each_report_is_counted_once_so_the_cards_add_up_to_the_total(): void
    {
        $this->createReports([
            ReportStatus::Pending->value => 2,
            ReportStatus::InProgress->value => 3,
            ReportStatus::Closed->value => 1,
        ]);

        $response = $this->actingAs($this->officer())->get(route('officer.dashboard'))->assertOk();

        $statusCounts = $response->viewData('statusCounts');
        $total = $response->viewData('totalReports');

        $this->assertSame(6, $total);
        $this->assertSame($total, array_sum(array_column($statusCounts, 'count')));
    }

    public function test_reports_with_the_older_new_status_are_counted_as_pending_verification(): void
    {
        $this->createReports([
            'New' => 2,
            ReportStatus::Pending->value => 1,
        ]);

        $this->actingAs($this->officer())
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertViewHas('statusCounts', fn (array $statusCounts) => $statusCounts['pending']['count'] === 3)
            ->assertViewHas('totalReports', 3);
    }

    public function test_officer_with_no_reports_sees_zero_values_and_a_no_data_message(): void
    {
        $response = $this->actingAs($this->officer())
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertSee('No report data yet.')
            ->assertViewHas('totalReports', 0);

        $response->assertViewHas('statusCounts', function (array $statusCounts) {
            return count($statusCounts) === count(ReportStatus::cases())
                && array_sum(array_column($statusCounts, 'count')) === 0;
        });
    }

    public function test_no_data_message_is_hidden_once_reports_exist(): void
    {
        $this->createReports([ReportStatus::Pending->value => 1]);

        $this->actingAs($this->officer())
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertDontSee('No report data yet.');
    }

    public function test_admin_sees_the_same_status_summary_on_the_admin_dashboard(): void
    {
        $this->createReports([ReportStatus::Accepted->value => 2]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Report summary by status')
            ->assertViewHas('totalReports', 2)
            ->assertViewHas('statusCounts', fn (array $statusCounts) => $statusCounts['accepted']['count'] === 2);
    }

    public function test_officer_lands_on_the_dashboard_after_signing_in(): void
    {
        $officer = $this->officer();

        $this->post(route('login.attempt'), [
            'email' => $officer->email,
            'password' => 'password',
        ])->assertRedirect('/officer/dashboard');

        $this->get(route('dashboard'))->assertRedirect(route('officer.dashboard'));
    }

    public function test_officer_sidebar_links_to_the_dashboard(): void
    {
        $this->actingAs($this->officer())
            ->get(route('officer.reports.index'))
            ->assertOk()
            ->assertSee('href="'.route('officer.dashboard').'"', false);
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('officer.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_residents_and_technicians_cannot_open_the_dashboard(): void
    {
        $this->createReports([ReportStatus::Pending->value => 1]);

        foreach (['resident', 'technician'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('officer.dashboard'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        }
    }
}
