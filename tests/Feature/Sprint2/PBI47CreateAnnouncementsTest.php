<?php

namespace Tests\Feature\Sprint2;

use App\Models\Announcement;

class PBI47CreateAnnouncementsTest extends SprintTwoFeatureTestCase
{
    public function test_admin_can_create_an_announcement_as_a_draft(): void
    {
        $admin = $this->account('admin');
        $region = $this->recapRegion();

        $this->actingAs($admin)->get(route('admin.announcements.create'))
            ->assertOk()->assertSee('Save Draft')->assertSee('Publish Now');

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

    public function test_admin_can_create_and_publish_an_announcement_for_residents(): void
    {
        $admin = $this->account('admin');
        $resident = $this->account('resident');

        $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'title' => 'Immediate water notice',
            'body' => 'Residents can see this published notice.',
            'submission_action' => 'publish',
        ])->assertRedirect();

        $announcement = Announcement::where('title', 'Immediate water notice')->firstOrFail();
        $this->assertTrue($announcement->is_published);
        $this->assertNotNull($announcement->published_at);
        $this->assertSame(1, Announcement::where('title', 'Immediate water notice')->count());

        $this->actingAs($resident)->get(route('resident.announcements.index'))
            ->assertOk()->assertSee('Immediate water notice');
    }

    public function test_announcement_creation_validates_required_content(): void
    {
        $this->actingAs($this->account('admin'))->post(route('admin.announcements.store'), [
            'title' => '',
            'body' => '',
        ])->assertSessionHasErrors(['title', 'body']);

        $this->assertSame(0, Announcement::count());
    }

    public function test_resident_cannot_create_an_announcement(): void
    {
        $this->actingAs($this->account('resident'))
            ->post(route('admin.announcements.store'), ['title' => 'Unauthorized', 'body' => 'Not allowed.'])
            ->assertForbidden();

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
            'published_at' => $publicationDate,
            'expires_at' => $expiryDate,
            'submission_action' => 'publish',
        ])->assertRedirect();

        $announcement = Announcement::where('title', 'Scheduled maintenance')->firstOrFail();
        $this->assertTrue($announcement->is_published);
        $this->assertSame($publicationDate, $announcement->published_at->format('Y-m-d'));
        $this->assertSame($expiryDate, $announcement->expires_at->format('Y-m-d'));
    }

    public function test_expiry_date_must_be_after_publication_date(): void
    {
        $this->actingAs($this->account('admin'))->post(route('admin.announcements.store'), [
            'title' => 'Invalid schedule',
            'body' => 'The expiry must follow publication.',
            'published_at' => '2027-01-10',
            'expires_at' => '2027-01-09',
        ])->assertSessionHasErrors('expires_at');
    }
}
