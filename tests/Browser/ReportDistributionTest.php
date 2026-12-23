<?php

namespace Tests\Browser;

use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-42: As an officer, I want to see the number of reports per region and per issue category.
 */
class ReportDistributionTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_officer_sees_reports_per_region_and_per_category(): void
    {
        $officer = User::factory()->create(['name' => 'Budi Officer', 'role' => 'officer']);

        $cilodong = Region::factory()->create(['name' => 'Cilodong']);
        $beji = Region::factory()->create(['name' => 'Beji']);
        $pipeLeak = IssueCategory::factory()->create(['name' => 'Pipe Leak']);
        $waterQuality = IssueCategory::factory()->create(['name' => 'Water Quality']);

        Report::factory()->count(3)->for($cilodong)->for($pipeLeak, 'category')->create();
        Report::factory()->count(1)->for($beji)->for($waterQuality, 'category')->create();

        $this->browse(function (Browser $browser) use ($officer) {
            $browser->loginAs($officer)
                ->resize(1440, 1200)
                ->visit('/officer/dashboard')
                ->waitForText('Reports by Region')
                ->assertSeeIn('@region-chart', 'Cilodong')
                ->assertSeeIn('@region-chart', 'Beji')
                ->assertSeeIn('@category-chart', 'Pipe Leak')
                ->assertSeeIn('@category-chart', 'Water Quality')
                ->assertSeeIn('@region-chart', 'Total 4')
                ->assertMissing('@region-no-data')
                ->assertMissing('@category-no-data')
                ->assertSeeIn('@region-chart li:nth-child(1)', 'Cilodong')
                ->assertSeeIn('@region-chart li:nth-child(1)', '3')
                ->assertSeeIn('@region-chart li:nth-child(2)', 'Beji')
                ->assertSeeIn('@region-chart li:nth-child(2)', '1')
                ->scrollIntoView('@region-chart')
                ->screenshot('TC.Dashboard.004');
        });
    }

    public function test_officer_sees_a_no_data_message_instead_of_the_charts_when_there_are_no_reports(): void
    {
        $officer = User::factory()->create(['role' => 'officer']);
        Region::factory()->create(['name' => 'Cilodong']);
        IssueCategory::factory()->create(['name' => 'Pipe Leak']);

        $this->browse(function (Browser $browser) use ($officer) {
            $browser->loginAs($officer)
                ->resize(1440, 1200)
                ->visit('/officer/dashboard')
                ->waitForText('Reports by Region')
                ->assertSeeIn('@region-no-data', 'No data yet.')
                ->assertSeeIn('@category-no-data', 'No data yet.')
                ->assertDontSee('Cilodong')
                ->assertDontSee('Pipe Leak')
                ->scrollIntoView('@region-chart')
                ->screenshot('TC.Dashboard.005');
        });
    }
}
