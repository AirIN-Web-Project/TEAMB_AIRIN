<?php

namespace Tests\Browser;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-41: As an officer, I want to see the number of reports per status.
 */
class ReportStatusSummaryTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_officer_opens_the_dashboard_from_the_sidebar_and_sees_reports_per_status(): void
    {
        $officer = User::factory()->create(['name' => 'Budi Officer', 'role' => 'officer']);

        foreach ([
            ReportStatus::Pending->value => 3,
            ReportStatus::Accepted->value => 2,
            ReportStatus::InProgress->value => 4,
            ReportStatus::Closed->value => 1,
            ReportStatus::Rejected->value => 1,
        ] as $status => $count) {
            Report::factory()->count($count)->create(['status' => $status]);
        }

        $this->browse(function (Browser $browser) use ($officer) {
            $browser->loginAs($officer)
                ->resize(1440, 900)
                ->visit('/officer/reports')
                ->clickLink('Dashboard')
                ->waitForText('Report summary by status')
                ->assertPathIs('/officer/dashboard')
                ->assertSeeIn('@status-card-pending', 'Pending Verification')
                ->assertSeeIn('@status-count-pending', '3')
                ->assertSeeIn('@status-count-accepted', '2')
                ->assertSeeIn('@status-count-assigned', '0')
                ->assertSeeIn('@status-count-in_progress', '4')
                ->assertSeeIn('@status-count-completed', '0')
                ->assertSeeIn('@status-count-closed', '1')
                ->assertSeeIn('@status-count-rejected', '1')
                ->assertSeeIn('@status-count-cancelled', '0')
                ->assertSeeIn('@total-reports', '11')
                ->assertMissing('@no-report-data')
                ->screenshot('TC.Dashboard.001');
        });
    }

    public function test_resident_cannot_open_the_officer_dashboard(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        Report::factory()->for($resident, 'resident')->create();

        $this->browse(function (Browser $browser) use ($resident) {
            $browser->loginAs($resident)
                ->resize(1440, 900)
                ->visit('/officer/dashboard')
                ->assertSee('403')
                ->assertDontSee('Report summary by status')
                ->assertDontSee('Total Reports Received')
                ->screenshot('TC.Dashboard.002');
        });
    }

    public function test_officer_sees_zero_values_and_a_message_when_there_are_no_reports(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);

        $this->browse(function (Browser $browser) use ($officer) {
            $browser->loginAs($officer)
                ->resize(1440, 900)
                ->visit('/officer/dashboard')
                ->assertSeeIn('@no-report-data', 'No report data yet.')
                ->assertSeeIn('@status-count-pending', '0')
                ->assertSeeIn('@total-reports', '0')
                ->screenshot('TC.Dashboard.003');
        });
    }
}
