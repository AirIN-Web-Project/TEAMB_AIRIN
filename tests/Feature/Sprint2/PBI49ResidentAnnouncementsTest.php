<?php

namespace Tests\Feature\Sprint2;

class PBI49ResidentAnnouncementsTest extends SprintTwoFeatureTestCase
{
    public function test_resident_sees_published_announcements_but_not_drafts(): void
    {
        $admin = $this->account('admin');
        $resident = $this->account('resident');
        $this->announcement($admin, ['title' => 'Published resident notice']);
        $this->announcement($admin, ['title' => 'Published today notice', 'published_at' => now()->startOfDay()]);
        $this->announcement($admin, ['title' => 'Draft resident notice', 'is_published' => false]);

        $this->actingAs($resident)->get(route('resident.announcements.index'))
            ->assertOk()->assertSee('Published resident notice')->assertSee('Published today notice')
            ->assertDontSee('Draft resident notice');
    }

    public function test_resident_list_hides_future_and_expired_announcements(): void
    {
        $admin = $this->account('admin');
        $resident = $this->account('resident');
        $this->announcement($admin, ['title' => 'Future notice', 'published_at' => now()->addDay()]);
        $this->announcement($admin, ['title' => 'Expired notice', 'expires_at' => now()->subDay()->startOfDay()]);

        $this->actingAs($resident)->get(route('resident.announcements.index'))
            ->assertOk()->assertDontSee('Future notice')->assertDontSee('Expired notice');
    }

    public function test_announcement_remains_visible_through_its_expiry_date(): void
    {
        $announcement = $this->announcement($this->account('admin'), [
            'title' => 'Expires today notice',
            'expires_at' => now()->startOfDay(),
        ]);

        $this->actingAs($this->account('resident'))->get(route('resident.announcements.index'))
            ->assertOk()->assertSee($announcement->title);
    }

    public function test_region_targeting_limits_notices_and_details_to_eligible_residents(): void
    {
        $admin = $this->account('admin');
        $targetRegion = $this->recapRegion();
        $otherRegion = $this->recapRegion();
        $targetResident = $this->account('resident', ['region_id' => $targetRegion->id]);
        $otherResident = $this->account('resident', ['region_id' => $otherRegion->id]);
        $targeted = $this->announcement($admin, [
            'title' => 'Target region notice',
            'region_id' => $targetRegion->id,
        ]);

        $this->actingAs($targetResident)->get(route('resident.announcements.index'))
            ->assertSee('Target region notice');
        $this->get(route('resident.announcements.show', $targeted))->assertOk();

        $this->actingAs($otherResident)->get(route('resident.announcements.index'))
            ->assertDontSee('Target region notice');
        $this->get(route('resident.announcements.show', $targeted))->assertNotFound();
    }

    public function test_all_resident_announcement_can_be_opened_by_a_resident(): void
    {
        $firstResident = $this->account('resident', ['region_id' => $this->recapRegion()->id]);
        $secondResident = $this->account('resident', ['region_id' => $this->recapRegion()->id]);
        $announcement = $this->announcement($this->account('admin'), ['region_id' => null]);

        $this->actingAs($firstResident)->get(route('resident.announcements.index'))->assertSee($announcement->title);
        $this->get(route('resident.announcements.show', $announcement))
            ->assertOk()->assertSee($announcement->title)->assertSee($announcement->body);
        $this->actingAs($secondResident)->get(route('resident.announcements.index'))->assertSee($announcement->title);
    }
}
