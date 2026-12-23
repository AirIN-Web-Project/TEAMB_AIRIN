<?php

namespace Database\Seeders;

use App\Enums\ReportStatus;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\ReportNotification;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class Pbi35To37DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            Pbi35StatusTimelineSeeder::class,
            Pbi36NotificationSeeder::class,
        ]);

        $region = Region::where('name', 'Cilodong')->firstOrFail();
        $category = IssueCategory::where('name', 'Pipe Leak')->firstOrFail();
        $resident = User::where('email', 'dina.pratiwi@airin.demo')->firstOrFail();
        $officer = User::where('email', 'ari.hidayat@airin.demo')->firstOrFail();
        $timelineReport = Report::where('ticket_number', 'AIR-261008-012')->firstOrFail();

        ReportNotification::query()
            ->where('user_id', $resident->getKey())
            ->where('report_id', $timelineReport->getKey())
            ->where('title', 'Pending Verification')
            ->update(['read_at' => now()->subMinutes(10)]);

        $otherResident = User::firstOrCreate(
            ['email' => 'maya.putri@airin.demo'],
            [
                'name' => 'Maya Putri',
                'password' => Hash::make('password'),
                'role' => 'resident',
                'region_id' => $region->getKey(),
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'nisa.empty@airin.demo'],
            [
                'name' => 'Nisa Rahma',
                'password' => Hash::make('password'),
                'role' => 'resident',
                'region_id' => $region->getKey(),
                'is_active' => true,
            ]
        );

        $otherReport = Report::updateOrCreate(
            ['ticket_number' => 'AIR-261223-099'],
            [
                'resident_id' => $otherResident->getKey(),
                'region_id' => $region->getKey(),
                'category_id' => $category->getKey(),
                'description' => 'A leaking pipe near the community water connection.',
                'address' => 'Jl. Kenanga No. 7, Cilodong',
                'detailed_address' => 'Jl. Kenanga No. 7, RT 02/RW 01',
                'reporter_name' => $otherResident->name,
                'status' => ReportStatus::Accepted,
                'priority' => 'high',
                'created_at' => now()->subDays(2),
            ]
        );

        $history = [
            [
                null,
                ReportStatus::Pending,
                $otherResident->getKey(),
                'Report submitted.',
                now()->subDays(2),
            ],
            [
                ReportStatus::Pending,
                ReportStatus::Accepted,
                $officer->getKey(),
                'Report verified and accepted.',
                now()->subDay(),
            ],
        ];

        foreach ($history as [$from, $to, $actorId, $note, $createdAt]) {
            ReportStatusHistory::updateOrCreate(
                [
                    'report_id' => $otherReport->getKey(),
                    'from_status' => $from,
                    'to_status' => $to,
                ],
                [
                    'changed_by' => $actorId,
                    'note' => $note,
                    'created_at' => $createdAt,
                ]
            );
        }

        ReportNotification::updateOrCreate(
            [
                'user_id' => $otherResident->getKey(),
                'report_id' => $otherReport->getKey(),
                'title' => 'Accepted',
            ],
            [
                'message' => 'Accepted: The officer verified and accepted your report.',
                'read_at' => null,
                'created_at' => now()->subDay(),
            ]
        );
    }
}
