<?php

namespace Tests\Feature\Sprint2;

use App\Models\Report;

class PBI45RecapTableTest extends SprintTwoFeatureTestCase
{
    public function test_table_displays_real_report_fields_and_relationship_names(): void
    {
        $region = $this->recapRegion();
        $category = $this->recapCategory();
        $report = Report::factory()->create([
            'region_id' => $region->id,
            'category_id' => $category->id,
            'ticket_number' => 'AIR-RECAP-001',
            'title' => 'Table water issue',
            'address' => '1 Test Street',
            'status' => 'pending',
        ]);

        $this->actingAs($this->account('admin'))->get(route('admin.recap.index'))
            ->assertOk()->assertSee($report->ticket_number)->assertSee($report->title)
            ->assertSee($region->name)->assertSee($category->name)->assertSee('1 Test Street');
    }

    public function test_table_paginates_records_and_preserves_filters_across_pages(): void
    {
        $region = $this->recapRegion();
        $category = $this->recapCategory();
        foreach (range(1, 16) as $number) {
            Report::factory()->create([
                'region_id' => $region->id,
                'category_id' => $category->id,
                'status' => 'pending',
                'ticket_number' => 'RECAP-PAGE-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'title' => 'Paginated report '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            ]);
        }
        $filters = ['region_id' => $region->id, 'category_id' => $category->id, 'status' => 'pending'];

        $firstPage = $this->actingAs($this->account('admin'))->get(route('admin.recap.index', $filters));
        $firstPage->assertOk()->assertSee('Paginated report 01')->assertDontSee('Paginated report 16')
            ->assertSee('region_id='.$region->id, false)
            ->assertSee('category_id='.$category->id, false)
            ->assertSee('status=pending', false)
            ->assertViewHas('reports', function ($reports) use ($region, $category): bool {
                parse_str((string) parse_url($reports->url(2), PHP_URL_QUERY), $query);

                return ($query['page'] ?? null) == 2
                    && ($query['region_id'] ?? null) == $region->id
                    && ($query['category_id'] ?? null) == $category->id
                    && ($query['status'] ?? null) === 'pending';
            });

        $this->get(route('admin.recap.index', $filters + ['page' => 2]))
            ->assertOk()->assertSee('Paginated report 16')->assertDontSee('Paginated report 01');
    }

    public function test_summary_counts_match_the_filtered_report_set(): void
    {
        $region = $this->recapRegion();
        Report::factory()->count(2)->create(['region_id' => $region->id, 'status' => 'pending']);
        Report::factory()->create(['region_id' => $region->id, 'status' => 'accepted']);
        Report::factory()->create(['status' => 'pending']);

        $this->actingAs($this->account('admin'))->get(route('admin.recap.index', ['region_id' => $region->id]))
            ->assertOk()->assertViewHas('total', 3)
            ->assertViewHas('statuses', fn ($counts) => (int) ($counts['pending'] ?? 0) === 2 && (int) ($counts['accepted'] ?? 0) === 1);
    }

    public function test_empty_state_is_shown_when_no_report_matches(): void
    {
        $region = $this->recapRegion();

        $this->actingAs($this->account('admin'))->get(route('admin.recap.index', ['region_id' => $region->id]))
            ->assertOk()->assertSee('No reports match these filters.')->assertViewHas('total', 0);
    }
}
