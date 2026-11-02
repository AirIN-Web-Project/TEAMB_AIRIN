<?php

namespace Database\Seeders;

use App\Models\Report;
use Illuminate\Database\Seeder;

class ReportSeeder extends Seeder
{
    public function run(): void
    {
        $reports = [
            ['AIR-261011-001', 'Leaking pipe on Wijaya II Street', 'Pipe leak', 'Kebayoran Baru', 'Rina Sari', 'Water has been leaking continuously from a roadside pipe joint since 07:00. Water is spreading onto the sidewalk, and nearby homes have lower water pressure. Please inspect the pipe before the leak gets worse.', 'Jl. Wijaya II No. 18, Kebayoran Baru', 'New'],
            ['AIR-261011-002', 'Cloudy water at a residence', 'Water quality', 'Kebayoran Baru', 'Budi Santoso', 'Residents noticed cloudy water coming from the kitchen tap this morning.', 'Jl. Senopati No. 12, Kebayoran Baru', 'New'],
            ['AIR-261011-003', 'No water flow since morning', 'Flow disruption', 'Kebayoran Baru', 'Siti Rahma', 'There has been no running water at the property since early morning.', 'Jl. Melawai Raya No. 7, Kebayoran Baru', 'New'],
            ['AIR-261010-004', 'Leaking meter connection', 'Pipe leak', 'Kebayoran Baru', 'Adi Saputra', 'Water is leaking around the meter connection and pooling near the entrance.', 'Jl. Panglima Polim No. 24, Kebayoran Baru', 'New'],
            ['AIR-261010-005', 'Very low water pressure', 'Flow disruption', 'Kebayoran Baru', 'Dewi Lestari', 'Water pressure has been unusually low throughout the day.', 'Jl. Gandaria Tengah No. 6, Kebayoran Baru', 'New'],
            ['AIR-261010-006', 'Unpleasant water odor in the morning', 'Water quality', 'Kebayoran Baru', 'Agus Pratama', 'Water has an unusual smell and residents are asking for a quality inspection.', 'Jl. Barito No. 10, Kebayoran Baru', 'New'],
        ];
        foreach ($reports as [$code, $title, $category, $region, $reporter, $description, $address, $status]) {
            Report::firstOrCreate(['report_code' => $code], [
                'title' => $title,
                'category' => $category,
                'region' => $region,
                'city' => 'South Jakarta',
                'reporter_name' => $reporter,
                'description' => $description,
                'address' => $address,
                'photo_url' => 'https://images.unsplash.com/photo-1541919329513-35f7af297129?auto=format&fit=crop&w=1200&q=85',
                'received_at' => now()->subDays(str_contains($code, '261010') ? 1 : 0)->setTime(8, 42),
                'status' => $status,
            ]);
        }
    }
}
