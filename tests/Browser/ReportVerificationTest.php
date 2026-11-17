<?php

namespace Tests\Browser;

use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ReportVerificationTest extends DuskTestCase
{
    use DatabaseMigrations;

    private Region $regionKebayoran;

    private Region $regionCilandak;

    private IssueCategory $categoryPipeLeak;

    private IssueCategory $categoryWaterQuality;

    private User $officer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->regionKebayoran = Region::create([
            'code' => 'KBY',
            'name' => 'Kebayoran Baru',
            'level' => 'district',
        ]);

        $this->regionCilandak = Region::create([
            'code' => 'CLD',
            'name' => 'Cilandak',
            'level' => 'district',
        ]);

        $this->categoryPipeLeak = IssueCategory::create([
            'name' => 'Pipe leak',
            'description' => 'Pipe leak',
            'default_priority' => 'high',
            'target_hours' => 12,
            'is_active' => true,
        ]);

        $this->categoryWaterQuality = IssueCategory::create([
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
            'region_id' => $this->regionKebayoran->id,
        ]);

        // Create sample reports matching PBI 21, 22, 51
        Report::create([
            'ticket_number' => 'AIR-261011-001',
            'title' => 'Leaking pipe on Wijaya II Street',
            'detailed_address' => 'Jl. Wijaya II No. 12',
            'reporter_name' => 'Rina Sari',
            'reporter_phone' => '081234567801',
            'region_id' => $this->regionKebayoran->id,
            'category_id' => $this->categoryPipeLeak->id,
            'status' => 'New',
            'photo_path' => 'evidence/pipe-leak-photo.jpg',
            'video_path' => 'evidence/pipe-inspection.mp4',
            'created_at' => now()->subMinutes(20),
        ]);

        Report::create([
            'ticket_number' => 'AIR-261011-002',
            'title' => 'Cloudy water at a residence',
            'detailed_address' => 'Jl. Senopati No. 45',
            'reporter_name' => 'Budi Santoso',
            'region_id' => $this->regionKebayoran->id,
            'category_id' => $this->categoryWaterQuality->id,
            'status' => 'New',
            'created_at' => now()->subMinutes(30),
        ]);

        Report::create([
            'ticket_number' => 'AIR-261011-003',
            'title' => 'Burst main pipe Fatmawati',
            'detailed_address' => 'Jl. RS Fatmawati No. 10',
            'reporter_name' => 'Eko Prasetyo',
            'region_id' => $this->regionCilandak->id,
            'category_id' => $this->categoryPipeLeak->id,
            'status' => 'New',
            'created_at' => now()->subMinutes(40),
        ]);
    }

    public function test_officer_sees_report_verification_queue_and_can_filter(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->officer)
                ->visit('/verification')
                ->assertSee('Verify Reports')
                ->assertSee('Review resident reports and determine the appropriate next steps.')
                ->assertSee('Pending verification')
                ->assertSee('Received today')
                ->assertSee('Assigned region')
                ->assertSee('New Reports')
                ->assertSee('Sort: newest first')
                ->assertSee('Leaking pipe on Wijaya II Street')
                ->assertSee('AIR-261011-001')
                ->assertSee('Rina Sari')
                // Filter by Category: Water quality
                ->select('#categoryFilter', (string) $this->categoryWaterQuality->id)
                ->click('#btn-apply-filters')
                ->pause(600)
                ->assertSee('Cloudy water at a residence')
                ->assertDontSee('Leaking pipe on Wijaya II Street')
                // Reset Filters
                ->click('#btn-reset-filters')
                ->pause(600)
                ->assertSee('Leaking pipe on Wijaya II Street')
                ->assertSee('Cloudy water at a residence');
        });
    }

    /**
     * PBI #22: Officer can view report details, address, and enlarge attached photo evidence.
     */
    public function test_officer_can_view_report_details_and_photo_evidence(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->officer)
                ->visit('/verification')
                ->waitFor('#view-details-1')
                ->click('#view-details-1')
                ->assertPathIs('/verification/1')
                ->assertSee('AIR-261011-001')
                ->assertSee('Leaking pipe on Wijaya II Street')
                ->assertSee('Jl. Wijaya II No. 12')
                ->assertSee('Rina Sari')
                ->assertSee('Photo Evidence')
                ->assertPresent('#report-photo-image')
                // Enlarge photo modal
                ->click('#btn-enlarge-photo')
                ->pause(300)
                ->assertPresent('#photo-lightbox-modal')
                ->click('#btn-close-photo-modal')
                ->pause(300)
                ->assertMissing('#photo-lightbox-modal');
        });
    }

    /**
     * PBI #51: Officer can play and examine video evidence in report details.
     */
    public function test_officer_can_play_video_evidence_in_report_details(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->officer)
                ->visit('/verification/1')
                ->assertSee('Video Evidence Player')
                ->assertSee('Video Available')
                ->assertPresent('#report-video-player')
                // Back button returns to queue
                ->click('#btn-back-to-queue')
                ->assertPathIs('/verification')
                ->assertSee('Verify Reports');
        });
    }
}
