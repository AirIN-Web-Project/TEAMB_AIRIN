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
        $cilodong = Region::create([
            'parent_id' => null,
            'code' => 'CLD',
            'name' => 'Cilodong',
            'level' => 'district',
        ]);

        $sukamaju = Region::create([
            'parent_id' => $cilodong->id,
            'code' => 'CLD-01',
            'name' => 'Sukamaju',
            'level' => 'sub_district',
        ]);

        Region::create([
            'parent_id' => $sukamaju->id,
            'code' => 'CLD-01-0302',
            'name' => 'RT 03/RW 02',
            'level' => 'neighborhood_unit',
        ]);

        Region::create([
            'parent_id' => $sukamaju->id,
            'code' => 'CLD-01-0504',
            'name' => 'RT 05/RW 04',
            'level' => 'neighborhood_unit',
        ]);

        User::create([
            'region_id' => null,
            'name' => 'Siti Nabila',
            'email' => 'admin@airin.id',
            'phone' => '081234567890',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }
}
