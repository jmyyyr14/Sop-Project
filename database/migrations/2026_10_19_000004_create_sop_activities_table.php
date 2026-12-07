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
        Schema::create('sop_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sop_id')->constrained('sops')->cascadeOnDelete();
            $table->unsignedInteger('urutan');

            // Aktivitas fields
            $table->text('uraian');
            $table->foreignId('executor_id')->nullable()->constrained('sop_executors')->nullOnDelete();
            $table->enum('shape', ['start', 'end', 'process', 'decision'])->default('process');

            // Alur flowchart
            $table->foreignId('next_activity_id')->nullable()->constrained('sop_activities')->nullOnDelete();
            $table->foreignId('yes_activity_id')->nullable()->constrained('sop_activities')->nullOnDelete();
            $table->foreignId('no_activity_id')->nullable()->constrained('sop_activities')->nullOnDelete();

            // Mutu baku
            $table->text('input')->nullable();
            $table->string('waktu')->nullable();
            $table->text('output')->nullable();
            $table->text('keterangan')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sop_activities');
    }
};
