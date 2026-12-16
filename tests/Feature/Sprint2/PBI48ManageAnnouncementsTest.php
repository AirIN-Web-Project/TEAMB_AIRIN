<?php

namespace Tests\Feature\Sprint2;

use App\Models\Announcement;

class PBI48ManageAnnouncementsTest extends SprintTwoFeatureTestCase
{
    public function test_admin_can_list_and_edit_announcement_details(): void
    {
        $admin = $this->account('admin');
        $announcement = $this->announcement($admin, ['title' => 'Original announcement']);

        $this->actingAs($admin)->get(route('admin.announcements.index'))
            ->assertOk()->assertSee('Original announcement');
        $this->get(route('admin.announcements.edit', $announcement))
            ->assertOk()->assertSee('Original announcement');
        $this->put(route('admin.announcements.update', $announcement), [
            'title' => 'Updated announcement',
            'body' => 'Updated resident information.',
            'published_at' => $announcement->published_at->format('Y-m-d'),
            'expires_at' => '',
        ])->assertRedirect();

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'title' => 'Updated announcement',
            'body' => 'Updated resident information.',
        ]);
    }

    public function test_admin_can_publish_and_unpublish_an_announcement(): void
    {
        $admin = $this->account('admin');
        $announcement = $this->announcement($admin, ['is_published' => false, 'published_at' => null]);

        $this->actingAs($admin)->patch(route('admin.announcements.publish', $announcement))->assertRedirect();
        $this->assertTrue($announcement->fresh()->is_published);
        $this->assertNotNull($announcement->fresh()->published_at);

        $this->patch(route('admin.announcements.unpublish', $announcement))->assertRedirect();
        $this->assertFalse($announcement->fresh()->is_published);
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
        ])->assertRedirect();

        $this->assertSame('Updated expired notice', $announcement->fresh()->title);
        $this->assertSame($announcement->published_at->format('Y-m-d'), $announcement->fresh()->published_at->format('Y-m-d'));
        $this->assertSame($announcement->expires_at->format('Y-m-d'), $announcement->fresh()->expires_at->format('Y-m-d'));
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
}
