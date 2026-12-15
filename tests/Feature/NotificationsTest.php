<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\ReportNotification;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_history_creation_creates_notification_for_report_resident(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $technician = User::factory()->create(['role' => 'technician', 'name' => 'Budi Santoso']);
        $report = Report::factory()->for($resident, 'resident')->create();

        ReportStatusHistory::factory()->for($report)->create([
            'changed_by' => $technician->id,
            'from_status' => 'in_progress',
            'to_status' => 'completed',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $resident->id,
            'report_id' => $report->id,
            'title' => 'Repair Completed',
        ]);
        $this->assertStringContainsString('Budi Santoso completed the repair', ReportNotification::first()->message);
    }

    public function test_resident_sees_only_own_notifications_newest_first(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $other = User::factory()->create(['role' => 'resident']);
        $ownReport = Report::factory()->for($resident, 'resident')->create();
        $otherReport = Report::factory()->for($other, 'resident')->create();

        ReportNotification::factory()->create([
            'user_id' => $resident->id,
            'report_id' => $ownReport->id,
            'title' => 'Accepted',
            'created_at' => '2026-10-08 02:10:00',
        ]);
        ReportNotification::factory()->create([
            'user_id' => $resident->id,
            'report_id' => $ownReport->id,
            'title' => 'Repair Completed',
            'created_at' => '2026-10-12 05:22:00',
        ]);
        ReportNotification::factory()->create([
            'user_id' => $other->id,
            'report_id' => $otherReport->id,
            'title' => 'Other Resident',
        ]);

        $this->actingAs($resident);

        Livewire::test('pages::notifications.index')
            ->assertSee('Repair Completed')
            ->assertSee('Accepted')
            ->assertDontSee('Other Resident')
            ->assertSee('2 unread');
    }

    public function test_guest_is_redirected_and_other_user_list_is_isolated(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $report = Report::factory()->for($resident, 'resident')->create();
        ReportNotification::factory()->create([
            'user_id' => $resident->id,
            'report_id' => $report->id,
        ]);

        $this->get(route('notifications.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => 'resident']))
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('No notifications yet.');
    }

    public function test_resident_can_mark_one_notification_as_read(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $other = User::factory()->create(['role' => 'resident']);
        $report = Report::factory()->for($resident, 'resident')->create();
        $otherReport = Report::factory()->for($other, 'resident')->create();
        $notification = ReportNotification::factory()->create([
            'user_id' => $resident->id,
            'report_id' => $report->id,
        ]);
        $otherNotification = ReportNotification::factory()->create([
            'user_id' => $other->id,
            'report_id' => $otherReport->id,
        ]);

        $this->actingAs($resident);

        Livewire::test('pages::notifications.index')
            ->call('markAsRead', $notification->id)
            ->assertSee('All notifications marked as read');

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_resident_can_mark_all_notifications_as_read(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $other = User::factory()->create(['role' => 'resident']);
        $report = Report::factory()->for($resident, 'resident')->create();
        $otherReport = Report::factory()->for($other, 'resident')->create();
        $notifications = ReportNotification::factory()->count(2)->create([
            'user_id' => $resident->id,
            'report_id' => $report->id,
        ]);
        $otherNotification = ReportNotification::factory()->create([
            'user_id' => $other->id,
            'report_id' => $otherReport->id,
        ]);

        $this->actingAs($resident);

        Livewire::test('pages::notifications.index')
            ->call('markAllAsRead')
            ->assertSee('All notifications marked as read');

        foreach ($notifications as $notification) {
            $this->assertNotNull($notification->fresh()->read_at);
        }
        $this->assertNull($otherNotification->fresh()->read_at);
    }
}
