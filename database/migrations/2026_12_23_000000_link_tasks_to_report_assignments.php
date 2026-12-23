<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['assigned_by']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('assigned_by')->nullable()->change();
            $table->foreign('assigned_by')->references('id')->on('users')->nullOnDelete();
            $table->foreignId('report_assignment_id')->nullable()->unique()->constrained()->nullOnDelete();
        });

        DB::table('report_assignments as assignments')
            ->join('reports', 'reports.id', '=', 'assignments.report_id')
            ->join('technicians', 'technicians.id', '=', 'assignments.technician_id')
            ->select('assignments.*', 'reports.status as report_status', 'reports.completed_at as report_completed_at',
                'reports.technician_id as technician_user_id', 'technicians.user_id as profile_user_id')
            ->where('assignments.status', 'active')
            ->chunkById(200, function ($assignments) {
                foreach ($assignments as $assignment) {
                    $taskStatus = match ($assignment->report_status) {
                        'assigned', 'in_progress', 'postponed' => $assignment->report_status,
                        'completed', 'closed' => 'completed',
                        'reopened' => 'completed',
                        default => 'cancelled',
                    };

                    if ($assignment->technician_user_id !== null && $assignment->technician_user_id !== $assignment->profile_user_id) {
                        $taskStatus = 'cancelled';
                    }

                    $taskData = [
                        'report_assignment_id' => $assignment->id,
                        'report_id' => $assignment->report_id,
                        'technician_id' => $assignment->technician_id,
                        'assigned_by' => $assignment->assigned_by,
                        'deadline' => $assignment->deadline,
                        'status' => $taskStatus,
                        'finished_at' => $taskStatus === 'completed' ? $assignment->report_completed_at : null,
                        'updated_at' => now(),
                    ];

                    $existingTask = DB::table('tasks')
                        ->where('report_id', $assignment->report_id)
                        ->where('technician_id', $assignment->technician_id)
                        ->whereNull('report_assignment_id')
                        ->where('status', '!=', 'cancelled')
                        ->latest('id')
                        ->first();

                    if ($existingTask) {
                        DB::table('tasks')->where('id', $existingTask->id)->update($taskData);
                    } elseif ($taskStatus !== 'cancelled') {
                        DB::table('tasks')->insert($taskData + ['created_at' => $assignment->assigned_at]);
                    }

                    if (in_array($taskStatus, ['assigned', 'in_progress'], true)) {
                        DB::table('reports')->where('id', $assignment->report_id)
                            ->whereNull('technician_id')->update(['technician_id' => $assignment->profile_user_id]);
                    } else {
                        DB::table('report_assignments')->where('id', $assignment->id)->update([
                            'status' => $taskStatus,
                            'completed_at' => $taskData['finished_at'],
                        ]);
                    }
                }
            }, 'assignments.id', 'id');
    }

    public function down(): void
    {
        // Task and assignment data created by the backfill remains usable after rollback.
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['report_assignment_id']);
            $table->dropUnique(['report_assignment_id']);
            $table->dropColumn('report_assignment_id');
        });
    }
};
