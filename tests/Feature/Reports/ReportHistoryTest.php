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

class ReportHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
    }

    public function test_resident_sees_ticket_category_date_region_and_status(): void
    {
        $user = User::factory()->create();

        Report::factory()
            ->for($user, 'resident')
            ->for(Region::factory()->state(['name' => 'Cilodong']))
            ->for(IssueCategory::factory()->state(['name' => 'Pipe Leak']), 'category')
            ->create([
                'ticket_number' => 'AIR-261011-018',
                'status' => ReportStatus::InProgress,
                'created_at' => '2026-10-11 01:15:00',
            ]);

        $this->actingAs($user)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('AIR-261011-018')
            ->assertSee('Pipe Leak')
            ->assertSee('Cilodong')
            ->assertSee('In Progress')
            ->assertSee('11 Oct 2026')
            ->assertSee('08:15 WIB');
    }

    public function test_every_status_has_a_label_on_the_page(): void
    {
        $user = User::factory()->create();

        foreach (ReportStatus::cases() as $status) {
            Report::factory()->for($user, 'resident')->create(['status' => $status]);
        }

        $response = $this->actingAs($user)->get(route('reports.index'))->assertOk();

        foreach (ReportStatus::cases() as $status) {
            $response->assertSee($status->label());
        }
    }

    public function test_reports_of_other_residents_are_not_shown(): void
    {
        $user = User::factory()->create();

        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261011-001']);
        Report::factory()->create(['ticket_number' => 'AIR-261011-002']);

        $this->actingAs($user)
            ->get(route('reports.index'))
            ->assertSee('AIR-261011-001')
            ->assertDontSee('AIR-261011-002');
    }

    public function test_reports_are_sorted_newest_first(): void
    {
        $user = User::factory()->create();

        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261001-001', 'created_at' => now()->subDays(10)]);
        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261011-001', 'created_at' => now()]);
        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261005-001', 'created_at' => now()->subDays(5)]);

        $this->actingAs($user)
            ->get(route('reports.index'))
            ->assertSeeInOrder(['AIR-261011-001', 'AIR-261005-001', 'AIR-261001-001']);
    }

    public function test_message_is_shown_when_the_resident_has_no_reports(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('No reports found.')
            ->assertSee('0 reports');
    }

    public function test_reports_are_paginated_and_the_count_covers_all_pages(): void
    {
        $user = User::factory()->create();

        Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261001-001', 'created_at' => now()->subDay()]);
        Report::factory()->count(10)->for($user, 'resident')->create();

        $this->actingAs($user);

        Livewire::test('pages::reports.index')
            ->assertSee('11 reports')
            ->assertDontSee('AIR-261001-001')
            ->call('gotoPage', 2)
            ->assertSee('AIR-261001-001');
    }
}
