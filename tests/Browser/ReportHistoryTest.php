<?php

namespace Tests\Browser;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ReportHistoryTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_resident_opens_report_history_from_the_sidebar_and_sees_only_their_reports(): void
    {
        $user = User::factory()->create();

        $report = Report::factory()->for($user, 'resident')->create([
            'ticket_number' => 'AIR-261011-018',
            'status' => ReportStatus::InProgress,
        ]);
        Report::factory()->create(['ticket_number' => 'AIR-261011-999']);

        $this->browse(function (Browser $browser) use ($user, $report) {
            $browser->loginAs($user)
                ->resize(1280, 800)
                ->visit('/reports/'.$report->id)
                ->clickLink('Report History')
                ->waitForText('Submitted Reports')
                ->assertPathIs('/reports')
                ->assertSee('AIR-261011-018')
                ->assertSee('In Progress')
                ->assertSee('1 report')
                ->assertDontSee('AIR-261011-999')
                ->screenshot('TC.History.001');
        });
    }

    public function test_guest_is_sent_to_the_login_page_instead_of_the_report_history(): void
    {
        Report::factory()->create(['ticket_number' => 'AIR-261011-018']);

        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->resize(1280, 800)
                ->visit('/reports')
                ->assertPathIs('/login')
                ->assertSee('Sign In to Dashboard')
                ->assertDontSee('Submitted Reports')
                ->assertDontSee('AIR-261011-018')
                ->screenshot('TC.History.002');
        });
    }

    public function test_resident_without_reports_sees_a_message(): void
    {
        $user = User::factory()->create();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/reports')
                ->assertSee('No reports found.');
        });
    }

    public function test_resident_can_move_to_the_next_page_of_reports(): void
    {
        $user = User::factory()->create();

        Report::factory()->for($user, 'resident')->create([
            'ticket_number' => 'AIR-261001-001',
            'created_at' => now()->subDay(),
        ]);
        Report::factory()->count(10)->for($user, 'resident')->create();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/reports')
                ->assertSee('11 reports')
                ->assertDontSee('AIR-261001-001')
                ->press('2')
                ->waitForText('AIR-261001-001');
        });
    }
}
