<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Statuses a report can have, before and after "postponed" was added.
     */
    private const STATUSES = ['pending', 'accepted', 'rejected', 'assigned', 'in_progress', 'completed', 'closed', 'cancelled'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->foreignId('technician_id')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            $table->text('repair_notes')->nullable()->after('technician_id');
            $table->string('repair_photo_path')->nullable()->after('repair_notes');
            $table->string('repair_photo_name')->nullable()->after('repair_photo_path');
            $table->timestamp('completed_at')->nullable()->after('repair_photo_name');
            $table->text('postpone_reason')->nullable()->after('completed_at');
            $table->timestamp('postponed_at')->nullable()->after('postpone_reason');
        });

        $statuses = [...self::STATUSES, 'postponed'];

        Schema::table('report_status_histories', function (Blueprint $table) use ($statuses) {
            $table->enum('from_status', $statuses)->nullable()->change();
            $table->enum('to_status', $statuses)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rows using "postponed" cannot exist once the enum is narrowed again.
        DB::table('report_status_histories')
            ->where('from_status', 'postponed')
            ->update(['from_status' => 'in_progress']);

        DB::table('report_status_histories')
            ->where('to_status', 'postponed')
            ->update(['to_status' => 'in_progress']);

        Schema::table('report_status_histories', function (Blueprint $table) {
            $table->enum('from_status', self::STATUSES)->nullable()->change();
            $table->enum('to_status', self::STATUSES)->change();
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->dropForeign(['technician_id']);
            $table->dropColumn([
                'technician_id', 'repair_notes', 'repair_photo_path', 'repair_photo_name',
                'completed_at', 'postpone_reason', 'postponed_at',
            ]);
        });
    }
};
