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
        Schema::table('sops', function (Blueprint $table) {
            $table->string('bagian_tim_kerja')->nullable()->change();
            $table->string('nomor_sop')->nullable()->change();
            $table->string('nama_sop')->nullable()->change();
            $table->string('pengesah_jabatan')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sops', function (Blueprint $table) {
            $table->string('bagian_tim_kerja')->nullable(false)->change();
            $table->string('nomor_sop')->nullable(false)->change();
            $table->string('nama_sop')->nullable(false)->change();
            $table->string('pengesah_jabatan')->nullable(false)->default('Kepala BPS Kabupaten Bangka Barat')->change();
        });
    }
};
