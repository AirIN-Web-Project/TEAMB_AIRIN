<?php

namespace Tests\Feature\Reports;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CreateReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('reports.create'))->assertRedirect(route('login'));
    }

    public function test_resident_sees_the_report_form_with_regions_and_active_categories(): void
    {
        Region::factory()->create(['name' => 'Dago']);
        IssueCategory::factory()->create(['name' => 'No Water Supply']);
        IssueCategory::factory()->create(['name' => 'Old Category', 'is_active' => false]);

        $this->actingAs(User::factory()->create())
            ->get(route('reports.create'))
            ->assertOk()
            ->assertSee('Create Water Disruption Report')
            ->assertSee('Dago')
            ->assertSee('No Water Supply')
            ->assertDontSee('Old Category');
    }

    public function test_resident_can_submit_a_report(): void
    {
        $user = User::factory()->create();
        $region = Region::factory()->create();
        $category = IssueCategory::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::reports.create')
            ->set('regionId', (string) $region->id)
            ->set('categoryId', (string) $category->id)
            ->set('description', 'No water since this morning; all of RW 03 is affected.')
            ->set('address', 'Jl. Dago Asri No. 12, near the guard post')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('reports.create'));

        $this->assertSame('Report submitted successfully.', session('success'));

        $report = Report::query()->sole();

        $this->assertSame($user->id, $report->resident_id);
        $this->assertSame($region->id, $report->region_id);
        $this->assertSame($category->id, $report->category_id);
        $this->assertSame('No water since this morning; all of RW 03 is affected.', $report->description);
        $this->assertSame('Jl. Dago Asri No. 12, near the guard post', $report->address);
        $this->assertNull($report->photo_path);
        $this->assertSame(ReportStatus::Pending, $report->status);
        $this->assertMatchesRegularExpression('/^AIR-\d{6}-\d{3}$/', $report->ticket_number);
    }

    public function test_each_report_gets_the_next_ticket_number_for_the_day(): void
    {
        $this->travelTo('2026-11-01 09:00:00');

        $user = User::factory()->create();
        $region = Region::factory()->create();
        $category = IssueCategory::factory()->create();

        foreach (['First report from the resident.', 'Second report from the resident.'] as $description) {
            Livewire::actingAs($user)
                ->test('pages::reports.create')
                ->set('regionId', (string) $region->id)
                ->set('categoryId', (string) $category->id)
                ->set('description', $description)
                ->set('address', 'Jl. Dago Asri No. 12')
                ->call('save')
                ->assertHasNoErrors();
        }

        $this->assertSame(
            ['AIR-261101-001', 'AIR-261101-002'],
            Report::query()->orderBy('id')->pluck('ticket_number')->all(),
        );
    }

    public function test_required_fields_are_validated(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test('pages::reports.create')
            ->call('save')
            ->assertHasErrors([
                'regionId' => 'required',
                'categoryId' => 'required',
                'description' => 'required',
                'address' => 'required',
            ]);
    }

    public function test_region_and_category_must_exist(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test('pages::reports.create')
            ->set('regionId', '999')
            ->set('categoryId', '999')
            ->set('description', 'No water since this morning.')
            ->set('address', 'Jl. Dago Asri No. 12')
            ->call('save')
            ->assertHasErrors([
                'regionId' => 'exists',
                'categoryId' => 'exists',
            ]);

        $this->assertDatabaseCount('reports', 0);
    }
}
