<?php

namespace Tests\Feature\Sprint2;

use App\Models\Announcement;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class SprintTwoFeatureTestCase extends TestCase
{
    use RefreshDatabase;

    protected function account(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes + ['role' => $role, 'is_active' => true]);
    }

    protected function announcement(User $creator, array $attributes = []): Announcement
    {
        return Announcement::create($attributes + [
            'title' => 'Test service notice',
            'body' => 'Service information for residents.',
            'created_by' => $creator->id,
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);
    }

    protected function recapReport(array $attributes = []): Report
    {
        return Report::factory()->create($attributes);
    }

    protected function recapRegion(): Region
    {
        return Region::factory()->create();
    }

    protected function recapCategory(): IssueCategory
    {
        return IssueCategory::factory()->create();
    }
}
