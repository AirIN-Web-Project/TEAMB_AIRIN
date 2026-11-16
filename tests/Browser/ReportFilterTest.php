<?php

namespace Tests\Browser;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ReportFilterTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_resident_filters_reports_by_status_and_resets_the_filter(): void
    {
        $user = User::factory()->create();

        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261011-001', 'status' => ReportStatus::Closed]);
        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261011-002', 'status' => ReportStatus::Pending]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/reports')
                ->assertSee('2 reports')
                ->select('[data-test="status-filter"]', ReportStatus::Closed->value)
                ->press('Apply Filters')
                ->waitUntilMissingText('AIR-261011-002')
                ->assertSee('AIR-261011-001')
                ->assertSee('1 report')
                ->press('Reset')
                ->waitForText('AIR-261011-002')
                ->assertSee('2 reports');
        });
    }

    public function test_resident_sees_a_message_when_no_report_matches(): void
    {
        $user = User::factory()->create();

        Report::factory()->for($user, 'resident')->create(['status' => ReportStatus::Pending]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/reports')
                ->select('[data-test="status-filter"]', ReportStatus::Rejected->value)
                ->press('Apply Filters')
                ->waitForText('No reports found.')
                ->assertSee('Try changing or resetting the filters.');
        });
    }

    public function test_resident_filters_reports_by_status_and_date_range(): void
    {
        $user = $this->residentWithReportsFromOctoberToNovember();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->resize(1280, 800)
                ->visit('/reports')
                ->assertSee('4 reports')
                ->select('[data-test="status-filter"]', ReportStatus::Closed->value)
                ->type('[data-test="start-date-filter"]', '10102026')
                ->type('[data-test="end-date-filter"]', '11112026')
                ->assertInputValue('[data-test="start-date-filter"]', '2026-10-10')
                ->assertInputValue('[data-test="end-date-filter"]', '2026-11-11')
                ->press('Apply Filters')
                ->waitUntilMissingText('AIR-261005-001')
                ->assertSee('AIR-261020-002')
                ->assertDontSee('AIR-261025-003')
                ->assertDontSee('AIR-261115-004')
                ->assertSee('1 report')
                ->screenshot('TC.Filter.001')
                ->press('Reset')
                ->waitForText('AIR-261005-001')
                ->assertSee('4 reports');
        });
    }

    public function test_end_date_before_the_start_date_is_rejected(): void
    {
        $user = $this->residentWithReportsFromOctoberToNovember();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->resize(1280, 800)
                ->visit('/reports')
                ->type('[data-test="start-date-filter"]', '11112026')
                ->type('[data-test="end-date-filter"]', '10102026')
                ->press('Apply Filters')
                ->waitForText('The end date must be on or after the start date.')
                ->assertSee('4 reports')
                ->assertSee('AIR-261005-001')
                ->assertSee('AIR-261020-002')
                ->assertSee('AIR-261025-003')
                ->assertSee('AIR-261115-004')
                ->screenshot('TC.Filter.002');
        });
    }

    /**
     * Create a resident with reports on 5 Oct, 20 Oct, 25 Oct and 15 Nov 2026.
     */
    protected function residentWithReportsFromOctoberToNovember(): User
    {
        $user = User::factory()->create();

        foreach ([
            ['AIR-261005-001', ReportStatus::Closed, '2026-10-05 03:00:00'],
            ['AIR-261020-002', ReportStatus::Closed, '2026-10-20 03:00:00'],
            ['AIR-261025-003', ReportStatus::Pending, '2026-10-25 03:00:00'],
            ['AIR-261115-004', ReportStatus::Closed, '2026-11-15 03:00:00'],
        ] as [$ticket, $status, $createdAt]) {
            Report::factory()->for($user, 'resident')->create([
                'ticket_number' => $ticket,
                'status' => $status,
                'created_at' => $createdAt,
            ]);
        }

        return $user;
    }
}
