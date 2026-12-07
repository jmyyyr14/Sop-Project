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
        if (Schema::hasTable('teams') && ! Schema::hasColumn('teams', 'kode')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->string('kode', 10)->nullable()->unique('teams_kode_unique')->after('nama');
            });
        }

        if (! Schema::hasTable('sop_nomor_urut')) {
            Schema::create('sop_nomor_urut', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('tahun');
                $table->string('kode', 10);
                $table->unsignedInteger('terakhir')->default(0);
                $table->timestamps();

                $table->unique(['tahun', 'kode'], 'sop_nomor_urut_tahun_kode_unique');
            });
        }

        if (Schema::hasTable('sops')) {
            if (! Schema::hasColumn('sops', 'revisi_dasar')) {
                Schema::table('sops', function (Blueprint $table) {
                    $table->unsignedInteger('revisi_dasar')->default(0)->after('revising_from_version');
                });
            }

            if (Schema::hasIndex('sops', 'sops_nomor_tahun_nomor_urut_unique')) {
                Schema::table('sops', function (Blueprint $table) {
                    $table->dropUnique('sops_nomor_tahun_nomor_urut_unique');
                });
            }

            if (! Schema::hasIndex('sops', 'sops_nomor_tahun_nomor_kode_nomor_urut_unique')) {
                Schema::table('sops', function (Blueprint $table) {
                    $table->unique(['nomor_tahun', 'nomor_kode', 'nomor_urut'], 'sops_nomor_tahun_nomor_kode_nomor_urut_unique');
                });
            }
        }

        if (Schema::hasTable('teams')) {
            $this->seedAndMigrateTeams();
        }
    }

    /**
     * Idempotent update for existing teams and creation of Kepala BPS team.
     */
    protected function seedAndMigrateTeams(): void
    {
        $codeMappings = [
            '19031' => ['Tim Subbagian Umum', 'SOP Tim Subbagian Umum'],
            '19032' => ['Tim Statistik Sosial', 'SOP Tim Statistik Sosial'],
            '19033' => ['Tim Statistik Produksi', 'SOP Tim Statistik Produksi'],
            '19034' => ['Tim Statistik Distribusi', 'SOP Tim Statistik Distribusi'],
            '19035' => [
                'Tim Neraca Wilayah dan Analisis Statistik & Penjaminan Kualitas',
                'SOP Tim Neraca Wilayah dan Analisis Statistik & Penjaminan Kualitas',
            ],
            '19039' => [
                'Tim Pembinaan dan Pelaksanaan Statistik Sektoral',
                'SOP Tim Pembinaan dan Pelaksanaan Statistik Sektoral',
            ],
        ];

        foreach ($codeMappings as $kode => $names) {
            $team = DB::table('teams')->whereIn('nama', $names)->first();
            if ($team) {
                $codeTakenByOther = DB::table('teams')
                    ->where('kode', $kode)
                    ->where('id', '!=', $team->id)
                    ->exists();

                if (! $codeTakenByOther) {
                    DB::table('teams')
                        ->where('id', $team->id)
                        ->update([
                            'kode' => $kode,
                            'updated_at' => now(),
                        ]);
                }
            }
        }

        // "Tim Pengembangan Teknologi Informasi" -> ganti nama menjadi "Tim Sistem Informasi Statistik (SIS)" dan kode 19036
        $oldTiNames = [
            'Tim Pengembangan Teknologi Informasi',
            'SOP Tim Pengembangan Teknologi Informasi',
            'Tim Sistem Informasi Statistik (SIS)',
            'SOP Tim Sistem Informasi Statistik (SIS)',
        ];
        $newSisName = 'Tim Sistem Informasi Statistik (SIS)';

        $tiTeam = DB::table('teams')->whereIn('nama', $oldTiNames)->first();
        if ($tiTeam) {
            $nameTakenByOther = DB::table('teams')
                ->where('nama', $newSisName)
                ->where('id', '!=', $tiTeam->id)
                ->exists();

            $codeTakenByOther = DB::table('teams')
                ->where('kode', '19036')
                ->where('id', '!=', $tiTeam->id)
                ->exists();

            $updateData = ['updated_at' => now()];
            if (! $nameTakenByOther) {
                $updateData['nama'] = $newSisName;
            }
            if (! $codeTakenByOther) {
                $updateData['kode'] = '19036';
            }

            DB::table('teams')->where('id', $tiTeam->id)->update($updateData);
        }

        // Tim baru "Kepala BPS" (jenis non_teknis, kode 19030, aktif, urutan 0) dibuat bila belum ada
        $kepalaTeam = DB::table('teams')->where('nama', 'Kepala BPS')->first();
        $code19030Taken = DB::table('teams')
            ->where('kode', '19030')
            ->when($kepalaTeam, fn ($q) => $q->where('id', '!=', $kepalaTeam->id))
            ->exists();

        if (! $kepalaTeam) {
            DB::table('teams')->insert([
                'nama' => 'Kepala BPS',
                'kode' => $code19030Taken ? null : '19030',
                'jenis' => 'non_teknis',
                'urutan' => 0,
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('teams')->where('id', $kepalaTeam->id)->update([
                'jenis' => 'non_teknis',
                'kode' => $code19030Taken ? $kepalaTeam->kode : '19030',
                'aktif' => true,
                'urutan' => 0,
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('sops')) {
            if (Schema::hasIndex('sops', 'sops_nomor_tahun_nomor_kode_nomor_urut_unique')) {
                Schema::table('sops', function (Blueprint $table) {
                    $table->dropUnique('sops_nomor_tahun_nomor_kode_nomor_urut_unique');
                });
            }

            if (! Schema::hasIndex('sops', 'sops_nomor_tahun_nomor_urut_unique')) {
                Schema::table('sops', function (Blueprint $table) {
                    $table->unique(['nomor_tahun', 'nomor_urut'], 'sops_nomor_tahun_nomor_urut_unique');
                });
            }

            if (Schema::hasColumn('sops', 'revisi_dasar')) {
                Schema::table('sops', function (Blueprint $table) {
                    $table->dropColumn('revisi_dasar');
                });
            }
        }

        Schema::dropIfExists('sop_nomor_urut');

        if (Schema::hasTable('teams') && Schema::hasColumn('teams', 'kode')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->dropUnique('teams_kode_unique');
                $table->dropColumn('kode');
            });
        }
    }
};
