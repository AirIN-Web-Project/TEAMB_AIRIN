<?php

namespace Tests\Browser;

use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ReportTicketTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_resident_receives_a_ticket_number_after_submitting(): void
    {
        $user = User::factory()->create();
        $region = Region::factory()->create(['name' => 'Dago']);
        $category = IssueCategory::factory()->create(['name' => 'No Water Supply']);

        $this->browse(function (Browser $browser) use ($user, $region, $category) {
            $browser->loginAs($user)
                ->visit('/reports/create')
                ->select('regionId', (string) $region->id)
                ->select('categoryId', (string) $category->id)
                ->type('description', 'No water since this morning; all of RW 03 is affected.')
                ->type('address', 'Jl. Dago Asri No. 12')
                ->press('Submit Report')
                ->waitForText('Report Submitted Successfully')
                ->assertSee('TICKET NUMBER')
                ->assertSee('AIR-')
                ->assertSee('No Water Supply')
                ->assertSee('Dago')
                ->assertSee('Pending')
                ->press('Create Another Report')
                ->waitForText('Create Water Disruption Report')
                ->assertDontSee('Report Submitted Successfully');
        });
    }
}
