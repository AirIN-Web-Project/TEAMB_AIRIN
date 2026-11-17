<?php

namespace Database\Seeders;

use App\Models\Region;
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
    }
}
