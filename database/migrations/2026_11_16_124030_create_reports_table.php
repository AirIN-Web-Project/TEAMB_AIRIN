<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('detailed_address');
            $table->string('reporter_name');
            $table->string('reporter_phone')->nullable();
            $table->foreignId('region_id')->constrained('regions')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('issue_categories')->cascadeOnDelete();
            $table->string('status')->default('New'); // New, Verified, Rejected, In Progress, Resolved
            $table->string('priority')->nullable(); // Low, Medium, High, Urgent
            $table->string('photo_path')->nullable(); // For PBI #22
            $table->string('video_path')->nullable(); // For PBI #51
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
