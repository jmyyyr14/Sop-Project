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
        Schema::create('sops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['draft', 'final'])->default('draft');
            $table->unsignedInteger('current_version')->default(0);

            // Cover fields
            $table->string('bagian_tim_kerja');
            $table->string('nomor_sop');
            $table->string('nama_sop');
            $table->date('tgl_pembuatan')->nullable();
            $table->date('tgl_revisi')->nullable();
            $table->date('tgl_efektif')->nullable();

            // Pengesah
            $table->string('pengesah_jabatan')->default('Kepala BPS Kabupaten Bangka Barat');
            $table->string('pengesah_nama')->nullable();
            $table->string('pengesah_nip')->nullable();

            // JSON fields
            $table->json('dasar_hukum')->nullable();
            $table->json('kualifikasi_pelaksana')->nullable();
            $table->json('keterkaitan')->nullable();
            $table->json('peralatan')->nullable();
            $table->json('peringatan')->nullable();
            $table->json('pencatatan_pendataan')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sops');
    }
};
