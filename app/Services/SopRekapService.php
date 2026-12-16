<?php

namespace App\Services;

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SopRekapService
{
    /**
     * Clear all rekap cache.
     */
    public static function clearCache(): void
    {
        Cache::forget('sop_rekap_raw_data');
    }

    /**
     * Retrieve raw data from DB with 60-second caching.
     * Caches only scalar arrays to avoid serialization of incomplete objects.
     *
     * @return array{sops: Collection, revisions: Collection}
     */
    protected static function getRawData(?User $user = null): array
    {
        $cached = Cache::remember('sop_rekap_raw_data', 60, function () {
            $sops = DB::table('sops')
                ->whereNull('deleted_at')
                ->select('id', 'team_id', 'owner_team_id', 'status', 'kategori', 'tgl_pembuatan', 'created_at')
                ->get()
                ->map(fn ($item) => (array) $item)
                ->all();

            $revisions = DB::table('sop_revisions')
                ->join('sops', 'sop_revisions.sop_id', '=', 'sops.id')
                ->whereNull('sops.deleted_at')
                ->whereIn('sop_revisions.action', ['revised', 'restored'])
                ->select('sop_revisions.id', 'sop_revisions.created_at', 'sop_revisions.sop_id')
                ->get()
                ->map(fn ($item) => (array) $item)
                ->all();

            return [
                'sops' => $sops,
                'revisions' => $revisions,
            ];
        });

        // Safe recovery if cache ever contained incomplete objects from previous runs
        if (! is_array($cached) || ! isset($cached['sops']) || ($cached['sops'] instanceof \__PHP_Incomplete_Class)) {
            self::clearCache();
            $sops = DB::table('sops')
                ->whereNull('deleted_at')
                ->select('id', 'team_id', 'owner_team_id', 'status', 'kategori', 'tgl_pembuatan', 'created_at')
                ->get()
                ->map(fn ($item) => (array) $item)
                ->all();

            $revisions = DB::table('sop_revisions')
                ->join('sops', 'sop_revisions.sop_id', '=', 'sops.id')
                ->whereNull('sops.deleted_at')
                ->whereIn('sop_revisions.action', ['revised', 'restored'])
                ->select('sop_revisions.id', 'sop_revisions.created_at', 'sop_revisions.sop_id')
                ->get()
                ->map(fn ($item) => (array) $item)
                ->all();

            $cached = [
                'sops' => $sops,
                'revisions' => $revisions,
            ];
            Cache::put('sop_rekap_raw_data', $cached, 60);
        }

        $sopsList = is_array($cached['sops']) ? $cached['sops'] : [];
        $revisionsList = is_array($cached['revisions']) ? $cached['revisions'] : [];

        $sops = collect($sopsList)->map(fn ($i) => is_array($i) ? (object) $i : $i);
        $revisions = collect($revisionsList)->map(fn ($i) => is_array($i) ? (object) $i : $i);

        if ($user instanceof User && $user->isTim()) {
            if ($user->isUnassignedTim()) {
                return [
                    'sops' => collect(),
                    'revisions' => collect(),
                ];
            }

            $teamIds = $user->teamIds();
            $sops = $sops->filter(fn ($s) => in_array((int) ($s->owner_team_id ?? $s->team_id ?? 0), $teamIds, true))->values();
            $allowedIds = $sops->pluck('id')->all();
            $revisions = $revisions->filter(fn ($r) => in_array($r->sop_id, $allowedIds, true))->values();
        }

        return [
            'sops' => $sops,
            'revisions' => $revisions,
        ];
    }

    /**
     * Get the effective year for an SOP object/array.
     */
    public static function extractYear($sop): int
    {
        if (is_array($sop)) {
            $tgl = $sop['tgl_pembuatan'] ?? null;
            $created = $sop['created_at'] ?? null;
        } else {
            $tgl = $sop->tgl_pembuatan ?? null;
            $created = $sop->created_at ?? null;
        }

        if (! empty($tgl)) {
            return (int) substr((string) $tgl, 0, 4);
        }

        return (int) substr((string) $created, 0, 4);
    }

    /**
     * Return list of available years sorted descending.
     * If min and max years exist, all intermediate years are included.
     * Always includes current year if current year >= max year.
     *
     * @return int[]
     */
    public static function daftarTahunTersedia(?User $user = null): array
    {
        $raw = self::getRawData($user);
        $sops = $raw['sops'];

        $currentYear = (int) date('Y');

        if ($sops->isEmpty()) {
            return range($currentYear, $currentYear - 4);
        }

        $years = $sops->map(fn ($s) => self::extractYear($s))->unique()->values()->all();

        $minYear = min(min($years), $currentYear - 4);
        $maxYear = max(max($years), $currentYear);

        return range($maxYear, $minYear); // descending
    }

    /**
     * Rekap per tahun.
     *
     * @param  int  $jumlahTahun  (0 / <= 0 = semua tahun, default = 5)
     */
    public static function perTahun(int $jumlahTahun = 5, ?User $user = null): array
    {
        $currentYear = (int) date('Y');
        $raw = self::getRawData($user);
        $sops = $raw['sops'];

        if ($jumlahTahun > 0) {
            $selectedYears = range($currentYear - ($jumlahTahun - 1), $currentYear);
        } else {
            if ($sops->isEmpty()) {
                $selectedYears = range($currentYear - 4, $currentYear);
            } else {
                $years = $sops->map(fn ($s) => self::extractYear($s))->all();
                $minYear = min($years);
                if ($minYear > $currentYear) {
                    $minYear = $currentYear;
                }
                $maxYear = max(max($years), $currentYear);
                $selectedYears = range($minYear, $maxYear);
            }
        }

        return self::calculatePerTahun($selectedYears, 'semua', $user);
    }

    /**
     * Rekap per tahun berdasarkan rentang spesifik (untuk halaman /rekap).
     *
     * @param  string  $kategori  'semua' | 'reguler' | 'inovasi'
     */
    public static function perRentangTahun(int $tahunMulai, int $tahunSampai, string $kategori = 'semua', ?User $user = null): array
    {
        if ($tahunMulai > $tahunSampai) {
            [$tahunMulai, $tahunSampai] = [$tahunSampai, $tahunMulai];
        }

        $years = range($tahunMulai, $tahunSampai);

        return self::calculatePerTahun($years, $kategori, $user);
    }

    /**
     * Helper kalkulasi rekap per list tahun.
     *
     * @param  int[]  $yearsAsc
     */
    protected static function calculatePerTahun(array $yearsAsc, string $kategori = 'semua', ?User $user = null): array
    {
        $raw = self::getRawData($user);
        $sops = $raw['sops'];
        $revisions = $raw['revisions'];

        if ($kategori === 'inovasi') {
            $sops = $sops->where('kategori', 'inovasi');
        } elseif ($kategori === 'reguler') {
            $sops = $sops->where('kategori', 'reguler');
        }

        $sopsByYear = $sops->groupBy(fn ($s) => self::extractYear($s));
        $revisionsByYear = $revisions->groupBy(fn ($r) => (int) substr((string) $r->created_at, 0, 4));

        $result = [];
        $currentYear = (int) date('Y');

        // Track previous year total strictly within the range
        // For the first year in the range, diff_prev is always null
        $prevTotal = null;

        foreach ($yearsAsc as $year) {
            $yearSops = $sopsByYear->get($year, collect());
            $yearRevisions = $revisionsByYear->get($year, collect());

            $total = $yearSops->count();
            $final = $yearSops->where('status', 'final')->count();
            $draft = $yearSops->where('status', 'draft')->count();
            $inovasi = $yearSops->where('kategori', 'inovasi')->count();
            $reguler = $yearSops->where('kategori', 'reguler')->count();
            $revisi = $yearRevisions->count();

            $diffPrev = $prevTotal !== null ? ($total - $prevTotal) : null;
            $prevTotal = $total;

            $result[] = [
                'tahun' => $year,
                'total' => $total,
                'final' => $final,
                'draft' => $draft,
                'inovasi' => $inovasi,
                'reguler' => $reguler,
                'revisi' => $revisi,
                'diff_prev' => $diffPrev,
                'is_current_year' => ($year === $currentYear),
            ];
        }

        return $result;
    }

    /**
     * Matriks Tim × Tahun
     *
     * @param  string  $kategori  'semua' | 'reguler' | 'inovasi'
     * @return array{years: int[], rows: array, totals_per_year: array, grand_total: int}
     */
    public static function matriksTimTahun(?int $tahunMulai = null, ?int $tahunSampai = null, string $kategori = 'semua', ?User $user = null): array
    {
        $raw = self::getRawData($user);
        $sops = $raw['sops'];

        $currentYear = (int) date('Y');

        if ($tahunSampai === null) {
            $tahunSampai = $currentYear;
        }

        if ($tahunMulai === null) {
            $tahunMulai = $currentYear - 4;
        }

        if ($tahunMulai > $tahunSampai) {
            [$tahunMulai, $tahunSampai] = [$tahunSampai, $tahunMulai];
        }

        $years = range($tahunMulai, $tahunSampai);

        // Filter SOPs by category and range
        $filteredSops = $sops->filter(function ($s) use ($kategori, $tahunMulai, $tahunSampai) {
            $year = self::extractYear($s);
            if ($year < $tahunMulai || $year > $tahunSampai) {
                return false;
            }
            if ($kategori === 'inovasi') {
                return $s->kategori === 'inovasi';
            }
            if ($kategori === 'reguler') {
                return $s->kategori === 'reguler';
            }

            return true;
        });

        $isTimUser = $user instanceof User && $user->isTim();
        $rows = [];
        $activeTeams = $isTimUser
            ? (! empty($user->teamIds()) ? Team::whereIn('id', $user->teamIds())->ordered()->get() : collect())
            : Team::active()->ordered()->get();

        // 1. Baris per Tim Aktif (hanya jika kategori 'semua' atau 'reguler')
        if ($kategori !== 'inovasi') {
            foreach ($activeTeams as $team) {
                $teamSops = $filteredSops->where('kategori', 'reguler')->where('team_id', $team->id);
                $yearCounts = [];
                $rowTotal = 0;
                foreach ($years as $y) {
                    $c = $teamSops->filter(fn ($s) => self::extractYear($s) === $y)->count();
                    $yearCounts[$y] = $c;
                    $rowTotal += $c;
                }

                $rows[] = [
                    'id' => $team->id,
                    'nama' => $team->nama,
                    'clean_nama' => preg_replace('/^Tim\s+/i', '', $team->nama),
                    'kategori' => 'reguler',
                    'tim_param' => (string) $team->id,
                    'counts' => $yearCounts,
                    'total' => $rowTotal,
                ];
            }
        }

        // 2. Baris "SOP Inovasi (tanpa tim)"
        // Untuk akun tim: hanya tampil jika kategori 'inovasi', atau tim tersebut memiliki SOP inovasi pada kategori 'semua'
        $hasTeamInovasi = $filteredSops->where('kategori', 'inovasi')->isNotEmpty();
        $showInovasiRow = $kategori === 'inovasi'
            || ($kategori === 'semua' && (! $isTimUser || $hasTeamInovasi));

        if ($showInovasiRow) {
            $inovasiSops = $filteredSops->where('kategori', 'inovasi');
            $yearCounts = [];
            $rowTotal = 0;
            foreach ($years as $y) {
                $c = $inovasiSops->filter(fn ($s) => self::extractYear($s) === $y)->count();
                $yearCounts[$y] = $c;
                $rowTotal += $c;
            }

            $rows[] = [
                'id' => 'inovasi',
                'nama' => $isTimUser ? 'SOP Inovasi Tim Anda' : 'SOP Inovasi (tanpa tim)',
                'clean_nama' => $isTimUser ? 'Inovasi Tim Anda' : 'Inovasi (tanpa tim)',
                'kategori' => 'inovasi',
                'tim_param' => null,
                'counts' => $yearCounts,
                'total' => $rowTotal,
            ];
        }

        // 3. Baris "Belum ada tim" (bila ada SOP reguler tanpa tim di DB, hanya untuk admin/pimpinan)
        if (! $isTimUser && $kategori !== 'inovasi') {
            $hasUnassignedInDb = $sops->where('kategori', 'reguler')->whereNull('team_id')->isNotEmpty();
            if ($hasUnassignedInDb) {
                $unassignedSops = $filteredSops->where('kategori', 'reguler')->whereNull('team_id');
                $yearCounts = [];
                $rowTotal = 0;
                foreach ($years as $y) {
                    $c = $unassignedSops->filter(fn ($s) => self::extractYear($s) === $y)->count();
                    $yearCounts[$y] = $c;
                    $rowTotal += $c;
                }

                $rows[] = [
                    'id' => 'none',
                    'nama' => 'Belum ada tim',
                    'clean_nama' => 'Belum ada tim',
                    'kategori' => 'reguler',
                    'tim_param' => 'none',
                    'counts' => $yearCounts,
                    'total' => $rowTotal,
                ];
            }
        }

        // Hitung total per tahun
        $totalsPerYear = [];
        $grandTotal = 0;
        foreach ($years as $y) {
            $colSum = 0;
            foreach ($rows as $r) {
                $colSum += $r['counts'][$y];
            }
            $totalsPerYear[$y] = $colSum;
            $grandTotal += $colSum;
        }

        return [
            'years' => $years,
            'rows' => $rows,
            'totals_per_year' => $totalsPerYear,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * Hitung 4 angka ringkasan untuk rentang terpilih.
     *
     * @return array{total: int, final: int, draft: int, revisi: int}
     */
    public static function ringkasan(int $tahunMulai, int $tahunSampai, string $kategori = 'semua', ?User $user = null): array
    {
        $raw = self::getRawData($user);
        $sops = $raw['sops'];
        $revisions = $raw['revisions'];

        $filteredSops = $sops->filter(function ($s) use ($kategori, $tahunMulai, $tahunSampai) {
            $year = self::extractYear($s);
            if ($year < $tahunMulai || $year > $tahunSampai) {
                return false;
            }
            if ($kategori === 'inovasi') {
                return $s->kategori === 'inovasi';
            }
            if ($kategori === 'reguler') {
                return $s->kategori === 'reguler';
            }

            return true;
        });

        $filteredRevisions = $revisions->filter(function ($r) use ($tahunMulai, $tahunSampai, $kategori, $sops) {
            $year = (int) substr((string) $r->created_at, 0, 4);
            if ($year < $tahunMulai || $year > $tahunSampai) {
                return false;
            }
            if ($kategori !== 'semua') {
                $sop = $sops->firstWhere('id', $r->sop_id);
                if (! $sop || $sop->kategori !== $kategori) {
                    return false;
                }
            }

            return true;
        });

        return [
            'total' => $filteredSops->count(),
            'final' => $filteredSops->where('status', 'final')->count(),
            'draft' => $filteredSops->where('status', 'draft')->count(),
            'revisi' => $filteredRevisions->count(),
        ];
    }
}
