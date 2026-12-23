<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // fixing
        if (Schema::hasColumn('users', 'role') && Schema::hasColumn('regions', 'code')) {
            return;
        }

        if (! Schema::hasTable('regions')) {
            Schema::create('regions', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->timestamps();
            });
        }

        $now = now();
        if (! Schema::hasColumn('regions', 'code')) {
            DB::table('regions')->insert([
                ['name' => 'North Region', 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Central Region', 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'South Region', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }
        // DB::table('regions')->insert([
        //     ['name' => 'North Region', 'created_at' => $now, 'updated_at' => $now],
        //     ['name' => 'Central Region', 'created_at' => $now, 'updated_at' => $now],
        //     ['name' => 'South Region', 'created_at' => $now, 'updated_at' => $now],
        // ]);

        foreach (DB::table('technicians')->distinct()->pluck('region_id') as $regionId) {
            if (! DB::table('regions')->where('id', $regionId)->exists()) {
                DB::table('regions')->insert([
                    'id' => $regionId,
                    'name' => "Region {$regionId}",
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->after('password');
        });

        DB::table('users')
            ->where('role', 'user')
            ->whereIn('id', DB::table('technicians')->select('user_id'))
            ->update(['role' => 'technician']);

        Schema::table('technicians', function (Blueprint $table) {
            $table->string('name', 100)->nullable()->after('user_id');
            $table->string('email')->nullable()->unique()->after('name');
            $table->boolean('is_active')->default(true)->after('region_id');
            $table->boolean('is_available')->default(true)->after('is_active');
        });

        $existingTechnicians = DB::table('technicians')
            ->join('users', 'users.id', '=', 'technicians.user_id')
            ->select('technicians.id', 'users.name', 'users.email')
            ->get();

        foreach ($existingTechnicians as $technician) {
            DB::table('technicians')
                ->where('id', $technician->id)
                ->update([
                    'name' => $technician->name,
                    'email' => $technician->email,
                ]);
        }

        Schema::table('technicians', function (Blueprint $table) {
            $table->foreign('region_id')->references('id')->on('regions')->cascadeOnDelete();
        });

        Schema::table('technicians', function (Blueprint $table) {
            $table->string('name', 100)->nullable(false)->change();
            $table->string('email')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('technicians', function (Blueprint $table) {
            $table->dropForeign(['region_id']);
            $table->dropUnique(['email']);
            $table->dropColumn(['name', 'email', 'is_active', 'is_available']);
        });

        if (Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }

        Schema::dropIfExists('regions');
    }
};
