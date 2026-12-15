<?php

namespace Tests\Browser;

use App\Models\Report;
use App\Models\ReportNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class NotificationsTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_resident_opens_unread_notifications_page(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $report = Report::factory()->for($resident, 'resident')->create([
            'ticket_number' => 'AIR-261008-012',
        ]);

        ReportNotification::factory()->create([
            'user_id' => $resident->id,
            'report_id' => $report->id,
            'title' => 'Repair Completed',
            'message' => 'Repair Completed: Budi Santoso completed the repair. Please review and confirm the resolution.',
        ]);

        $this->browse(function (Browser $browser) use ($resident) {
            $browser->loginAs($resident)
                ->resize(1280, 800)
                ->visit('/notifications')
                ->waitFor('[data-test="notifications-page"]')
                ->assertSee('Notifications')
                ->assertSee('AIR-261008-012')
                ->assertSee('Repair Completed')
                ->assertSee('Unread')
                ->assertSeeIn('[data-test="unread-badge"]', '1 unread')
                ->assertSeeIn('[data-test="sidebar-unread-count"]', '1')
                ->assertSee('Open Report')
                ->screenshot('TC-UC14-PBI36-M-01');
        });
    }

    public function test_resident_marks_all_notifications_as_read(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $report = Report::factory()->for($resident, 'resident')->create([
            'ticket_number' => 'AIR-261008-012',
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
                ->assertDontSee('Unread')
                ->assertSee('Read')
                ->screenshot('TC-UC14-PBI37-M-01');
        });
    }
}
