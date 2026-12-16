<?php

namespace Tests\Feature\Sprint2;

use App\Models\Announcement;

class PBI47CreateAnnouncementsTest extends SprintTwoFeatureTestCase
{
    public function test_admin_can_create_an_announcement_as_a_draft(): void
    {
        $admin = $this->account('admin');
        $region = $this->recapRegion();

        $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'title' => 'Planned service interruption',
            'body' => 'Water service will be interrupted for maintenance.',
            'region_id' => $region->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('announcements', [
            'title' => 'Planned service interruption',
            'body' => 'Water service will be interrupted for maintenance.',
            'region_id' => $region->id,
            'created_by' => $admin->id,
            'is_published' => false,
        ]);
    }

    public function test_announcement_creation_validates_required_content(): void
    {
        $this->actingAs($this->account('admin'))->post(route('admin.announcements.store'), [
            'title' => '',
            'body' => '',
        ])->assertSessionHasErrors(['title', 'body']);

        $this->assertSame(0, Announcement::count());
    }

    public function test_admin_can_schedule_a_future_announcement(): void
    {
        $admin = $this->account('admin');
        $publicationDate = now()->addDays(3)->toDateString();
        $expiryDate = now()->addDays(5)->toDateString();

        $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'title' => 'Scheduled maintenance',
            'body' => 'This notice will become visible later.',
            'published_at' => $publicationDate.' 00:00:00',
            'expires_at' => $expiryDate.' 00:00:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('announcements', [
            'title' => 'Scheduled maintenance',
            'published_at' => $publicationDate.' 00:00:00',
            'expires_at' => $expiryDate.' 00:00:00',
            'is_published' => false,
        ]);
    }

    public function test_expiry_date_must_be_after_publication_date(): void
    {
        $this->actingAs($this->account('admin'))->post(route('admin.announcements.store'), [
            'title' => 'Invalid schedule',
            'body' => 'The expiry must follow publication.',
            'published_at' => '2027-01-10',
            'expires_at' => '2027-01-09',
        ])->assertSessionHasErrors('expires_at');

        $this->assertSame(0, Announcement::count());
    }

    public function test_resident_cannot_create_an_announcement(): void
    {
        $this->actingAs($this->account('resident'))
            ->post(route('admin.announcements.store'), ['title' => 'Unauthorized', 'body' => 'Not allowed.'])
            ->assertForbidden();

        $this->assertSame(0, Announcement::count());
    }
}
