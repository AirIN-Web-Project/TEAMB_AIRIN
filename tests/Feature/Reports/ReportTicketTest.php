<?php

namespace Tests\Feature\Reports;

use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportTicketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_success_screen_shows_the_ticket_number_and_report_details(): void
    {
        $user = User::factory()->create();
        $region = Region::factory()->create(['name' => 'Dago']);
        $category = IssueCategory::factory()->create(['name' => 'No Water Supply']);

        $component = Livewire::actingAs($user)
            ->test('pages::reports.create')
            ->set('regionId', (string) $region->id)
            ->set('categoryId', (string) $category->id)
            ->set('description', 'No water since this morning; all of RW 03 is affected.')
            ->set('address', 'Jl. Dago Asri No. 12, near the guard post')
            ->call('save')
            ->assertHasNoErrors();

        $report = Report::query()->sole();

        $this->assertMatchesRegularExpression('/^AIR-\d{6}-\d{3}$/', $report->ticket_number);

        $component->assertSee('Report Submitted Successfully')
            ->assertSee('Your report is in the officer verification queue.')
            ->assertSee('Ticket Number')
            ->assertSee($report->ticket_number)
            ->assertSee('No Water Supply')
            ->assertSee('Dago')
            ->assertSee('Pending');
    }

    public function test_resident_can_create_another_report_after_submitting(): void
    {
        $user = User::factory()->create();
        $region = Region::factory()->create();
        $category = IssueCategory::factory()->create();

        $component = Livewire::actingAs($user)
            ->test('pages::reports.create')
            ->set('regionId', (string) $region->id)
            ->set('categoryId', (string) $category->id)
            ->set('description', 'No water since this morning; all of RW 03 is affected.')
            ->set('address', 'Jl. Dago Asri No. 12')
            ->call('save')
            ->assertSee('Report Submitted Successfully')
            ->call('createAnother')
            ->assertSet('regionId', '')
            ->assertSet('categoryId', '')
            ->assertSet('description', '')
            ->assertSet('address', '')
            ->assertSee('Create Water Disruption Report')
            ->assertDontSee('Report Submitted Successfully');
    }
}
