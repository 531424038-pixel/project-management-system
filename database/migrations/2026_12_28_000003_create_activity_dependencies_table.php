<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_dependencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('predecessor_id')->constrained('activities')->cascadeOnDelete();
            $table->foreignId('successor_id')->constrained('activities')->cascadeOnDelete();
            $table->enum('type', ['FS'])->default('FS');
            $table->timestamps();

            $table->unique(['predecessor_id', 'successor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_dependencies');
    }
};
