<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('regions')
                ->restrictOnDelete();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->enum('level', ['district', 'sub_district', 'neighborhood_unit']);
            $table->timestamps();

            // Prevent duplicate region names under the same parent (UC-02 Exception 6a)
            $table->unique(['parent_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regions');
    }
};
