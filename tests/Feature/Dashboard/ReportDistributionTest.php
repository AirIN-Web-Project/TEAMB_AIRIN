<?php

namespace Tests\Feature\Dashboard;

use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-42: As an officer, I want to see the number of reports per region and per issue category.
 */
class ReportDistributionTest extends TestCase
{
    use RefreshDatabase;

    private function officer(): User
    {
        return User::factory()->create(['role' => 'officer']);
    }

    public function test_officer_sees_the_number_of_reports_per_region_most_reports_first(): void
    {
        $cilodong = Region::factory()->create(['name' => 'Cilodong']);
        $beji = Region::factory()->create(['name' => 'Beji']);
        $sawangan = Region::factory()->create(['name' => 'Sawangan']);
        $category = IssueCategory::factory()->create();

        Report::factory()->count(3)->for($cilodong)->for($category, 'category')->create();
        Report::factory()->count(1)->for($beji)->for($category, 'category')->create();
        Report::factory()->count(2)->for($sawangan)->for($category, 'category')->create();

        $this->actingAs($this->officer())
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertSee('Reports by Region')
            ->assertViewHas('regionCounts', fn ($rows) => $rows->all() === [
                ['name' => 'Cilodong', 'count' => 3],
                ['name' => 'Sawangan', 'count' => 2],
                ['name' => 'Beji', 'count' => 1],
            ])
            ->assertSeeTextInOrder(['Cilodong', '3', 'Sawangan', '2', 'Beji', '1']);
    }

    public function test_sub_district_regions_are_shown_with_their_district(): void
    {
        $district = Region::factory()->create(['name' => 'Pancoran Mas']);
        $subDistrict = Region::factory()->create([
            'name' => 'Depok Jaya',
            'level' => 'sub_district',
            'parent_id' => $district->id,
        ]);

        Report::factory()->for($subDistrict)->create();

        $this->actingAs($this->officer())
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertViewHas('regionCounts', fn ($rows) => $rows->first()['name'] === 'Pancoran Mas › Depok Jaya');
    }

    public function test_officer_sees_the_number_of_reports_per_issue_category(): void
    {
        $region = Region::factory()->create();
        $pipeLeak = IssueCategory::factory()->create(['name' => 'Pipe Leak']);
        $waterQuality = IssueCategory::factory()->create(['name' => 'Water Quality']);
        IssueCategory::factory()->create(['name' => 'Low Pressure']);

        Report::factory()->count(2)->for($region)->for($pipeLeak, 'category')->create();
        Report::factory()->count(4)->for($region)->for($waterQuality, 'category')->create();

        $this->actingAs($this->officer())
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertSee('Reports by Category')
            ->assertViewHas('categoryCounts', fn ($rows) => $rows->all() === [
                ['name' => 'Water Quality', 'count' => 4],
                ['name' => 'Pipe Leak', 'count' => 2],
            ])
            ->assertDontSee('Low Pressure');
    }

    public function test_region_and_category_totals_match_the_total_reports(): void
    {
        Report::factory()->count(5)->create();

        $response = $this->actingAs($this->officer())->get(route('officer.dashboard'))->assertOk();

        $this->assertSame(5, $response->viewData('regionCounts')->sum('count'));
        $this->assertSame(5, $response->viewData('categoryCounts')->sum('count'));
    }

    public function test_admin_sees_the_region_and_category_charts(): void
    {
        Report::factory()->for(Region::factory()->state(['name' => 'Cilodong']))->create();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Reports by Region')
            ->assertSee('Reports by Category')
            ->assertSee('Cilodong');
    }

    public function test_no_data_message_replaces_the_charts_when_there_are_no_reports(): void
    {
        Region::factory()->create(['name' => 'Cilodong']);
        IssueCategory::factory()->create(['name' => 'Pipe Leak']);

        $this->actingAs($this->officer())
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertViewHas('regionCounts', fn ($rows) => $rows->isEmpty())
            ->assertViewHas('categoryCounts', fn ($rows) => $rows->isEmpty())
            ->assertSee('No data yet.')
            ->assertDontSee('Cilodong')
            ->assertDontSee('Pipe Leak');
    }

    public function test_residents_cannot_see_the_region_and_category_counts(): void
    {
        Report::factory()->for(Region::factory()->state(['name' => 'Cilodong']))->create();

        $this->actingAs(User::factory()->create(['role' => 'resident']))
            ->get(route('officer.dashboard'))
            ->assertForbidden()
            ->assertDontSee('Reports by Region');
    }
}
