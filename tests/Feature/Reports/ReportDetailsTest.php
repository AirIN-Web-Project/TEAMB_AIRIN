<?php

namespace Tests\Feature\Reports;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ReportDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $report = Report::factory()->create();

        $this->get(route('reports.show', $report))->assertRedirect(route('login'));
    }

    public function test_resident_sees_the_full_report_information(): void
    {
        $user = User::factory()->create();

        $report = Report::factory()
            ->for($user, 'resident')
            ->for(Region::factory()->state(['name' => 'Cilodong']))
            ->for(IssueCategory::factory()->state(['name' => 'No Water Supply']), 'category')
            ->create([
                'ticket_number' => 'AIR-261011-018',
                'address' => 'Jl. Melati No. 18, RT 03/RW 02',
                'description' => 'Water stopped flowing at 06:00 WIB.',
                'created_at' => '2026-10-11 01:15:00',
            ]);

        $this->actingAs($user)
            ->get(route('reports.show', $report))
            ->assertOk()
            ->assertSee('AIR-261011-018')
            ->assertSee('No Water Supply')
            ->assertSee('Cilodong')
            ->assertSee('Jl. Melati No. 18, RT 03/RW 02')
            ->assertSee('Water stopped flowing at 06:00 WIB.')
            ->assertSee('11 Oct 2026, 08:15 WIB')
            ->assertSee('Pending Verification')
            ->assertSee('No photo attached.');
    }

    public function test_other_residents_cannot_open_the_report(): void
    {
        $report = Report::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('reports.show', $report))
            ->assertForbidden();
    }

    public function test_progress_timeline_lists_status_changes_in_order(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create([
            'status' => ReportStatus::InProgress,
            'created_at' => '2026-10-08 00:45:00',
        ]);

        ReportStatusHistory::factory()->for($report)->create(['from_status' => null, 'to_status' => ReportStatus::Pending, 'created_at' => '2026-10-08 00:45:00']);
        ReportStatusHistory::factory()->for($report)->create(['from_status' => ReportStatus::Assigned, 'to_status' => ReportStatus::InProgress, 'created_at' => '2026-10-09 01:30:00']);
        ReportStatusHistory::factory()->for($report)->create(['from_status' => ReportStatus::Pending, 'to_status' => ReportStatus::Accepted, 'created_at' => '2026-10-08 02:10:00', 'note' => 'Checked by phone.']);
        ReportStatusHistory::factory()->for($report)->create(['from_status' => ReportStatus::Accepted, 'to_status' => ReportStatus::Assigned, 'created_at' => '2026-10-08 03:00:00']);

        $this->actingAs($user)
            ->get(route('reports.show', $report))
            ->assertSeeInOrder([
                'Report submitted', '8 Oct 2026, 07:45 WIB',
                'Accepted by officer', '8 Oct 2026, 09:10 WIB', 'Checked by phone.',
                'Assigned to technician', '8 Oct 2026, 10:00 WIB',
                'Repair in progress', '9 Oct 2026, 08:30 WIB',
            ])
            ->assertDontSee('An officer will review your report.');
    }

    public function test_pending_report_can_be_edited_or_cancelled(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create();

        $this->actingAs($user)
            ->get(route('reports.show', $report))
            ->assertSee('You can still edit or cancel this report')
            ->assertSee(route('reports.edit', $report))
            ->assertSee('data-test="cancel-report"', false)
            ->assertSee('An officer will review your report.');
    }

    public function test_verified_report_cannot_be_edited_or_cancelled(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create(['status' => ReportStatus::Accepted]);

        $this->actingAs($user)
            ->get(route('reports.show', $report))
            ->assertSee('Report verified')
            ->assertDontSee(route('reports.edit', $report))
            ->assertDontSee('data-test="cancel-report"', false);
    }

    public function test_resident_can_cancel_a_pending_report(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create();

        $this->actingAs($user);

        Livewire::test('pages::reports.show', ['report' => $report])
            ->call('cancelReport')
            ->assertRedirect(route('reports.show', $report));

        $this->assertSame(ReportStatus::Cancelled, $report->fresh()->status);
        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $report->id,
            'changed_by' => $user->id,
            'from_status' => 'pending',
            'to_status' => 'cancelled',
        ]);
        $this->assertSame('Your report has been cancelled.', session('report-notice.text'));
    }

    public function test_cancelled_report_shows_the_cancellation(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create(['status' => ReportStatus::Cancelled]);
        ReportStatusHistory::factory()->for($report)->create(['changed_by' => $user->id, 'to_status' => ReportStatus::Cancelled]);

        $this->actingAs($user)
            ->get(route('reports.show', $report))
            ->assertSee('This report has been cancelled')
            ->assertSee('Report cancelled')
            ->assertDontSee('data-test="cancel-report"', false);
    }

    public function test_report_verified_while_the_page_is_open_is_not_cancelled(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create();

        $this->actingAs($user);

        $page = Livewire::test('pages::reports.show', ['report' => $report]);

        $report->update(['status' => ReportStatus::Accepted]);

        $page->call('cancelReport');

        $this->assertSame(ReportStatus::Accepted, $report->fresh()->status);
        $this->assertDatabaseMissing('report_status_histories', ['report_id' => $report->id, 'to_status' => 'cancelled']);
        $this->assertSame('warning', session('report-notice.type'));
    }

    public function test_owner_can_view_the_attached_photo(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $path = UploadedFile::fake()->image('tap.jpg')->store('reports', 'local');
        $report = Report::factory()->for($user, 'resident')->create(['photo_path' => $path]);

        $this->actingAs($user)
            ->get(route('reports.show', $report))
            ->assertSee('Photo attachment')
            ->assertSee('JPG');

        $this->get(route('reports.photo', $report))->assertOk();
    }

    public function test_other_residents_cannot_view_the_photo(): void
    {
        Storage::fake('local');

        $path = UploadedFile::fake()->image('tap.jpg')->store('reports', 'local');
        $report = Report::factory()->create(['photo_path' => $path]);

        $this->actingAs(User::factory()->create())
            ->get(route('reports.photo', $report))
            ->assertForbidden();
    }

    public function test_report_without_photo_returns_not_found(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create();

        $this->actingAs($user)
            ->get(route('reports.photo', $report))
            ->assertNotFound();
    }

    public function test_report_history_links_to_the_details_page(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create();

        $this->actingAs($user)
            ->get(route('reports.index'))
            ->assertSee(route('reports.show', $report));
    }

    public function test_resident_who_cancelled_a_report_can_still_delete_their_account(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user, 'resident')->create(['status' => ReportStatus::Cancelled]);
        ReportStatusHistory::factory()->for($report)->create(['changed_by' => $user->id, 'to_status' => ReportStatus::Cancelled]);

        $user->delete();

        $this->assertModelMissing($report);
        $this->assertDatabaseCount('report_status_histories', 0);
    }
}
