<?php

namespace Tests\Browser;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportNotification;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class NotificationsTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_tc_notification_001_status_change_creates_an_unread_notification_for_the_resident(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $officer = User::factory()->create(['role' => 'officer']);
        $report = Report::factory()->for($resident, 'resident')->create([
            'ticket_number' => 'AIR-261008-021',
            'status' => ReportStatus::Pending,
        ]);

        $report->update(['status' => ReportStatus::Accepted]);
        ReportStatusHistory::factory()->for($report)->create([
            'changed_by' => $officer->id,
            'from_status' => ReportStatus::Pending,
            'to_status' => ReportStatus::Accepted,
            'note' => 'Report verified and accepted.',
        ]);

        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $report->id,
            'changed_by' => $officer->id,
            'from_status' => ReportStatus::Pending->value,
            'to_status' => ReportStatus::Accepted->value,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $resident->id,
            'report_id' => $report->id,
            'title' => 'Accepted',
            'read_at' => null,
        ]);

        $this->browse(function (Browser $browser) use ($resident) {
            $browser->loginAs($resident)
                ->resize(1280, 800)
                ->visit('/notifications')
                ->waitFor('[data-test="notifications-page"]')
                ->assertSee('Notifications')
                ->assertSee('AIR-261008-021')
                ->assertSee('Accepted')
                ->assertSee('The officer verified and accepted your report.')
                ->assertSee('Unread')
                ->assertSeeIn('[data-test="unread-badge"]', '1 unread')
                ->assertSeeIn('[data-test="sidebar-unread-count"]', '1')
                ->screenshot('TC.Notification.001');
        });
    }

    public function test_tc_notification_002_notifications_are_newest_first_and_show_read_state_markers(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $oldReport = Report::factory()->for($resident, 'resident')->create([
            'ticket_number' => 'AIR-261008-022',
        ]);
        $newReport = Report::factory()->for($resident, 'resident')->create([
            'ticket_number' => 'AIR-261008-023',
        ]);
        $newestReport = Report::factory()->for($resident, 'resident')->create([
            'ticket_number' => 'AIR-261008-024',
        ]);

        ReportNotification::factory()->create([
            'user_id' => $resident->id,
            'report_id' => $oldReport->id,
            'title' => 'Older Read Update',
            'read_at' => '2026-10-08 02:00:00',
            'created_at' => '2026-10-08 01:00:00',
        ]);
        ReportNotification::factory()->create([
            'user_id' => $resident->id,
            'report_id' => $newReport->id,
            'title' => 'Newer Unread Update',
            'read_at' => null,
            'created_at' => '2026-10-08 03:00:00',
        ]);
        ReportNotification::factory()->create([
            'user_id' => $resident->id,
            'report_id' => $newestReport->id,
            'title' => 'Newest Unread Update',
            'read_at' => null,
            'created_at' => '2026-10-08 05:00:00',
        ]);

        $this->browse(function (Browser $browser) use ($resident) {
            $browser->loginAs($resident)
                ->resize(1280, 800)
                ->visit('/notifications')
                ->waitFor('[data-test="notifications-page"]')
                ->assertSeeIn('[data-test="notification-item"]', 'Newest Unread Update')
                ->assertSee('Unread')
                ->assertSee('Read')
                ->assertPresent('[data-test="notification-item"] [class*="bg-[#4f7cff]"]')
                ->screenshot('TC.Notification.002');

            $notifications = $browser->text('[data-test="notifications-page"]');
            $this->assertLessThan(strpos($notifications, 'AIR-261008-023'), strpos($notifications, 'AIR-261008-024'));
            $this->assertLessThan(strpos($notifications, 'AIR-261008-022'), strpos($notifications, 'AIR-261008-023'));
        });
    }

    public function test_tc_notification_003_open_report_link_displays_the_report_timeline(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $report = Report::factory()->for($resident, 'resident')->create([
            'ticket_number' => 'AIR-261008-025',
        ]);
        ReportNotification::factory()->create([
            'user_id' => $resident->id,
            'report_id' => $report->id,
        ]);

        $this->browse(function (Browser $browser) use ($resident, $report) {
            $browser->loginAs($resident)
                ->resize(1280, 800)
                ->visit('/notifications')
                ->waitFor('[data-test="notifications-page"]')
                ->click('[data-test="open-report"]')
                ->waitFor('[data-test="status-timeline-page"]')
                ->assertPathIs('/reports/'.$report->id.'/timeline')
                ->assertSee('Status timeline')
                ->assertSee('AIR-261008-025')
                ->screenshot('TC.Notification.003');
        });
    }

    public function test_tc_notification_004_resident_only_sees_their_own_notifications(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $otherResident = User::factory()->create(['role' => 'resident']);
        $ownReport = Report::factory()->for($resident, 'resident')->create([
            'ticket_number' => 'AIR-261008-026',
        ]);
        $otherReport = Report::factory()->for($otherResident, 'resident')->create([
            'ticket_number' => 'AIR-261008-027',
        ]);

        ReportNotification::factory()->create([
            'user_id' => $resident->id,
            'report_id' => $ownReport->id,
        ]);
        ReportNotification::factory()->create([
            'user_id' => $otherResident->id,
            'report_id' => $otherReport->id,
        ]);

        $this->browse(function (Browser $browser) use ($resident) {
            $browser->loginAs($resident)
                ->resize(1280, 800)
                ->visit('/notifications')
                ->waitFor('[data-test="notifications-page"]')
                ->assertSee('AIR-261008-026')
                ->assertDontSee('AIR-261008-027')
                ->assertSeeIn('[data-test="unread-badge"]', '1 unread')
                ->assertSeeIn('[data-test="sidebar-unread-count"]', '1')
                ->screenshot('TC.Notification.004');
        });
    }

    public function test_tc_notification_005_resident_without_notifications_sees_empty_state_and_zero_unread_count(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);

        $this->browse(function (Browser $browser) use ($resident) {
            $browser->loginAs($resident)
                ->resize(1280, 800)
                ->visit('/notifications')
                ->waitFor('[data-test="no-notifications"]')
                ->assertSeeIn('[data-test="no-notifications"]', 'No notifications yet.')
                ->assertSeeIn('[data-test="unread-badge"]', '0 unread')
                ->assertSeeIn('[data-test="sidebar-unread-count"]', '0')
                ->screenshot('TC.Notification.005');
        });
    }

    public function test_tc_mark_read_001_resident_marks_one_notification_as_read_without_changing_report_status(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $report = Report::factory()->for($resident, 'resident')->create([
            'ticket_number' => 'AIR-261008-028',
            'status' => ReportStatus::Accepted,
        ]);
        ReportNotification::factory()->count(2)->create([
            'user_id' => $resident->id,
            'report_id' => $report->id,
        ]);

        $this->browse(function (Browser $browser) use ($resident) {
            $browser->loginAs($resident)
                ->resize(1280, 800)
                ->visit('/notifications')
                ->waitFor('[data-test="notifications-page"]')
                ->assertSeeIn('[data-test="unread-badge"]', '2 unread')
                ->click('[data-test="mark-read-link"]')
                ->waitForText('1 unread')
                ->assertSee('Read')
                ->assertSee('Unread')
                ->assertSeeIn('[data-test="sidebar-unread-count"]', '1')
                ->screenshot('TC.MarkRead.001');
        });

        $this->assertSame(
            1,
            ReportNotification::where('user_id', $resident->id)->whereNotNull('read_at')->count()
        );
        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => ReportStatus::Accepted->value,
        ]);
    }

    public function test_tc_mark_read_002_resident_marks_all_notifications_as_read(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $report = Report::factory()->for($resident, 'resident')->create([
            'ticket_number' => 'AIR-261008-029',
        ]);

        ReportNotification::factory()->count(2)->create([
            'user_id' => $resident->id,
            'report_id' => $report->id,
        ]);

        $this->browse(function (Browser $browser) use ($resident) {
            $browser->loginAs($resident)
                ->resize(1280, 800)
                ->visit('/notifications')
                ->waitFor('[data-test="notifications-page"]')
                ->assertSeeIn('[data-test="unread-badge"]', '2 unread')
                ->click('[data-test="mark-all-read"]')
                ->waitForText('All notifications marked as read')
                ->assertSeeIn('[data-test="unread-badge"]', '0 unread')
                ->assertSeeIn('[data-test="sidebar-unread-count"]', '0')
                ->assertDontSee('Unread')
                ->assertSee('Read')
                ->screenshot('TC.MarkRead.002');
        });

        $this->assertSame(
            2,
            ReportNotification::where('user_id', $resident->id)->whereNotNull('read_at')->count()
        );
    }

    public function test_tc_mark_read_003_notification_read_state_and_unread_count_persist_after_reload(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $report = Report::factory()->for($resident, 'resident')->create([
            'ticket_number' => 'AIR-261008-030',
        ]);
        ReportNotification::factory()->create([
            'user_id' => $resident->id,
            'report_id' => $report->id,
        ]);

        $this->browse(function (Browser $browser) use ($resident) {
            $browser->loginAs($resident)
                ->resize(1280, 800)
                ->visit('/notifications')
                ->waitFor('[data-test="notifications-page"]')
                ->click('[data-test="mark-read-link"]')
                ->waitForText('0 unread')
                ->visit('/notifications')
                ->waitFor('[data-test="notifications-page"]')
                ->assertSeeIn('[data-test="unread-badge"]', '0 unread')
                ->assertSee('Read')
                ->assertDontSee('Unread')
                ->screenshot('TC.MarkRead.003');
        });

        $this->assertNotNull(
            ReportNotification::where('user_id', $resident->id)->firstOrFail()->read_at
        );
    }

    public function test_tc_mark_read_004_resident_cannot_mark_another_residents_notification_as_read(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $otherResident = User::factory()->create(['role' => 'resident']);
        $ownReport = Report::factory()->for($resident, 'resident')->create([
            'ticket_number' => 'AIR-261008-031',
        ]);
        $otherReport = Report::factory()->for($otherResident, 'resident')->create([
            'ticket_number' => 'AIR-261008-032',
        ]);
        $ownNotification = ReportNotification::factory()->create([
            'user_id' => $resident->id,
            'report_id' => $ownReport->id,
        ]);
        $otherNotification = ReportNotification::factory()->create([
            'user_id' => $otherResident->id,
            'report_id' => $otherReport->id,
        ]);

        $this->browse(function (Browser $browser) use ($resident, $otherNotification) {
            $browser->loginAs($resident)
                ->resize(1280, 800)
                ->visit('/notifications')
                ->waitFor('[data-test="notifications-page"]')
                ->assertSee('AIR-261008-031')
                ->assertDontSee('AIR-261008-032');

            $browser->script(
                "let component = document.querySelector('[data-test=\"notifications-page\"]');".
                "while (component && !component.hasAttribute('wire:id')) component = component.parentElement;".
                "Livewire.find(component.getAttribute('wire:id'))".
                ".call('markAsRead', {$otherNotification->id})".
                ".then(() => { document.body.dataset.markReadAttempt = 'resolved'; })".
                ".catch(() => { document.body.dataset.markReadAttempt = 'rejected'; });"
            );
            $browser->waitUntil("document.body.dataset.markReadAttempt !== undefined")
                ->assertDontSee('AIR-261008-032');

            $this->assertSame('rejected', $browser->script('return document.body.dataset.markReadAttempt;')[0]);
        });

        $this->assertNull($otherNotification->fresh()->read_at);
        $this->assertNull($ownNotification->fresh()->read_at);
    }
}
