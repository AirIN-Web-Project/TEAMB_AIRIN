<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Includes postponed so the repair-field migration keeps working.
    private const STATUSES = [
        'pending',
        'accepted',
        'rejected',
        'assigned',
        'in_progress',
        'postponed',
        'completed',
        'closed',
        'reopened',
        'cancelled',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('report_status_histories', function (Blueprint $table) {
            $table->enum('from_status', self::STATUSES)->nullable()->change();
            $table->enum('to_status', self::STATUSES)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('report_status_histories')
            ->where('from_status', 'reopened')
            ->update(['from_status' => 'completed']);

        DB::table('report_status_histories')
            ->where('to_status', 'reopened')
            ->update(['to_status' => 'completed']);

        $statuses = array_values(array_diff(self::STATUSES, ['reopened']));

        Schema::table('report_status_histories', function (Blueprint $table) use ($statuses) {
            $table->enum('from_status', $statuses)->nullable()->change();
            $table->enum('to_status', $statuses)->change();
        });
    }
};
