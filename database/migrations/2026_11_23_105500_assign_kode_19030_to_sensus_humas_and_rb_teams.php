<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('teams')) {
            return;
        }

        if (Schema::hasIndex('teams', 'teams_kode_unique')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->dropUnique('teams_kode_unique');
            });
        }

        if (! Schema::hasIndex('teams', 'teams_kode_index')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->index('kode', 'teams_kode_index');
            });
        }

        $targetNames = [
            'Tim Sensus, Manajemen Lapangan, dan Mitra',
            'SOP Tim Sensus, Manajemen Lapangan, dan Mitra',
            'Tim Humas & Protokol',
            'SOP Tim Humas & Protokol',
            'Tim Reformasi Birokrasi',
            'SOP Tim Reformasi Birokrasi',
        ];

        DB::table('teams')
            ->whereIn('nama', $targetNames)
            ->update([
                'kode' => '19030',
                'updated_at' => now(),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('teams') && Schema::hasIndex('teams', 'teams_kode_index')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->dropIndex('teams_kode_index');
            });
        }
    }
};
