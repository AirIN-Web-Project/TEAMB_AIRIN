<?php

namespace Tests\Feature\Sprint1;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class PbiReportVerificationTestCase extends TestCase
{
    use RefreshDatabase;

    protected Region $region;

    protected IssueCategory $category;

    protected User $officer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->region = Region::factory()->create();
        $this->category = IssueCategory::factory()->create();
        $this->officer = User::factory()->create([
            'name' => 'Budi',
            'email' => 'budi@airin.id',
            'role' => 'officer',
            'region_id' => $this->region->id,
            'is_active' => true,
        ]);
    }

    protected function pendingReport(array $attributes = []): Report
    {
        return Report::factory()->create($attributes + [
            'region_id' => $this->region->id,
            'category_id' => $this->category->id,
            'status' => ReportStatus::Pending,
        ]);
    }
}
