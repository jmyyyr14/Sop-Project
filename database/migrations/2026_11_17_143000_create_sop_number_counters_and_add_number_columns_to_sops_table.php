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
        if (! Schema::hasTable('sop_number_counters')) {
            Schema::create('sop_number_counters', function (Blueprint $table) {
                $table->unsignedSmallInteger('tahun')->primary();
                $table->unsignedInteger('terakhir')->default(0);
                $table->timestamps();
            });
        }

        Schema::table('sops', function (Blueprint $table) {
            if (! Schema::hasColumn('sops', 'nomor_urut')) {
                $table->unsignedInteger('nomor_urut')->nullable()->after('nomor_sop');
            }
            if (! Schema::hasColumn('sops', 'nomor_tahun')) {
                $table->unsignedSmallInteger('nomor_tahun')->nullable()->after('nomor_urut');
            }
            if (! Schema::hasColumn('sops', 'nomor_kode')) {
                $table->string('nomor_kode', 10)->nullable()->after('nomor_tahun');
            }

            $table->unique(['nomor_tahun', 'nomor_urut'], 'sops_nomor_tahun_nomor_urut_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sops', function (Blueprint $table) {
            $table->dropUnique('sops_nomor_tahun_nomor_urut_unique');
            $table->dropColumn(['nomor_urut', 'nomor_tahun', 'nomor_kode']);
        });

        Schema::dropIfExists('sop_number_counters');
    }
};
