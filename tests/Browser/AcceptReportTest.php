<?php

namespace Tests\Browser;

use App\Models\Report;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AcceptReportTest extends DuskTestCase
{
    protected ?Report $report = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->report = Report::create([
            'report_code' => 'DUSK-' . strtoupper(Str::random(8)),
            'title' => 'Water pipe leakage test report',
            'category' => 'Water Infrastructure',
            'region' => 'South Jakarta',
            'city' => 'South Jakarta',
            'reporter_name' => 'Dusk Test User',
            'description' => 'Testing the report acceptance feature.',
            'address' => 'Test Street No. 10',
            'status' => 'New',
            'received_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        if ($this->report) {
            $this->report->delete();
        }

        parent::tearDown();
    }

    /**
     * Officer can access Verify Reports page.
     */
    public function test_officer_can_access_verify_reports_page(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/reports')
                ->assertSee('Verify Reports')
                ->assertSee('Water pipe leakage test report');
        });
    }

    /**
     * Officer can view report details.
     */
    public function test_officer_can_view_report_details(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/reports/' . $this->report->id)
                ->assertSee('Report Details')
                ->assertSee('Water pipe leakage test report')
                ->assertSee('Dusk Test User')
                ->assertSee('Not yet verified');
        });
    }

    /**
     * Officer can open Accept Report modal.
     */
    public function test_officer_can_open_accept_report_modal(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/reports/' . $this->report->id)
                ->click('button[onclick*="accept-modal"]')
                ->assertVisible('#accept-modal')
                ->assertSeeIn('#accept-modal', 'Accept Report')
                ->assertSeeIn('#accept-modal', 'High')
                ->assertSeeIn('#accept-modal', 'Medium')
                ->assertSeeIn('#accept-modal', 'Low');
        });
    }

    /**
     * Officer can accept report with High priority.
     */
    public function test_officer_can_accept_report_with_high_priority(): void
    {
        $this->acceptReportWithPriority('High');
    }

    /**
     * Officer can accept report with Medium priority.
     */
    public function test_officer_can_accept_report_with_medium_priority(): void
    {
        $this->acceptReportWithPriority('Medium');
    }

    /**
     * Officer can accept report with Low priority.
     */
    public function test_officer_can_accept_report_with_low_priority(): void
    {
        $this->acceptReportWithPriority('Low');
    }

    /**
     * Reusable acceptance test for each priority.
     */
    private function acceptReportWithPriority(string $priority): void
    {
        $this->browse(function (Browser $browser) use ($priority) {
            $browser->visit('/reports/' . $this->report->id)
                ->click('button[onclick*="accept-modal"]')
                ->assertVisible('#accept-modal')
                ->radio('priority', $priority)
                ->click('#accept-modal button[type="submit"]')
                ->waitForText('Report accepted successfully.')
                ->assertSee('Accepted')
                ->assertSee($priority . ' priority');
        });

        $this->report->refresh();

        $this->assertSame('Accepted', $this->report->status);
        $this->assertSame($priority, $this->report->priority);
        $this->assertNotNull($this->report->verified_at);
    }
}
