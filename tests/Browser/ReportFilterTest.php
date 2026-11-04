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
}
