<?php

namespace Database\Seeders;

use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminPassword = env('AIRIN_ADMIN_PASSWORD');

        if (! is_string($adminPassword) || $adminPassword === '') {
            throw new RuntimeException('Set AIRIN_ADMIN_PASSWORD before seeding the admin account.');
        }

        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        User::firstOrCreate(
            ['email' => 'admin@airin.local'],
            [
                'name' => 'AirIN Admin',
                'password' => $adminPassword,
                'role' => 'admin',
                'email_verified_at' => now(),
            ],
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
    }
}
