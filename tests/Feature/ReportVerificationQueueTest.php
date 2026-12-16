<?php

namespace Tests\Feature;

use App\Livewire\ReportVerificationQueue;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportVerificationQueueTest extends TestCase
{
    use RefreshDatabase;

    private Region $regionA;

    private Region $regionB;

    private IssueCategory $categoryLeak;

    private IssueCategory $categoryQuality;

    private User $officer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->regionA = Region::create([
            'code' => 'KBY',
            'name' => 'Kebayoran Baru',
            'level' => 'district',
        ]);

        $this->regionB = Region::create([
            'code' => 'CLD',
            'name' => 'Cilandak',
            'level' => 'district',
        ]);

        $this->categoryLeak = IssueCategory::create([
            'name' => 'Pipe leak',
            'description' => 'Pipe leak',
            'default_priority' => 'high',
            'target_hours' => 12,
            'is_active' => true,
        ]);

        $this->categoryQuality = IssueCategory::create([
            'name' => 'Water quality',
            'description' => 'Water quality',
            'default_priority' => 'medium',
            'target_hours' => 24,
            'is_active' => true,
        ]);

        $this->officer = User::create([
            'name' => 'Budi',
            'email' => 'budi@airin.id',
            'password' => bcrypt('password'),
            'role' => 'officer',
            'region_id' => $this->regionA->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->officer);
    }

    public function test_officer_can_view_verification_queue_page(): void
    {
        Report::create([
            'ticket_number' => 'AIR-261011-001',
            'title' => 'Leaking pipe on Wijaya II Street',
            'detailed_address' => 'Jl. Wijaya II No. 12',
            'reporter_name' => 'Rina Sari',
            'region_id' => $this->regionA->id,
            'category_id' => $this->categoryLeak->id,
            'status' => 'New',
        ]);

        $response = $this->actingAs($this->officer)->get(route('reports.verification'));

        $response->assertOk()
            ->assertSee('Verify Reports')
            ->assertSee('Review resident reports and determine the appropriate next steps.')
            ->assertSee('Pending verification')
            ->assertSee('Received today')
            ->assertSee('Assigned region')
            ->assertSee('New Reports')
            ->assertSee('Sort: newest first')
            ->assertSee('Leaking pipe on Wijaya II Street')
            ->assertSee('AIR-261011-001')
            ->assertSee('Rina Sari');
    }

    public function test_queue_displays_new_reports_in_descending_order_newest_first(): void
    {
        $oldReport = Report::create([
            'ticket_number' => 'AIR-261010-001',
            'title' => 'Older report',
            'detailed_address' => 'Jl. Wolter Monginsidi',
            'reporter_name' => 'Andi',
            'region_id' => $this->regionA->id,
            'category_id' => $this->categoryLeak->id,
            'status' => 'New',
            'created_at' => Carbon::now()->subHours(5),
        ]);

        $newerReport = Report::create([
            'ticket_number' => 'AIR-261011-002',
            'title' => 'Newer report',
            'detailed_address' => 'Jl. Senopati',
            'reporter_name' => 'Siti',
            'region_id' => $this->regionA->id,
            'category_id' => $this->categoryLeak->id,
            'status' => 'New',
            'created_at' => Carbon::now()->subMinutes(10),
        ]);

        Livewire::test(ReportVerificationQueue::class)
            ->set('appliedRegion', 'all')
            ->assertSeeInOrder(['Newer report', 'Older report']);
    }

    public function test_queue_filters_reports_by_region(): void
    {
        $reportA = Report::create([
            'ticket_number' => 'AIR-001',
            'title' => 'Kebayoran Pipe Issue',
            'detailed_address' => 'Jl. Wijaya',
            'reporter_name' => 'Dewi',
            'region_id' => $this->regionA->id,
            'category_id' => $this->categoryLeak->id,
            'status' => 'New',
        ]);

        $reportB = Report::create([
            'ticket_number' => 'AIR-002',
            'title' => 'Cilandak Burst Pipe',
            'detailed_address' => 'Jl. Fatmawati',
            'reporter_name' => 'Eko',
            'region_id' => $this->regionB->id,
            'category_id' => $this->categoryLeak->id,
            'status' => 'New',
        ]);

        Livewire::test(ReportVerificationQueue::class)
            ->set('regionFilter', (string) $this->regionA->id)
            ->call('applyFilters')
            ->assertSee('Kebayoran Pipe Issue')
            ->assertDontSee('Cilandak Burst Pipe');
    }

    public function test_officer_cannot_change_queue_to_another_region(): void
    {
        Report::create([
            'ticket_number' => 'AIR-REGION-OWN',
            'title' => 'Assigned region report',
            'region_id' => $this->regionA->id,
            'category_id' => $this->categoryLeak->id,
            'status' => 'pending',
        ]);

        Report::create([
            'ticket_number' => 'AIR-REGION-OTHER',
            'title' => 'Other region report',
            'region_id' => $this->regionB->id,
            'category_id' => $this->categoryLeak->id,
            'status' => 'pending',
        ]);

        Livewire::test(ReportVerificationQueue::class)
            ->set('regionFilter', (string) $this->regionB->id)
            ->call('applyFilters')
            ->assertSee('Assigned region report')
            ->assertDontSee('Other region report')
            ->assertSet('appliedRegion', (string) $this->regionA->id);
    }

    public function test_queue_filters_reports_by_category(): void
    {
        $leakReport = Report::create([
            'ticket_number' => 'AIR-003',
            'title' => 'Huge water leak',
            'detailed_address' => 'Jl. Senopati',
            'reporter_name' => 'Bambang',
            'region_id' => $this->regionA->id,
            'category_id' => $this->categoryLeak->id,
            'status' => 'New',
        ]);

        $qualityReport = Report::create([
            'ticket_number' => 'AIR-004',
            'title' => 'Muddy brown water',
            'detailed_address' => 'Jl. Suryo',
            'reporter_name' => 'Putri',
            'region_id' => $this->regionA->id,
            'category_id' => $this->categoryQuality->id,
            'status' => 'New',
        ]);

        Livewire::test(ReportVerificationQueue::class)
            ->set('appliedRegion', 'all')
            ->set('categoryFilter', (string) $this->categoryQuality->id)
            ->call('applyFilters')
            ->assertSee('Muddy brown water')
            ->assertDontSee('Huge water leak');
    }

    public function test_queue_filters_by_both_region_and_category(): void
    {
        Report::create([
            'ticket_number' => 'AIR-005',
            'title' => 'Kebayoran Quality Issue',
            'detailed_address' => 'Jl. Gunawarman',
            'reporter_name' => 'Agus',
            'region_id' => $this->regionA->id,
            'category_id' => $this->categoryQuality->id,
            'status' => 'New',
        ]);

        Report::create([
            'ticket_number' => 'AIR-006',
            'title' => 'Cilandak Quality Issue',
            'detailed_address' => 'Jl. Fatmawati',
            'reporter_name' => 'Hendra',
            'region_id' => $this->regionB->id,
            'category_id' => $this->categoryQuality->id,
            'status' => 'New',
        ]);

        Livewire::test(ReportVerificationQueue::class)
            ->set('regionFilter', (string) $this->regionA->id)
            ->set('categoryFilter', (string) $this->categoryQuality->id)
            ->call('applyFilters')
            ->assertSee('Kebayoran Quality Issue')
            ->assertDontSee('Cilandak Quality Issue');
    }

    public function test_reset_filters_keeps_reports_within_the_assigned_region(): void
    {
        Report::create([
            'ticket_number' => 'AIR-007',
            'title' => 'Kebayoran Report',
            'detailed_address' => 'Jl. Wijaya',
            'reporter_name' => 'Sari',
            'region_id' => $this->regionA->id,
            'category_id' => $this->categoryLeak->id,
            'status' => 'New',
        ]);

        Report::create([
            'ticket_number' => 'AIR-008',
            'title' => 'Cilandak Report',
            'detailed_address' => 'Jl. Fatmawati',
            'reporter_name' => 'Toni',
            'region_id' => $this->regionB->id,
            'category_id' => $this->categoryLeak->id,
            'status' => 'New',
        ]);

        Livewire::test(ReportVerificationQueue::class)
            ->set('regionFilter', (string) $this->regionA->id)
            ->call('applyFilters')
            ->assertDontSee('Cilandak Report')
            ->call('resetFilters')
            ->assertSee('Kebayoran Report')
            ->assertDontSee('Cilandak Report');
    }

    public function test_pending_and_legacy_new_reports_appear_but_reviewed_reports_do_not(): void
    {
        Report::create([
            'ticket_number' => 'AIR-009',
            'title' => 'Pending Verification Report',
            'detailed_address' => 'Jl. Wijaya',
            'reporter_name' => 'Sari',
            'region_id' => $this->regionA->id,
            'category_id' => $this->categoryLeak->id,
            'status' => 'New',
        ]);

        Report::create([
            'ticket_number' => 'AIR-009B',
            'title' => 'Canonical pending report',
            'detailed_address' => 'Jl. Wijaya',
            'reporter_name' => 'Sari',
            'region_id' => $this->regionA->id,
            'category_id' => $this->categoryLeak->id,
            'status' => 'pending',
        ]);

        Report::create([
            'ticket_number' => 'AIR-010',
            'title' => 'Already Verified Report',
            'detailed_address' => 'Jl. Wijaya',
            'reporter_name' => 'Joko',
            'region_id' => $this->regionA->id,
            'category_id' => $this->categoryLeak->id,
            'status' => 'Verified',
        ]);

        Livewire::test(ReportVerificationQueue::class)
            ->set('appliedRegion', 'all')
            ->assertSee('Pending Verification Report')
            ->assertSee('Canonical pending report')
            ->assertDontSee('Already Verified Report');
    }

    public function test_pagination_works_on_reports_queue(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            $report = new Report([
                'ticket_number' => sprintf('AIR-PAG-%03d', $i),
                'title' => 'Report Number '.$i,
                'detailed_address' => 'Address '.$i,
                'reporter_name' => 'Reporter '.$i,
                'region_id' => $this->regionA->id,
                'category_id' => $this->categoryLeak->id,
                'status' => 'New',
            ]);
            $report->timestamps = false;
            $report->created_at = Carbon::now()->subMinutes(10 - $i);
            $report->updated_at = Carbon::now();
            $report->save();
        }

        Livewire::test(ReportVerificationQueue::class)
            ->set('appliedRegion', (string) $this->regionA->id)
            ->assertSee('Report Number 8')
            ->assertSee('Report Number 7')
            ->call('gotoPage', 2)
            ->assertSee('Report Number 2')
            ->assertSee('Report Number 1');
    }
}
