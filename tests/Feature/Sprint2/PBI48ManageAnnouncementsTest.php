<?php

namespace Tests\Feature\Sprint2;

class PBI48ManageAnnouncementsTest extends SprintTwoFeatureTestCase
{
    public function test_admin_can_list_and_edit_announcement_details(): void
    {
        $admin = $this->account('admin');
        $resident = $this->account('resident');
        $announcement = $this->announcement($admin, ['title' => 'Original announcement']);

        $this->actingAs($admin)->get(route('admin.announcements.edit', $announcement))
            ->assertOk()->assertSee('Save Draft')->assertSee('Publish Now');
        $this->actingAs($admin)->get(route('admin.announcements.index'))
            ->assertOk()->assertSee('Original announcement');
        $this->get(route('admin.announcements.edit', $announcement))
            ->assertOk()->assertSee('Original announcement');
        $this->actingAs($resident)->get(route('resident.announcements.index'))
            ->assertSee('Original announcement');
        $this->actingAs($admin);
        $this->put(route('admin.announcements.update', $announcement), [
            'title' => 'Updated announcement',
            'body' => 'Updated resident information.',
            'published_at' => $announcement->published_at->format('Y-m-d'),
            'expires_at' => '',
            'submission_action' => 'draft',
        ])->assertRedirect();

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'title' => 'Updated announcement',
            'body' => 'Updated resident information.',
            'is_published' => false,
        ]);
        $this->actingAs($resident)->get(route('resident.announcements.index'))
            ->assertDontSee('Updated announcement');
    }

    public function test_publish_now_saves_form_changes_and_keeps_a_scheduled_publication_date(): void
    {
        $admin = $this->account('admin');
        $announcement = $this->announcement($admin, [
            'title' => 'Before publish',
            'is_published' => false,
            'published_at' => null,
        ]);
        $region = $this->recapRegion();
        $scheduledDate = now()->addDays(3)->toDateString();

        $this->actingAs($admin)->put(route('admin.announcements.update', $announcement), [
            'title' => 'Published with latest edits',
            'body' => 'The latest form body is included.',
            'region_id' => $region->id,
            'published_at' => $scheduledDate,
            'expires_at' => now()->addDays(5)->toDateString(),
            'submission_action' => 'publish',
        ])->assertRedirect();

        $announcement->refresh();
        $this->assertSame('Published with latest edits', $announcement->title);
        $this->assertSame('The latest form body is included.', $announcement->body);
        $this->assertSame($region->id, $announcement->region_id);
        $this->assertTrue($announcement->is_published);
        $this->assertSame($scheduledDate, $announcement->published_at->format('Y-m-d'));
        $this->assertNotNull($announcement->expires_at);
    }

    public function test_admin_can_publish_and_unpublish_an_announcement(): void
    {
        $admin = $this->account('admin');
        $resident = $this->account('resident');
        $announcement = $this->announcement($admin, ['is_published' => false, 'published_at' => null]);

        $this->actingAs($admin)->patch(route('admin.announcements.publish', $announcement))->assertRedirect();
        $this->assertTrue($announcement->fresh()->is_published);
        $this->assertNotNull($announcement->fresh()->published_at);
        $this->get(route('admin.announcements.index'))
            ->assertSee('Published')->assertSee(route('admin.announcements.unpublish', $announcement));
        $this->actingAs($resident)->get(route('resident.announcements.index'))
            ->assertSee($announcement->title);

        $this->actingAs($admin);
        $this->patch(route('admin.announcements.unpublish', $announcement))->assertRedirect();
        $this->assertFalse($announcement->fresh()->is_published);
        $this->get(route('admin.announcements.index'))
            ->assertSee('Draft')->assertSee(route('admin.announcements.publish', $announcement));
        $this->actingAs($resident)->get(route('resident.announcements.index'))
            ->assertDontSee($announcement->title);
    }

    public function test_non_admin_cannot_modify_an_announcement(): void
    {
        $announcement = $this->announcement($this->account('admin'));

        $this->actingAs($this->account('resident'))
            ->put(route('admin.announcements.update', $announcement), [
                'title' => 'Unauthorized change',
                'body' => 'Not permitted.',
            ])->assertForbidden();

        $this->assertSame('Test service notice', $announcement->fresh()->title);
    }

    public function test_admin_can_edit_an_expired_announcement_without_changing_its_dates(): void
    {
        $admin = $this->account('admin');
        $announcement = $this->announcement($admin, [
            'title' => 'Expired notice',
            'published_at' => now()->subDays(3),
            'expires_at' => now()->subDay(),
        ]);

        $this->actingAs($admin)->put(route('admin.announcements.update', $announcement), [
            'title' => 'Updated expired notice',
            'body' => $announcement->body,
            'published_at' => $announcement->published_at->format('Y-m-d'),
            'expires_at' => $announcement->expires_at->format('Y-m-d'),
            'submission_action' => 'draft',
        ])->assertRedirect();

        $this->assertSame('Updated expired notice', $announcement->fresh()->title);
        $this->assertSame($announcement->published_at->format('Y-m-d'), $announcement->fresh()->published_at->format('Y-m-d'));
        $this->assertSame($announcement->expires_at->format('Y-m-d'), $announcement->fresh()->expires_at->format('Y-m-d'));
    }

    public function test_admin_can_delete_an_announcement_and_it_disappears_for_residents(): void
    {
        $admin = $this->account('admin');
        $resident = $this->account('resident');
        $announcement = $this->announcement($admin, ['title' => 'Notice to remove']);

        $this->actingAs($admin)->get(route('admin.announcements.index'))
            ->assertSee('Delete')->assertSee('Delete this announcement permanently?', false);
        $this->actingAs($resident)->get(route('resident.announcements.index'))->assertSee($announcement->title);

        $this->actingAs($admin)->delete(route('admin.announcements.destroy', $announcement))
            ->assertRedirect(route('admin.announcements.index'))
            ->assertSessionHas('success', 'Announcement deleted.');

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
        $this->actingAs($resident)->get(route('resident.announcements.index'))
            ->assertDontSee($announcement->title);
        $this->get(route('resident.announcements.show', $announcement))->assertNotFound();
    }

    public function test_non_admin_cannot_delete_an_announcement(): void
    {
        $announcement = $this->announcement($this->account('admin'));

        $this->actingAs($this->account('resident'))
            ->delete(route('admin.announcements.destroy', $announcement))
            ->assertForbidden();

        $this->assertDatabaseHas('announcements', ['id' => $announcement->id]);
    }
}
