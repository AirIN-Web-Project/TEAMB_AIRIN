<?php

namespace Tests\Browser;

use App\Models\Report;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AcceptReportValidationTest extends DuskTestCase
{
    protected ?Report $report = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->report = Report::create([
            'report_code' => 'DUSK-' . strtoupper(Str::random(8)),
            'title' => 'Water pipe leakage validation test',
            'category' => 'Water Infrastructure',
            'region' => 'South Jakarta',
            'city' => 'South Jakarta',
            'reporter_name' => 'Dusk Test User',
            'description' => 'Testing acceptance validation.',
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
     * TC.AcceptReport.002
     * Officer cannot accept a report without selecting priority.
     */
    public function test_officer_cannot_accept_report_without_priority(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/reports/' . $this->report->id)
                ->click('button[onclick*="accept-modal"]')
                ->assertVisible('#accept-modal')
                ->assertMissing('#accept-modal input[name="priority"]:checked')
                ->click('#accept-modal button[type="submit"]')
                ->assertVisible('#accept-modal');
        });

        $this->report->refresh();

        $this->assertSame('New', $this->report->status);
        $this->assertNull($this->report->priority);
        $this->assertNull($this->report->verified_at);
    }
}
