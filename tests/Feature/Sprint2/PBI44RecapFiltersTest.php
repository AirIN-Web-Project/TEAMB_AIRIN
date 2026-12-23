<?php

namespace Tests\Feature\Sprint2;

use App\Models\Report;

class PBI44RecapFiltersTest extends SprintTwoFeatureTestCase
{
    public function test_combined_filters_apply_and_pagination_links_keep_them(): void
    {
        $admin = $this->account('admin');
        $region = $this->recapRegion();
        $category = $this->recapCategory();
        Report::factory()->create([
            'region_id' => $region->id,
            'category_id' => $category->id,
            'status' => 'pending',
            'title' => 'Filtered water issue',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.recap.index', [
            'region_id' => $region->id,
            'category_id' => $category->id,
            'status' => 'pending',
        ]));

        $response->assertOk()->assertSee('Filtered water issue')->assertSee($region->name)->assertSee($category->name);
        $this->assertStringContainsString('region_id='.$region->id, $response->getContent());
    }

    public function test_date_range_filters_inclusively_and_excludes_reports_outside_the_range(): void
    {
        $admin = $this->account('admin');
        $start = Report::factory()->create(['title' => 'Start boundary report', 'created_at' => '2026-12-10 00:00:00']);
        $end = Report::factory()->create(['title' => 'End boundary report', 'created_at' => '2026-12-11 23:59:59']);
        Report::factory()->create(['title' => 'Before range report', 'created_at' => '2026-12-09 23:59:59']);
        Report::factory()->create(['title' => 'After range report', 'created_at' => '2026-12-12 00:00:00']);

        $this->actingAs($admin)->get(route('admin.recap.index', ['start_date' => '2026-12-10', 'end_date' => '2026-12-11']))
            ->assertOk()->assertSee($start->title)->assertSee($end->title)
            ->assertDontSee('Before range report')->assertDontSee('After range report');
    }

    public function test_region_filter_works_individually(): void
    {
        $region = $this->recapRegion();
        $target = Report::factory()->create(['region_id' => $region->id, 'title' => 'Target region report']);
        Report::factory()->create(['title' => 'Other region report']);

        $this->actingAs($this->account('admin'))->get(route('admin.recap.index', ['region_id' => $region->id]))
            ->assertOk()->assertSee($target->title)->assertDontSee('Other region report');
    }

    public function test_category_filter_works_individually(): void
    {
        $category = $this->recapCategory();
        $target = Report::factory()->create(['category_id' => $category->id, 'title' => 'Target category report']);
        Report::factory()->create(['title' => 'Other category report']);

        $this->actingAs($this->account('admin'))->get(route('admin.recap.index', ['category_id' => $category->id]))
            ->assertOk()->assertSee($target->title)->assertDontSee('Other category report');
    }

    public function test_status_filter_works_individually(): void
    {
        $target = Report::factory()->create(['status' => 'accepted', 'title' => 'Accepted status report']);
        Report::factory()->create(['status' => 'pending', 'title' => 'Pending status report']);

        $this->actingAs($this->account('admin'))->get(route('admin.recap.index', ['status' => 'accepted']))
            ->assertOk()->assertSee($target->title)->assertDontSee('Pending status report');
    }

    public function test_invalid_date_range_is_rejected(): void
    {
        $this->actingAs($this->account('admin'))
            ->get(route('admin.recap.index', ['start_date' => '2026-12-20', 'end_date' => '2026-12-01']))
            ->assertSessionHasErrors('end_date');
    }

    public function test_reset_link_clears_filters_and_returns_all_records(): void
    {
        $region = $this->recapRegion();
        $visible = Report::factory()->create(['region_id' => $region->id, 'title' => 'Reset visible report']);
        $restored = Report::factory()->create(['title' => 'Reset restored report']);
        $filtered = $this->actingAs($this->account('admin'))
            ->get(route('admin.recap.index', ['region_id' => $region->id]));

        $filtered->assertSee($visible->title)->assertDontSee($restored->title)
            ->assertSee('href="'.route('admin.recap.index').'"', false);
        $this->get(route('admin.recap.index'))->assertOk()->assertSee($visible->title)->assertSee($restored->title);
    }
}
