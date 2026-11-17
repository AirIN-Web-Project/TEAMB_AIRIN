<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('regions')) {
            Schema::create('regions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('parent_id')
                    ->nullable()
                    ->constrained('regions')
                    ->restrictOnDelete();
                $table->string('code', 20)->nullable()->unique();
                $table->string('name', 100);
                $table->string('level', 50)->nullable();
                $table->timestamps();

                $table->unique(['parent_id', 'name']);
            });
        } else {
            Schema::table('regions', function (Blueprint $table) {
                if (! Schema::hasColumn('regions', 'parent_id')) {
                    $table->foreignId('parent_id')
                        ->nullable()
                        ->after('id')
                        ->constrained('regions')
                        ->restrictOnDelete();
                }
                if (! Schema::hasColumn('regions', 'code')) {
                    $table->string('code', 20)->nullable()->after('parent_id');
                }
                if (! Schema::hasColumn('regions', 'level')) {
                    $table->string('level', 50)->nullable()->after('name');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('regions');
        Schema::enableForeignKeyConstraints();
    }
};
