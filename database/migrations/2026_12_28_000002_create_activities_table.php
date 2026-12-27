<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('duration')->default(1);
            $table->enum('status', ['belum_mulai', 'berjalan', 'selesai', 'tertunda'])->default('belum_mulai');
            // Hasil perhitungan CPM (diperbarui otomatis oleh CpmService)
            $table->unsignedInteger('es')->default(0);
            $table->unsignedInteger('ef')->default(0);
            $table->unsignedInteger('ls')->default(0);
            $table->unsignedInteger('lf')->default(0);
            $table->integer('total_float')->default(0);
            $table->boolean('is_critical')->default(false);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
