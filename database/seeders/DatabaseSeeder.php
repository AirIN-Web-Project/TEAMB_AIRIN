<?php

namespace Database\Seeders;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $region = Region::factory()->create(['code' => 'CLD', 'name' => 'Cilodong']);

        $categories = collect(['No Water Supply', 'Turbid Water', 'Odorous Water', 'Pipe Leak'])
            ->map(fn (string $name) => IssueCategory::factory()->create(['name' => $name]));

        $officer = User::factory()->create([
            'name' => 'Sample Officer',
            'email' => 'officer@example.com',
        ]);

        foreach (ReportStatus::cases() as $daysAgo => $status) {
            $report = Report::factory()
                ->for($user, 'resident')
                ->for($region)
                ->for($categories->random(), 'category')
                ->create(['status' => $status, 'created_at' => now()->subDays($daysAgo)]);

            $this->seedProgress($report, $user, $officer);
        }
    }

    /**
     * Record the status changes that lead to the report's current status.
     */
    protected function seedProgress(Report $report, User $resident, User $officer): void
    {
        $steps = match ($report->status) {
            ReportStatus::Pending => [],
            ReportStatus::Accepted, ReportStatus::Rejected, ReportStatus::Cancelled => [$report->status],
            ReportStatus::Assigned => [ReportStatus::Accepted, ReportStatus::Assigned],
            ReportStatus::InProgress => [ReportStatus::Accepted, ReportStatus::Assigned, ReportStatus::InProgress],
            ReportStatus::Completed => [ReportStatus::Accepted, ReportStatus::Assigned, ReportStatus::InProgress, ReportStatus::Completed],
            ReportStatus::Closed => [ReportStatus::Accepted, ReportStatus::Assigned, ReportStatus::InProgress, ReportStatus::Completed, ReportStatus::Closed],
        };

        $report->statusHistories()->forceCreate([
            'changed_by' => $resident->id,
            'to_status' => ReportStatus::Pending,
            'created_at' => $report->created_at,
        ]);

        $from = ReportStatus::Pending;

        foreach ($steps as $hours => $to) {
            $report->statusHistories()->forceCreate([
                'changed_by' => $to === ReportStatus::Cancelled ? $resident->id : $officer->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $to === ReportStatus::Rejected ? 'The location is outside the service area.' : null,
                'created_at' => $report->created_at->addHours($hours + 1),
            ]);

            $from = $to;
        }
    }
}
