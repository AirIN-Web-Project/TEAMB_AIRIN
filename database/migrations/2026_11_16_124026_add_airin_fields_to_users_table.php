<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('region_id')
                ->nullable()
                ->after('id')
                ->constrained('regions')
                ->nullOnDelete();
            $table->string('phone', 20)->nullable()->after('email');
            if (! Schema::hasColumn('users', 'role')) {
                $table->enum('role', ['resident', 'officer', 'technician', 'admin'])
                    ->default('resident')
                    ->after('password');
            }
            $table->boolean('is_active')->default(true)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['region_id']);
            $table->dropColumn(['region_id', 'phone', 'is_active']);
        });
    }
};
