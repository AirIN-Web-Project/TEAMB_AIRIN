<?php

namespace Tests\Feature;

use App\Livewire\ReportVerificationDetails;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportVerificationDetailsTest extends TestCase
{
    use RefreshDatabase;

    private Region $region;

    private IssueCategory $category;

    private User $officer;

    private Report $reportWithMedia;

    private Report $reportWithoutMedia;

    protected function setUp(): void
    {
        parent::setUp();

        $this->region = Region::create([
            'code' => 'KBY',
            'name' => 'Kebayoran Baru',
            'level' => 'district',
        ]);

        $this->category = IssueCategory::create([
            'name' => 'Pipe leak',
            'description' => 'Pipe leak',
            'default_priority' => 'high',
            'target_hours' => 12,
            'is_active' => true,
        ]);

        $this->officer = User::create([
            'name' => 'Budi',
            'email' => 'budi@airin.id',
            'password' => bcrypt('password'),
            'role' => 'officer',
            'region_id' => $this->region->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->officer);

        $this->reportWithMedia = Report::create([
            'ticket_number' => 'AIR-261011-001',
            'title' => 'Leaking pipe on Wijaya II Street',
            'description' => 'Clean water pipe leaking in front of house number 12.',
            'detailed_address' => 'Jl. Wijaya II No. 12, RT 02/RW 04, Kebayoran Baru',
            'reporter_name' => 'Rina Sari',
            'reporter_phone' => '081234567801',
            'region_id' => $this->region->id,
            'category_id' => $this->category->id,
            'status' => 'New',
            'priority' => 'High',
            'photo_path' => 'evidence/pipe-leak-photo.jpg',
            'video_path' => 'evidence/pipe-inspection.mp4',
        ]);

        $this->reportWithoutMedia = Report::create([
            'ticket_number' => 'AIR-261011-002',
            'title' => 'Low water pressure complaint',
            'description' => 'Water flow is very low since 6 AM.',
            'detailed_address' => 'Jl. Senopati No. 45, Kebayoran Baru',
            'reporter_name' => 'Budi Santoso',
            'reporter_phone' => '081234567802',
            'region_id' => $this->region->id,
            'category_id' => $this->category->id,
            'status' => 'New',
            'photo_path' => null,
            'video_path' => null,
        ]);
    }

    /**
     * PBI #22: Officer can view full report details before deciding.
     */
    public function test_officer_can_view_report_details_page_with_complete_information(): void
    {
        $response = $this->actingAs($this->officer)->get(route('reports.verification.details', $this->reportWithMedia));

        $response->assertOk()
            ->assertSee('AIR-261011-001')
            ->assertSee('Leaking pipe on Wijaya II Street')
            ->assertSee('Clean water pipe leaking in front of house number 12.')
            ->assertSee('Jl. Wijaya II No. 12, RT 02/RW 04, Kebayoran Baru')
            ->assertSee('Rina Sari')
            ->assertSee('081234567801')
            ->assertSee('Kebayoran Baru')
            ->assertSee('Pipe leak')
            ->assertSee('Back to Queue');
    }

    /**
     * PBI #22: Officer can view photo attached to a report.
     */
    public function test_officer_can_view_attached_photo_evidence(): void
    {
        Livewire::test(ReportVerificationDetails::class, ['report' => $this->reportWithMedia])
            ->assertSee('Photo Evidence')
            ->assertSee('Photo Attached')
            ->assertSee('evidence/pipe-leak-photo.jpg')
            ->assertDontSee('No photo evidence attached');
    }

    /**
     * PBI #22: Report without photo displays proper fallback notice.
     */
    public function test_report_without_photo_displays_empty_state_placeholder(): void
    {
        Livewire::test(ReportVerificationDetails::class, ['report' => $this->reportWithoutMedia])
            ->assertSee('Photo Evidence')
            ->assertSee('No photo evidence attached')
            ->assertDontSee('evidence/pipe-leak-photo.jpg');
    }

    /**
     * PBI #22: Photo modal lightbox can be toggled open and closed.
     */
    public function test_officer_can_toggle_photo_modal_lightbox(): void
    {
        Livewire::test(ReportVerificationDetails::class, ['report' => $this->reportWithMedia])
            ->assertSet('showPhotoModal', false)
            ->call('openPhotoModal')
            ->assertSet('showPhotoModal', true)
            ->assertSee('Close Preview')
            ->call('closePhotoModal')
            ->assertSet('showPhotoModal', false);
    }

    /**
     * PBI #51: Officer can play video attached to a report in details.
     */
    public function test_officer_can_view_video_player_when_video_is_attached(): void
    {
        Livewire::test(ReportVerificationDetails::class, ['report' => $this->reportWithMedia])
            ->assertSee('Video Evidence Player')
            ->assertSee('Video Available')
            ->assertSee('evidence/pipe-inspection.mp4')
            ->assertSee('controls')
            ->assertDontSee('No video evidence attached');
    }

    /**
     * PBI #51: Report without video displays proper fallback notice.
     */
    public function test_report_without_video_displays_empty_state_placeholder(): void
    {
        Livewire::test(ReportVerificationDetails::class, ['report' => $this->reportWithoutMedia])
            ->assertSee('Video Evidence Player')
            ->assertSee('No video evidence attached')
            ->assertDontSee('evidence/pipe-inspection.mp4');
    }

    /**
     * Integration: Queue table action link directs directly to report details.
     */
    public function test_queue_view_details_link_points_to_details_route(): void
    {
        $response = $this->actingAs($this->officer)->get(route('reports.verification'));

        $response->assertOk()
            ->assertSee(route('reports.verification.details', $this->reportWithMedia->id));
    }

    public function test_officer_cannot_view_report_details_outside_assigned_region(): void
    {
        $otherRegion = Region::create([
            'code' => 'CLD',
            'name' => 'Cilandak',
            'level' => 'district',
        ]);
        $otherReport = Report::create([
            'ticket_number' => 'AIR-OTHER-REGION',
            'region_id' => $otherRegion->id,
            'category_id' => $this->category->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->officer)
            ->get(route('reports.verification.details', $otherReport))
            ->assertNotFound();
    }
}
