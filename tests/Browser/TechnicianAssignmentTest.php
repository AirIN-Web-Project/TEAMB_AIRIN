<?php

namespace Tests\Browser;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TechnicianAssignmentTest extends DuskTestCase
{
    use DatabaseMigrations;

    private Region $regionA;

    private Region $regionB;

    private IssueCategory $category;

    private User $officer;

    private Technician $techAvailable;

    private Technician $techFull;

    private Technician $techUnavailable;

    private Technician $techOtherRegion;

    private Report $acceptedReport;

    private Report $needsReplacementReport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->regionA = Region::factory()->create(['name' => 'Kebayoran Baru']);
        $this->regionB = Region::factory()->create(['name' => 'Cilandak']);

        $this->category = IssueCategory::factory()->create([
            'name' => 'Pipe leak',
            'default_priority' => 'high',
            'target_hours' => 12,
            'is_active' => true,
        ]);

        $this->officer = User::factory()->create([
            'name' => 'Budi Officer',
            'email' => 'budi.officer@airin.id',
            'role' => 'officer',
            'region_id' => $this->regionA->id,
            'is_active' => true,
        ]);

        $this->techAvailable = Technician::factory()->create([
            'name' => 'Andi Wijaya',
            'region_id' => $this->regionA->id,
            'is_active' => true,
            'is_available' => true,
            'availability' => 'available',
            'max_active_tasks' => 3,
        ]);

        $this->techFull = Technician::factory()->create([
            'name' => 'Rizky Overload',
            'region_id' => $this->regionA->id,
            'is_active' => true,
            'is_available' => true,
            'availability' => 'available',
            'max_active_tasks' => 1,
        ]);

        $this->techUnavailable = Technician::factory()->unavailable()->create([
            'name' => 'Dika Unavailable',
            'region_id' => $this->regionA->id,
            'is_active' => true,
            'max_active_tasks' => 3,
        ]);

        $this->techOtherRegion = Technician::factory()->create([
            'name' => 'Fajar Cilandak',
            'region_id' => $this->regionB->id,
            'is_active' => true,
            'is_available' => true,
            'availability' => 'available',
            'max_active_tasks' => 3,
        ]);

        // Give techFull 1 active task so it hits max_active_tasks = 1 (PBI 28)
        $busyReport = Report::factory()->create([
            'ticket_number' => 'AIR-BUSY-001',
            'region_id' => $this->regionA->id,
            'category_id' => $this->category->id,
            'status' => ReportStatus::Assigned,
        ]);

        ReportAssignment::create([
            'report_id' => $busyReport->id,
            'technician_id' => $this->techFull->id,
            'assigned_by' => $this->officer->id,
            'deadline' => now()->addHours(8),
            'status' => ReportAssignment::STATUS_ACTIVE,
        ]);

        // Report ready for assignment (PBI 25 & PBI 26)
        $this->acceptedReport = Report::factory()->create([
            'ticket_number' => 'AIR-ASSIGN-101',
            'region_id' => $this->regionA->id,
            'category_id' => $this->category->id,
            'title' => 'Main pipe leak on Jl. Senopati',
            'status' => ReportStatus::Accepted,
            'priority' => 'high',
        ]);

        // Assigned report whose technician is unavailable (PBI 27)
        $this->needsReplacementReport = Report::factory()->create([
            'ticket_number' => 'AIR-REPLACE-102',
            'region_id' => $this->regionA->id,
            'category_id' => $this->category->id,
            'title' => 'Broken water meter on Jl. Gunawarman',
            'status' => ReportStatus::Assigned,
            'priority' => 'urgent',
        ]);

        ReportAssignment::create([
            'report_id' => $this->needsReplacementReport->id,
            'technician_id' => $this->techUnavailable->id,
            'assigned_by' => $this->officer->id,
            'deadline' => now()->addHours(12),
            'status' => ReportAssignment::STATUS_ACTIVE,
        ]);
    }

    /**
     * PBI 25, PBI 26, and PBI 28: View regional technicians, respect active task limit, and assign with deadline.
     */
    public function test_officer_can_view_regional_technicians_and_assign_within_task_limit(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->officer)
                ->visit('/officer/assignments')
                ->assertSee('Technician Assignments')
                ->assertSee('AIR-ASSIGN-101')
                ->click('#manage-assignment-'.$this->acceptedReport->id)
                ->waitFor('#regional-technicians-card')
                // PBI 25: Only regional available technicians shown; other region hidden
                ->assertSee('Andi Wijaya')
                ->assertDontSee('Fajar Cilandak')
                // PBI 28: Technician at active task limit shows Task Limit Reached & button disabled
                ->assertSee('Rizky Overload')
                ->assertPresent('#limit-badge-'.$this->techFull->id)
                ->assertDisabled('#select-tech-'.$this->techFull->id)
                // PBI 26: Select available technician and confirm assignment with deadline
                ->click('#select-tech-'.$this->techAvailable->id)
                ->pause(300)
                ->click('#btn-assign-technician')
                ->waitFor('#assignment-success-alert')
                ->assertSee('Technician assigned successfully with handling deadline.')
                ->assertSee('Andi Wijaya');
        });
    }

    /**
     * PBI 27: Officer can replace an unavailable technician with an available regional technician.
     */
    public function test_officer_can_replace_unavailable_technician(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->officer)
                ->visit('/officer/assignments/'.$this->needsReplacementReport->id)
                ->waitFor('#unavailable-tech-warning')
                ->assertSee('Technician Unavailable')
                ->assertSee('Dika Unavailable')
                ->click('#select-tech-'.$this->techAvailable->id)
                ->pause(300)
                ->type('#replacementReason', 'Technician is on emergency leave')
                ->click('#btn-replace-technician')
                ->waitFor('#assignment-success-alert')
                ->assertSee('Technician replaced successfully.')
                ->assertSeeIn('#current-assigned-tech-name', 'Andi Wijaya');
        });
    }
}
