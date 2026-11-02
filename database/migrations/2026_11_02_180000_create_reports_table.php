<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_code')->unique();
            $table->string('title');
            $table->string('category');
            $table->string('region');
            $table->string('city')->default('South Jakarta');
            $table->string('reporter_name');
            $table->text('description');
            $table->string('address');
            $table->string('photo_url')->nullable();
            $table->timestamp('received_at')->useCurrent();
            $table->string('status')->default('New');
            $table->string('priority')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
