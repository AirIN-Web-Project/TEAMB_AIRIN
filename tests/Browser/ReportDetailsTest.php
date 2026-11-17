<?php

namespace Tests\Browser;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ReportDetailsTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_resident_views_the_details_and_progress_of_a_report(): void
    {
        $user = User::factory()->create();

        $report = Report::factory()
            ->for($user, 'resident')
            ->for(Region::factory()->state(['name' => 'Cilodong']))
            ->for(IssueCategory::factory()->state(['name' => 'No Water Supply']), 'category')
            ->create([
                'ticket_number' => 'AIR-261008-007',
                'address' => 'Jl. Melati No. 18, RT 03/RW 02',
                'description' => 'Water stopped flowing at 06:00 WIB.',
                'status' => ReportStatus::InProgress,
                'created_at' => '2026-10-08 00:45:00',
            ]);

        foreach ([
            [null, ReportStatus::Pending, '2026-10-08 00:45:00', null],
            [ReportStatus::Pending, ReportStatus::Accepted, '2026-10-08 02:10:00', 'Checked by phone.'],
            [ReportStatus::Accepted, ReportStatus::Assigned, '2026-10-08 03:00:00', null],
            [ReportStatus::Assigned, ReportStatus::InProgress, '2026-10-09 01:30:00', null],
        ] as [$from, $to, $at, $note]) {
            ReportStatusHistory::factory()->for($report)->create([
                'from_status' => $from,
                'to_status' => $to,
                'created_at' => $at,
                'note' => $note,
            ]);
        }

        $this->browse(function (Browser $browser) use ($user, $report) {
            $browser->loginAs($user)
                ->resize(1280, 800)
                ->visit('/reports')
                ->assertSee('AIR-261008-007')
                ->assertSee('In Progress')
                ->click('[data-test="report-detail-link"]')
                ->waitFor('[data-test="ticket-number"]')
                ->assertPathIs('/reports/'.$report->id)
                ->assertSeeIn('[data-test="ticket-number"]', 'AIR-261008-007')
                ->assertSee('No Water Supply')
                ->assertSee('Cilodong')
                ->assertSee('8 Oct 2026, 07:45 WIB')
                ->assertSee('Jl. Melati No. 18, RT 03/RW 02')
                ->assertSee('Water stopped flowing at 06:00 WIB.')
                ->assertSeeIn('[data-test="report-progress"]', 'Report submitted')
                ->assertSeeIn('[data-test="report-progress"]', 'Accepted by officer')
                ->assertSeeIn('[data-test="report-progress"]', 'Checked by phone.')
                ->assertSeeIn('[data-test="report-progress"]', 'Assigned to technician')
                ->assertSeeIn('[data-test="report-progress"]', 'Repair in progress')
                ->assertSeeIn('[data-test="report-progress"]', '9 Oct 2026, 08:30 WIB')
                ->screenshot('TC.Detail.001');
        });
    }

    public function test_resident_cannot_open_another_residents_report(): void
    {
        $report = Report::factory()->create(['ticket_number' => 'AIR-261011-999']);

        $this->browse(function (Browser $browser) use ($report) {
            $browser->loginAs(User::factory()->create())
                ->resize(1280, 800)
                ->visit('/reports/'.$report->id)
                ->assertTitle('Forbidden')
                ->assertSee('403')
                ->assertDontSee('AIR-261011-999')
                ->screenshot('TC.Detail.002');
        });
    }

    public function test_resident_edits_a_pending_report(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create(['address' => 'Jl. Melati No. 18']);

        $this->browse(function (Browser $browser) use ($user, $report) {
            $browser->loginAs($user)
                ->resize(1280, 800)
                ->visit('/reports/'.$report->id)
                ->assertSee('You can still edit or cancel this report')
                ->click('[data-test="edit-report"]')
                ->waitForText('Update Report Details')
                ->assertInputValue('[data-test="address"]', 'Jl. Melati No. 18')
                ->clear('[data-test="address"]')
                ->type('[data-test="address"]', 'Jl. Mawar No. 5')
                ->click('[data-test="save-report"]')
                ->waitForText('Your changes have been saved.')
                ->assertPathIs('/reports/'.$report->id)
                ->assertSee('Jl. Mawar No. 5')
                ->screenshot('TC.Edit.001');
        });
    }

    public function test_file_that_is_not_an_image_is_rejected_as_the_photo(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create();

        $pdf = sys_get_temp_dir().DIRECTORY_SEPARATOR.'water-bill.pdf';
        file_put_contents($pdf, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n");

        $this->browse(function (Browser $browser) use ($user, $report, $pdf) {
            $browser->loginAs($user)
                ->resize(1280, 800)
                ->visit('/reports/'.$report->id.'/edit')
                ->attach('input[type="file"]', $pdf)
                ->waitForText('The photo field must be an image.')
                ->assertMissing('[data-test="new-photo"]')
                ->click('[data-test="save-report"]')
                ->pause(1000)
                ->assertPathIs('/reports/'.$report->id.'/edit')
                ->assertSee('The photo field must be an image.')
                ->assertDontSee('Your changes have been saved.')
                ->screenshot('TC.Edit.002');
        });

        unlink($pdf);

        $this->assertNull($report->fresh()->photo_path);
    }

    public function test_resident_uploads_a_photo_while_editing(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create();
        $photo = UploadedFile::fake()->image('tap.png', 640, 480);

        $this->browse(function (Browser $browser) use ($user, $report, $photo) {
            $browser->loginAs($user)
                ->visit('/reports/'.$report->id.'/edit')
                ->attach('input[type="file"]', $photo->getPathname())
                ->waitFor('[data-test="new-photo"]')
                ->click('[data-test="save-report"]')
                ->waitForText('Your changes have been saved.')
                ->assertSee('Photo attachment')
                ->assertSee('PNG');
        });

        $path = $report->fresh()->photo_path;

        $this->assertNotNull($path);
        Storage::disk('local')->assertExists($path);
        Storage::disk('local')->delete($path);
    }

    public function test_resident_opens_a_report_from_the_history_and_cancels_it(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create(['ticket_number' => 'AIR-261011-018']);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->resize(1280, 800)
                ->visit('/reports')
                ->click('[data-test="report-detail-link"]')
                ->waitForText('You can still edit or cancel this report')
                ->assertSee('AIR-261011-018')
                ->click('[data-test="cancel-report"]')
                ->waitForText('Cancel this report?')
                ->click('[data-test="confirm-cancel-report"]')
                ->waitForText('Your report has been cancelled.')
                ->assertSee('This report has been cancelled')
                ->assertSeeIn('[data-test="report-progress"]', 'Report cancelled')
                ->assertMissing('[data-test="cancel-report"]')
                ->screenshot('TC.Cancel.001');
        });

        $this->assertSame(ReportStatus::Cancelled, $report->fresh()->status);
    }

    public function test_verified_report_can_no_longer_be_edited_or_cancelled(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create(['status' => ReportStatus::Accepted]);

        $this->browse(function (Browser $browser) use ($user, $report) {
            $browser->loginAs($user)
                ->resize(1280, 800)
                ->visit('/reports/'.$report->id)
                ->assertSee('Report verified')
                ->assertMissing('[data-test="edit-report"]')
                ->assertMissing('[data-test="cancel-report"]')
                ->visit('/reports/'.$report->id.'/edit')
                ->waitForText('This report has already been verified, so it can no longer be edited.')
                ->assertPathIs('/reports/'.$report->id)
                ->assertMissing('[data-test="edit-report"]')
                ->screenshot('TC.Cancel.002');
        });

        $this->assertSame(ReportStatus::Accepted, $report->fresh()->status);
    }
}
