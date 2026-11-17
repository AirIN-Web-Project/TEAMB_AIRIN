<?php

namespace Database\Seeders;

use App\Models\IssueCategory;
use App\Models\Region;
use App\Models\Report;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ReportVerificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Regions (matching main schema: code, name, level)
        $kebayoranBaru = Region::firstOrCreate(
            ['name' => 'Kebayoran Baru'],
            [
                'code' => 'KBY',
                'level' => 'district',
            ]
        );

        $cilandak = Region::firstOrCreate(
            ['name' => 'Cilandak'],
            [
                'code' => 'CLD-02',
                'level' => 'district',
            ]
        );

        $pancoran = Region::firstOrCreate(
            ['name' => 'Pancoran'],
            [
                'code' => 'PCR',
                'level' => 'district',
            ]
        );

        $tebet = Region::firstOrCreate(
            ['name' => 'Tebet'],
            [
                'code' => 'TBT',
                'level' => 'district',
            ]
        );

        // 2. Issue Categories (matching main schema: name, description, default_priority, target_hours, is_active)
        $pipeLeak = IssueCategory::firstOrCreate(
            ['name' => 'Pipe leak'],
            [
                'description' => 'Leakage on joint or distribution pipe',
                'default_priority' => 'urgent',
                'target_hours' => 6,
                'is_active' => true,
            ]
        );

        $waterQuality = IssueCategory::firstOrCreate(
            ['name' => 'Water quality'],
            [
                'description' => 'Water is discolored or contaminated',
                'default_priority' => 'medium',
                'target_hours' => 24,
                'is_active' => true,
            ]
        );

        $flowDisruption = IssueCategory::firstOrCreate(
            ['name' => 'Flow disruption'],
            [
                'description' => 'Low water pressure or intermittent flow',
                'default_priority' => 'high',
                'target_hours' => 12,
                'is_active' => true,
            ]
        );

        $noWater = IssueCategory::firstOrCreate(
            ['name' => 'No water'],
            [
                'description' => 'Water supply stopped in service area',
                'default_priority' => 'urgent',
                'target_hours' => 6,
                'is_active' => true,
            ]
        );

        // 3. Officer User
        $officer = User::firstOrCreate(
            ['email' => 'budi@airin.id'],
            [
                'name' => 'Budi',
                'password' => Hash::make('password'),
                'role' => 'officer',
                'region_id' => $kebayoranBaru->id,
            ]
        );

        // Also ensure default test user has officer role for convenience
        User::where('email', 'test@example.com')->update([
            'role' => 'officer',
            'region_id' => $kebayoranBaru->id,
        ]);

        // 4. Reports (Exact matching sample from screenshot)
        $sampleReports = [
            [
                'ticket_number' => 'AIR-261011-001',
                'title' => 'Leaking pipe on Wijaya II Street',
                'description' => 'Clean water pipe leaking in front of house number 12, water flooding the road and low pressure in neighborhood.',
                'detailed_address' => 'Jl. Wijaya II No. 12, RT 02/RW 04, Kebayoran Baru',
                'reporter_name' => 'Rina Sari',
                'reporter_phone' => '081234567801',
                'region_id' => $kebayoranBaru->id,
                'category_id' => $pipeLeak->id,
                'status' => 'New',
                'photo_path' => 'evidence/pipe-leak-photo.jpg',
                'video_path' => 'evidence/pipe-inspection.mp4',
                'created_at' => Carbon::parse('2026-10-11 08:42:00'),
            ],
            [
                'ticket_number' => 'AIR-261011-002',
                'title' => 'Cloudy water at a residence',
                'description' => 'Water coming from the tap is brownish and yellowish since this morning.',
                'detailed_address' => 'Jl. Senopati No. 45, Kebayoran Baru',
                'reporter_name' => 'Budi Santoso',
                'reporter_phone' => '081234567802',
                'region_id' => $kebayoranBaru->id,
                'category_id' => $waterQuality->id,
                'status' => 'New',
                'photo_path' => 'evidence/cloudy-water-photo.jpg',
                'video_path' => null,
                'created_at' => Carbon::parse('2026-10-11 08:25:00'),
            ],
            [
                'ticket_number' => 'AIR-261011-003',
                'title' => 'No water flow since morning',
                'description' => 'Completely dead water flow since 05:00 AM, affecting whole block.',
                'detailed_address' => 'Jl. Gunawarman No. 18, Kebayoran Baru',
                'reporter_name' => 'Siti Rahma',
                'reporter_phone' => '081234567803',
                'region_id' => $kebayoranBaru->id,
                'category_id' => $flowDisruption->id,
                'status' => 'New',
                'photo_path' => null,
                'video_path' => 'evidence/pipe-inspection.mp4',
                'created_at' => Carbon::parse('2026-10-11 07:50:00'),
            ],
            [
                'ticket_number' => 'AIR-261010-004',
                'title' => 'Leaking meter connection',
                'description' => 'Water spraying out of pipe joint before water meter.',
                'detailed_address' => 'Jl. Wolter Monginsidi No. 7, Kebayoran Baru',
                'reporter_name' => 'Andi Saputra',
                'reporter_phone' => '081234567804',
                'region_id' => $kebayoranBaru->id,
                'category_id' => $pipeLeak->id,
                'status' => 'New',
                'created_at' => Carbon::parse('2026-10-10 17:10:00'),
            ],
            [
                'ticket_number' => 'AIR-261010-005',
                'title' => 'Very low water pressure',
                'description' => 'Water pressure is barely a trickle on second floor.',
                'detailed_address' => 'Jl. Suryo No. 22, Kebayoran Baru',
                'reporter_name' => 'Dewi Lestari',
                'reporter_phone' => '081234567805',
                'region_id' => $kebayoranBaru->id,
                'category_id' => $flowDisruption->id,
                'status' => 'New',
                'created_at' => Carbon::parse('2026-10-10 15:30:00'),
            ],
            [
                'ticket_number' => 'AIR-261010-006',
                'title' => 'Unpleasant water odor in the morning',
                'description' => 'Strong chlorine and sulfur smell in water supply.',
                'detailed_address' => 'Jl. Panglima Polim No. 89, Kebayoran Baru',
                'reporter_name' => 'Agus Pratama',
                'reporter_phone' => '081234567806',
                'region_id' => $kebayoranBaru->id,
                'category_id' => $waterQuality->id,
                'status' => 'New',
                'created_at' => Carbon::parse('2026-10-10 09:15:00'),
            ],
            // Additional data for Cilandak region to test filtering
            [
                'ticket_number' => 'AIR-261011-007',
                'title' => 'Burst main pipe near junction',
                'description' => 'Large pipe burst near Fatmawati intersection.',
                'detailed_address' => 'Jl. RS Fatmawati No. 100, Cilandak',
                'reporter_name' => 'Eko Prasetyo',
                'reporter_phone' => '081234567807',
                'region_id' => $cilandak->id,
                'category_id' => $pipeLeak->id,
                'status' => 'New',
                'created_at' => Carbon::parse('2026-10-11 09:00:00'),
            ],
            [
                'ticket_number' => 'AIR-261011-008',
                'title' => 'No water in cluster melati',
                'description' => 'Sudden water cutoff without prior notice.',
                'detailed_address' => 'Komplek Melati No. 5, Pancoran',
                'reporter_name' => 'Indah Permata',
                'reporter_phone' => '081234567808',
                'region_id' => $pancoran->id,
                'category_id' => $noWater->id,
                'status' => 'New',
                'created_at' => Carbon::parse('2026-10-11 08:00:00'),
            ],
        ];

        foreach ($sampleReports as $rep) {
            Report::updateOrCreate(
                ['ticket_number' => $rep['ticket_number']],
                $rep
            );
        }
    }
}
