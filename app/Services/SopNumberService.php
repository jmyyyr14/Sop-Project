<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Sop;
use App\Models\Team;
use Carbon\CarbonInterface;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SopNumberService
{
    protected static bool $schemaVerified = false;

    /**
     * Pastikan tabel sop_nomor_urut dan kolom nomor pada sops sudah tersedia.
     */
    public static function ensureSchemaExists(): void
    {
        if (static::$schemaVerified) {
            return;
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
            if (! Schema::hasColumn('sops', 'nomor_urut')) {
                Schema::table('sops', function (Blueprint $table) {
                    $table->unsignedInteger('nomor_urut')->nullable()->after('nomor_sop');
                    $table->unsignedSmallInteger('nomor_tahun')->nullable()->after('nomor_urut');
                    $table->string('nomor_kode', 10)->nullable()->after('nomor_tahun');
                });
            }
            if (! Schema::hasColumn('sops', 'revisi_dasar')) {
                Schema::table('sops', function (Blueprint $table) {
                    $table->unsignedInteger('revisi_dasar')->default(0)->after('revising_from_version');
                });
            }
        }

        static::$schemaVerified = true;
    }

    /**
     * Cek apakah SOP merupakan SOP lama dengan nomor manual
     * (nomor_urut null DAN nomor_sop tidak kosong serta bukan placeholder XX).
     */
    public static function isLegacyManual(Sop $sop): bool
    {
        if ($sop->nomor_urut !== null) {
            return false;
        }

        $nomor = trim((string) ($sop->nomor_sop ?? ''));
        if ($nomor === '') {
            return false;
        }

        if (preg_match('/^SOP-\d+-XX\//', $nomor)) {
            return false;
        }

        return true;
    }

    /**
     * Ambil kode bawaan dari pengaturan 'sop_kode_satker' (default '1903').
     */
    public static function resolveKodeSatker(): string
    {
        $default = (string) config('sopacak.kode_satker', '1903');
        $val = Setting::get('sop_kode_satker', $default);
        $trimmed = trim((string) $val);

        return $trimmed !== '' ? $trimmed : ($default !== '' ? $default : '1903');
    }

    /**
     * Ambil kode nomor untuk SOP:
     * - Bila nomor_kode sudah ditetapkan di SOP -> pakai nomor_kode.
     * - Bila SOP inovasi -> pakai pengaturan sop_kode_satker.
     * - Bila SOP reguler:
     *   - Bila tim belum dipilih: pada format draft kembalikan 'XXXXX', pada penetapan pakai sop_kode_satker.
     *   - Bila tim memiliki kode -> pakai kode tim.
     *   - Bila tim belum memiliki kode -> pakai pengaturan sop_kode_satker.
     */
    public static function resolveCodeForSop(Sop $sop, bool $allowPlaceholder = false): string
    {
        if (! empty($sop->nomor_kode)) {
            return trim((string) $sop->nomor_kode);
        }

        $kategori = (string) ($sop->kategori ?: 'reguler');
        if ($kategori === 'inovasi') {
            return self::resolveKodeSatker();
        }

        if (empty($sop->team_id)) {
            return $allowPlaceholder ? 'XXXXX' : self::resolveKodeSatker();
        }

        $team = null;
        if ($sop->relationLoaded('team') && $sop->team && (int) $sop->team->id === (int) $sop->team_id) {
            $team = $sop->team;
        } else {
            $team = Team::find($sop->team_id);
        }

        $teamKode = trim((string) ($team?->kode ?? ''));
        if ($teamKode !== '') {
            return $teamKode;
        }

        return self::resolveKodeSatker();
    }

    /**
     * Ambil tahun dari sops.nomor_tahun bila diisi;
     * bila kosong dari tgl_pembuatan; bila kosong gunakan tahun berjalan.
     */
    public static function resolveYear(Sop $sop): int
    {
        if (! empty($sop->nomor_tahun)) {
            $nomorTahun = (int) $sop->nomor_tahun;
            if ($nomorTahun >= 1900 && $nomorTahun <= 2100) {
                return $nomorTahun;
            }
        }

        return self::resolveYearFromDate($sop->tgl_pembuatan);
    }

    /**
     * Ambil tahun dari nilai tanggal pembuatan atau tahun berjalan (Asia/Jakarta) bila kosong.
     */
    public static function resolveYearFromDate(mixed $tgl): int
    {
        if ($tgl instanceof CarbonInterface) {
            return (int) $tgl->format('Y');
        }

        if (! empty($tgl)) {
            $year = (int) substr((string) $tgl, 0, 4);
            if ($year >= 1900 && $year <= 2100) {
                return $year;
            }
        }

        return (int) now('Asia/Jakarta')->format('Y');
    }

    /**
     * Cari SOP lain (termasuk di Kotak Sampah) yang sudah memakai (tahun, kode, nomor_urut).
     */
    public static function findConflict(int $tahun, string $kode, int $nomorUrut, ?int $excludeSopId = null): ?Sop
    {
        return Sop::withoutGlobalScopes()
            ->withTrashed()
            ->where('nomor_tahun', $tahun)
            ->where('nomor_kode', $kode)
            ->where('nomor_urut', $nomorUrut)
            ->when($excludeSopId !== null, fn($q) => $q->where('id', '!=', $excludeSopId))
            ->first();
    }

    /**
     * Ringkasan nomor urut yang sudah terpakai untuk (tahun, kode) dan nomor otomatis berikutnya.
     *
     * @return array{used: array<int, int>, next_auto: int}
     */
    public static function usedNumbersSummary(int $tahun, string $kode, ?int $excludeSopId = null): array
    {
        self::ensureSchemaExists();

        $used = DB::table('sops')
            ->where('nomor_tahun', $tahun)
            ->where('nomor_kode', $kode)
            ->whereNotNull('nomor_urut')
            ->when($excludeSopId !== null, fn($q) => $q->where('id', '!=', $excludeSopId))
            ->orderBy('nomor_urut')
            ->pluck('nomor_urut')
            ->map(fn($v) => (int) $v)
            ->unique()
            ->values()
            ->all();

        $counter = DB::table('sop_nomor_urut')
            ->where('tahun', $tahun)
            ->where('kode', $kode)
            ->first();

        $maxInSops = ! empty($used) ? max($used) : 0;
        $nextAuto = max((int) ($counter->terakhir ?? 0), $maxInSops) + 1;

        return [
            'used' => $used,
            'next_auto' => $nextAuto,
        ];
    }

    /**
     * Tetapkan nomor urut manual secara atomik dan sinkronkan counter sop_nomor_urut.
     * Mengembalikan SOP yang bentrok jika nomor sudah dipakai, atau null jika berhasil.
     */
    public static function assignManual(Sop $sop, int $nomorUrut, ?int $tahun = null, ?string $kode = null): ?Sop
    {
        self::ensureSchemaExists();

        return DB::transaction(function () use ($sop, $nomorUrut, $tahun, $kode): ?Sop {
            $resolvedTahun = $tahun ?: self::resolveYear($sop);
            $resolvedKode = ($kode !== null && trim($kode) !== '')
                ? trim($kode)
                : self::resolveCodeForSop($sop, false);

            $conflict = Sop::withoutGlobalScopes()
                ->withTrashed()
                ->where('nomor_tahun', $resolvedTahun)
                ->where('nomor_kode', $resolvedKode)
                ->where('nomor_urut', $nomorUrut)
                ->when($sop->exists, fn($q) => $q->where('id', '!=', $sop->id))
                ->lockForUpdate()
                ->first();

            if ($conflict) {
                return $conflict;
            }

            $maxInSops = (int) DB::table('sops')
                ->where('nomor_tahun', $resolvedTahun)
                ->where('nomor_kode', $resolvedKode)
                ->max('nomor_urut');

            $counter = DB::table('sop_nomor_urut')
                ->where('tahun', $resolvedTahun)
                ->where('kode', $resolvedKode)
                ->lockForUpdate()
                ->first();

            $newTerakhir = max((int) ($counter->terakhir ?? 0), $maxInSops, $nomorUrut);

            if (! $counter) {
                DB::table('sop_nomor_urut')->insertOrIgnore([
                    'tahun' => $resolvedTahun,
                    'kode' => $resolvedKode,
                    'terakhir' => $newTerakhir,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('sop_nomor_urut')
                    ->where('tahun', $resolvedTahun)
                    ->where('kode', $resolvedKode)
                    ->update([
                        'terakhir' => $newTerakhir,
                        'updated_at' => now(),
                    ]);
            }

            $sop->nomor_urut = $nomorUrut;
            $sop->nomor_tahun = $resolvedTahun;
            $sop->nomor_kode = $resolvedKode;

            if ($sop->exists) {
                $sop->save();
            }

            self::refreshNomorSop($sop);

            return null;
        });
    }

    /**
     * Tetapkan nomor_urut, nomor_tahun, dan nomor_kode per (tahun, kode) saat SOP difinalkan.
     * Bila nomor_urut sudah ada, sinkronkan counter dan perbarui nomor_sop; bila SOP lama bernomor manual, tidak berbuat apa-apa.
     */
    public static function assignIfNeeded(Sop $sop): void
    {
        if (self::isLegacyManual($sop)) {
            return;
        }

        if ($sop->nomor_urut !== null) {
            self::ensureSchemaExists();

            DB::transaction(function () use ($sop): void {
                $tahun = self::resolveYear($sop);
                $kode = self::resolveCodeForSop($sop, false);
                $urut = (int) $sop->nomor_urut;

                $counter = DB::table('sop_nomor_urut')
                    ->where('tahun', $tahun)
                    ->where('kode', $kode)
                    ->lockForUpdate()
                    ->first();

                $maxInSops = (int) DB::table('sops')
                    ->where('nomor_tahun', $tahun)
                    ->where('nomor_kode', $kode)
                    ->max('nomor_urut');

                $newTerakhir = max((int) ($counter->terakhir ?? 0), $maxInSops, $urut);

                if (! $counter) {
                    DB::table('sop_nomor_urut')->insertOrIgnore([
                        'tahun' => $tahun,
                        'kode' => $kode,
                        'terakhir' => $newTerakhir,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } elseif ((int) $counter->terakhir < $newTerakhir) {
                    DB::table('sop_nomor_urut')
                        ->where('tahun', $tahun)
                        ->where('kode', $kode)
                        ->update([
                            'terakhir' => $newTerakhir,
                            'updated_at' => now(),
                        ]);
                }

                $sop->nomor_tahun = $tahun;
                $sop->nomor_kode = $kode;
                if ($sop->exists) {
                    $sop->save();
                }

                self::refreshNomorSop($sop);
            });

            return;
        }

        self::ensureSchemaExists();

        DB::transaction(function () use ($sop) {
            if ($sop->exists) {
                $fresh = Sop::withoutGlobalScopes()
                    ->withTrashed()
                    ->where('id', $sop->id)
                    ->lockForUpdate()
                    ->first();

                if ($fresh && $fresh->nomor_urut !== null) {
                    $sop->nomor_urut = $fresh->nomor_urut;
                    $sop->nomor_tahun = $fresh->nomor_tahun;
                    $sop->nomor_kode = $fresh->nomor_kode;
                    $sop->nomor_sop = $fresh->nomor_sop;

                    return;
                }
            }

            $tahun = self::resolveYear($sop);
            $kode = self::resolveCodeForSop($sop, false);

            $counter = DB::table('sop_nomor_urut')
                ->where('tahun', $tahun)
                ->where('kode', $kode)
                ->lockForUpdate()
                ->first();

            $maxInSops = (int) DB::table('sops')
                ->where('nomor_tahun', $tahun)
                ->where('nomor_kode', $kode)
                ->max('nomor_urut');

            if (! $counter) {
                DB::table('sop_nomor_urut')->insertOrIgnore([
                    'tahun' => $tahun,
                    'kode' => $kode,
                    'terakhir' => $maxInSops,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $counter = DB::table('sop_nomor_urut')
                    ->where('tahun', $tahun)
                    ->where('kode', $kode)
                    ->lockForUpdate()
                    ->first();
            }

            $nextUrut = max((int) ($counter->terakhir ?? 0), $maxInSops) + 1;

            DB::table('sop_nomor_urut')
                ->where('tahun', $tahun)
                ->where('kode', $kode)
                ->update([
                    'terakhir' => $nextUrut,
                    'updated_at' => now(),
                ]);

            $sop->nomor_urut = $nextUrut;
            $sop->nomor_tahun = $tahun;
            $sop->nomor_kode = $kode;

            if ($sop->exists) {
                $sop->save();
            }

            self::refreshNomorSop($sop);
        });
    }

    /**
     * Format nomor SOP menjadi string "SOP-{revisi}-{urut}/{kode}/{tahun}".
     * revisi = revisi_dasar + (versi - 1).
     * Untuk draft belum bernomor: "SOP-{revisi}-XX/{kode}/{tahun}" (atau XXXXX bila reguler belum pilih tim).
     * Untuk SOP lama bernomor manual: kembalikan nomor_sop apa adanya.
     */
    public static function format(Sop $sop, ?int $versi = null): string
    {
        if (self::isLegacyManual($sop)) {
            return (string) $sop->nomor_sop;
        }

        if ($versi !== null) {
            $effectiveVersion = max(1, $versi);
        } elseif ($sop->isRevising()) {
            $effectiveVersion = max(1, (int) ($sop->current_version ?: 1)) + 1;
        } else {
            $effectiveVersion = max(1, (int) ($sop->current_version ?: 1));
        }

        $revisiDasar = max(0, (int) ($sop->revisi_dasar ?? 0));
        $revisi = $revisiDasar + max(0, $effectiveVersion - 1);

        if ($sop->nomor_urut !== null) {
            $urutStr = str_pad((string) ((int) $sop->nomor_urut), 2, '0', STR_PAD_LEFT);
            $kode = ! empty($sop->nomor_kode) ? (string) $sop->nomor_kode : self::resolveCodeForSop($sop, false);
            $tahun = ! empty($sop->nomor_tahun) ? (int) $sop->nomor_tahun : self::resolveYear($sop);

            return "SOP-{$revisi}-{$urutStr}/{$kode}/{$tahun}";
        }

        $kode = self::resolveCodeForSop($sop, true);
        $tahun = self::resolveYear($sop);

        return "SOP-{$revisi}-XX/{$kode}/{$tahun}";
    }

    /**
     * Perbarui kolom nomor_sop dari format() kecuali untuk SOP lama bernomor manual.
     * Untuk draft yang belum memiliki nomor_urut, simpan nomor_sop = null.
     */
    public static function refreshNomorSop(Sop $sop, ?int $versi = null): void
    {
        if (self::isLegacyManual($sop)) {
            return;
        }

        if ($sop->nomor_urut === null) {
            if ($sop->nomor_sop !== null) {
                $sop->nomor_sop = null;
                if ($sop->exists) {
                    $sop->save();
                }
            }

            return;
        }

        $sop->nomor_sop = self::format($sop, $versi);
        if ($sop->exists) {
            $sop->save();
        }
    }
}
