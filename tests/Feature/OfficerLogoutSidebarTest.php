<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficerLogoutSidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_control_renders_on_each_officer_portal_page(): void
    {
        $region = Region::factory()->create();
        $category = IssueCategory::factory()->create();
        $officer = User::factory()->create([
            'name' => 'Budi',
            'email' => 'budi@airin.id',
            'role' => 'officer',
            'region_id' => $region->id,
            'is_active' => true,
        ]);
        $report = Report::factory()->create([
            'region_id' => $region->id,
            'category_id' => $category->id,
            'status' => ReportStatus::Pending,
        ]);

        $this->actingAs($officer)->get(route('reports.verification'))
            ->assertOk()->assertSee('Budi')->assertSee('Logout')
            ->assertSee('method="POST"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false);

        $this->get(route('officer.reports.index'))
            ->assertOk()->assertSee('Budi')->assertSee('Logout')
            ->assertSee('method="POST"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false);

        $this->get(route('officer.reports.show', $report))
            ->assertOk()->assertSee('Budi')->assertSee('Logout')
            ->assertSee('method="POST"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false);
    }
}
