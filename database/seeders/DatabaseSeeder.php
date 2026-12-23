<?php

namespace Database\Seeders;

use App\Enums\ReportStatus;
use App\Models\Feedback;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = env('AIRIN_ADMIN_PASSWORD', 'Admin123!');

        $cilodong = Region::firstOrCreate(
            ['code' => 'CLD'],
            [
                'parent_id' => null,
                'name' => 'Cilodong',
                'level' => 'district',
            ]
        );

        $sukamaju = Region::firstOrCreate(
            ['code' => 'CLD-01'],
            [
                'parent_id' => $cilodong->id,
                'name' => 'Sukamaju',
                'level' => 'sub_district',
            ]
        );

        Region::firstOrCreate(
            ['code' => 'CLD-01-0302'],
            [
                'parent_id' => $sukamaju->id,
                'name' => 'RT 03/RW 02',
                'level' => 'neighborhood_unit',
            ]
        );

        Region::firstOrCreate(
            ['code' => 'CLD-01-0504'],
            [
                'parent_id' => $sukamaju->id,
                'name' => 'RT 05/RW 04',
                'level' => 'neighborhood_unit',
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin@airin.id'],
            [
                'region_id' => null,
                'name' => 'Siti Nabila',
                'phone' => '081234567890',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin@airin.test'],
            [
                'name' => 'Siti Nabila',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin@airin.local'],
            [
                'name' => 'AirIN Admin',
                'password' => Hash::make($adminPassword),
                'role' => 'admin',
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );

        foreach ([
            'Jawa Tengah' => ['Semarang', 'Surakarta', 'Magelang', 'Pekalongan', 'Tegal', 'Salatiga'],
            'Jawa Barat' => ['Bandung', 'Bekasi', 'Depok', 'Cirebon', 'Bogor', 'Sukabumi', 'Tasikmalaya'],
            'Jawa Timur' => ['Surabaya', 'Malang', 'Kediri', 'Madiun', 'Batu'],
            'Daerah Istimewa Yogyakarta' => ['Yogyakarta', 'Bantul', 'Sleman', 'Kulon Progo'],
            'DKI Jakarta' => ['Jakarta Pusat', 'Jakarta Utara', 'Jakarta Barat', 'Jakarta Selatan', 'Jakarta Timur'],
        ] as $province => $cities) {
            foreach ($cities as $city) {
                Region::firstOrCreate(
                    ['name' => $city],
                    ['province' => $province],
                );
            }
        }

        // Seed initial issue categories for demo/testing (PBI-06)
        if (class_exists(IssueCategory::class)) {
            $categories = [
                [
                    'name' => 'No water',
                    'description' => 'Water supply stopped in service area',
                    'default_priority' => 'high',
                    'target_hours' => 12,
                    'is_active' => true,
                ],
                [
                    'name' => 'Turbid water',
                    'description' => 'Water is discolored or contains sediment',
                    'default_priority' => 'medium',
                    'target_hours' => 24,
                    'is_active' => true,
                ],
                [
                    'name' => 'Smelly water',
                    'description' => 'Unusual odor in received water',
                    'default_priority' => 'low',
                    'target_hours' => 48,
                    'is_active' => false,
                ],
                [
                    'name' => 'Pipe leak',
                    'description' => 'Leakage on joint or distribution pipe',
                    'default_priority' => 'urgent',
                    'target_hours' => 6,
                    'is_active' => true,
                ],
            ];

            foreach ($categories as $cat) {
                IssueCategory::firstOrCreate(
                    ['name' => $cat['name']],
                    $cat
                );
            }
        }

        // Resident with sample reports if Report model exists
        if (class_exists(Report::class) && class_exists(ReportStatus::class)) {
            $resident = User::firstOrCreate(
                ['email' => 'test@example.com'],
                [
                    'name' => 'Test User',
                    'password' => Hash::make('password'),
                    'region_id' => $sukamaju->id,
                    'role' => 'resident',
                    'is_active' => true,
                ]
            );

            $officer = User::firstOrCreate(
                ['email' => 'officer@example.com'],
                [
                    'name' => 'Sample Officer',
                    'password' => Hash::make('password'),
                    'role' => 'officer',
                    'is_active' => true,
                ]
            );

            $activeCategories = IssueCategory::where('is_active', true)->get();

            if ($activeCategories->isNotEmpty()) {
                foreach (ReportStatus::cases() as $daysAgo => $status) {
                    $report = Report::firstOrCreate(
                        [
                            'resident_id' => $resident->id,
                            'status' => $status,
                        ],
                        [
                            'ticket_number' => 'AIR-'.now()->format('ymd').'-'.str_pad((string) ($daysAgo + 1), 3, '0', STR_PAD_LEFT),
                            'region_id' => $sukamaju->id,
                            'category_id' => $activeCategories->random()->id,
                            'address' => 'Jl. Sukamaju No. 12',
                            'description' => "Sample report in status {$status->name}",
                            'created_at' => now()->subDays($daysAgo),
                        ]
                    );

                    $this->seedProgress($report, $resident, $officer);

                    if ($report->status === ReportStatus::Closed) {
                        Feedback::firstOrCreate(
                            ['report_id' => $report->id, 'is_resolved' => true],
                            ['rating' => 4, 'comment' => 'The technician arrived on time and the water flows normally again.']
                        );
                    }

                    if ($report->status === ReportStatus::Reopened) {
                        Feedback::firstOrCreate(
                            ['report_id' => $report->id, 'is_resolved' => false],
                            ['comment' => 'Water is still turbid after the repair.']
                        );
                    }
                }
            }
        }

        $this->call(ReportVerificationSeeder::class);
        $this->call(Pbi35To37DemoSeeder::class);
        $this->call(TechnicianAssignmentSeeder::class);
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
            ReportStatus::Postponed => [ReportStatus::Accepted, ReportStatus::Assigned, ReportStatus::InProgress, ReportStatus::Postponed],
            ReportStatus::Completed => [ReportStatus::Accepted, ReportStatus::Assigned, ReportStatus::InProgress, ReportStatus::Completed],
            ReportStatus::Closed => [ReportStatus::Accepted, ReportStatus::Assigned, ReportStatus::InProgress, ReportStatus::Completed, ReportStatus::Closed],
            ReportStatus::Reopened => [ReportStatus::Accepted, ReportStatus::Assigned, ReportStatus::InProgress, ReportStatus::Completed, ReportStatus::Reopened],
        };

        $report->statusHistories()->firstOrCreate([
            'changed_by' => $resident->id,
            'to_status' => ReportStatus::Pending,
        ], [
            'created_at' => $report->created_at,
        ]);

        $from = ReportStatus::Pending;

        foreach ($steps as $hours => $to) {
            $byResident = in_array($to, [ReportStatus::Closed, ReportStatus::Reopened, ReportStatus::Cancelled], true);

            $report->statusHistories()->firstOrCreate([
                'from_status' => $from,
                'to_status' => $to,
            ], [
                'changed_by' => $byResident ? $resident->id : $officer->id,
                'note' => match ($to) {
                    ReportStatus::Rejected => 'The location is outside the service area.',
                    ReportStatus::Closed => 'Resident confirmed the issue is resolved.',
                    ReportStatus::Reopened => 'Water is still turbid after the repair.',
                    default => null,
                },
                'created_at' => $report->created_at->addHours($hours + 1),
            ]);

            $from = $to;
        }
    }
}
