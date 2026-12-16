<?php

namespace App\Services;

use App\Models\Sop;
use App\Models\SopActivity;
use App\Models\SopExecutor;
use App\Models\SopRevision;
use App\Models\Team;
use App\Models\User;
use App\Support\Cover;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SopRevisionService
{
    /**
     * Build a full snapshot array of an SOP including cover, executors, and activities.
     */
    public static function snapshot(Sop $sop): array
    {
        $formatDate = function ($date) {
            if (! $date) {
                return null;
            }
            if ($date instanceof CarbonInterface) {
                return $date->format('Y-m-d');
            }
            try {
                return Carbon::parse($date)->format('Y-m-d');
            } catch (\Throwable) {
                return substr((string) $date, 0, 10);
            }
        };

        $coverFields = [
            'bagian_tim_kerja' => $sop->bagian_tim_kerja,
            'nomor_sop' => $sop->nomor_sop,
            'nomor_urut' => $sop->nomor_urut,
            'nomor_tahun' => $sop->nomor_tahun,
            'nomor_kode' => $sop->nomor_kode,
            'revisi_dasar' => (int) ($sop->revisi_dasar ?? 0),
            'nama_sop' => $sop->nama_sop,
            'tgl_pembuatan' => $formatDate($sop->tgl_pembuatan),
            'tgl_revisi' => $formatDate($sop->tgl_revisi),
            'tgl_efektif' => $formatDate($sop->tgl_efektif),
            'pengesah_jabatan' => $sop->pengesah_jabatan,
            'pengesah_nama' => $sop->pengesah_nama,
            'pengesah_nip' => $sop->pengesah_nip,
            'dasar_hukum' => $sop->dasar_hukum ?? [],
            'kualifikasi_pelaksana' => $sop->kualifikasi_pelaksana ?? [],
            'keterkaitan' => $sop->keterkaitan ?? [],
            'peralatan' => $sop->peralatan ?? [],
            'peringatan' => $sop->peringatan ?? [],
            'pencatatan_pendataan' => $sop->pencatatan_pendataan ?? [],
            'team_id' => $sop->team_id,
            'kategori' => $sop->kategori ?? 'reguler',
            'current_version' => $sop->current_version,
            'status' => $sop->status,
        ];

        $executors = $sop->executors()->orderBy('urutan')->get()->map(function (SopExecutor $exec) {
            return [
                'id' => $exec->id,
                'nama' => $exec->nama,
                'urutan' => $exec->urutan,
            ];
        })->values()->all();

        $activities = $sop->activities()->orderBy('urutan')->get()->map(function (SopActivity $act) {
            return [
                'id' => $act->id,
                'urutan' => $act->urutan,
                'uraian' => $act->uraian,
                'executor_id' => $act->executor_id,
                'shape' => $act->shape,
                'next_activity_id' => $act->next_activity_id,
                'yes_activity_id' => $act->yes_activity_id,
                'no_activity_id' => $act->no_activity_id,
                'yes_side' => $act->yes_side,
                'no_side' => $act->no_side,
                'input' => $act->input,
                'waktu' => $act->waktu,
                'output' => $act->output,
                'keterangan' => $act->keterangan,
            ];
        })->values()->all();

        return array_merge($coverFields, [
            'sop' => $coverFields,
            'executors' => $executors,
            'activities' => $activities,
        ]);
    }

    /**
     * Record a revision entry for the given SOP in a database transaction.
     */
    public static function record(Sop $sop, string $action, ?string $catatan = null, ?User $user = null): SopRevision
    {
        return DB::transaction(function () use ($sop, $action, $catatan, $user) {
            $userId = $user?->id ?? Auth::id() ?? $sop->user_id;

            // Pisahkan "peristiwa" dan "versi":
            // Hanya aksi finalized, revised, restored yang membuat versi dengan snapshot sah.
            // Aksi created dan duplicated dicatat sebagai peristiwa (snapshot null).
            $isVersionAction = in_array($action, ['finalized', 'revised', 'restored'], true);
            $snapshotData = $isVersionAction ? self::snapshot($sop) : null;

            return $sop->revisions()->create([
                'user_id' => $userId,
                'version' => $sop->current_version,
                'action' => $action, // created | finalized | revised | restored | duplicated
                'catatan' => $catatan,
                'snapshot' => $snapshotData,
            ]);
        });
    }

    /**
     * Hydrate a transient Sop instance (not persisted to DB) from a snapshot array.
     * Sets relations 'executors' and 'activities' as collections of models so that
     * partials (cover & table) and FlowchartRouter can render directly without querying the DB.
     */
    public static function hydrateFromSnapshot(array $snapshot, ?Sop $existingSop = null): Sop
    {
        $sopData = $snapshot['sop'] ?? $snapshot;

        $sop = new Sop;
        if ($existingSop) {
            $sop->id = $existingSop->id;
            $sop->user_id = $existingSop->user_id;
        }

        // Fill cover attributes
        $sop->fill([
            'bagian_tim_kerja' => $sopData['bagian_tim_kerja'] ?? null,
            'nomor_sop' => $sopData['nomor_sop'] ?? null,
            'nomor_urut' => $sopData['nomor_urut'] ?? null,
            'nomor_tahun' => $sopData['nomor_tahun'] ?? null,
            'nomor_kode' => $sopData['nomor_kode'] ?? null,
            'revisi_dasar' => (int) ($sopData['revisi_dasar'] ?? ($existingSop?->revisi_dasar ?? 0)),
            'nama_sop' => $sopData['nama_sop'] ?? null,
            'tgl_pembuatan' => $sopData['tgl_pembuatan'] ?? null,
            'tgl_revisi' => $sopData['tgl_revisi'] ?? null,
            'tgl_efektif' => $sopData['tgl_efektif'] ?? null,
            'pengesah_jabatan' => $sopData['pengesah_jabatan'] ?? 'Kepala BPS Kabupaten Bangka Barat',
            'pengesah_nama' => $sopData['pengesah_nama'] ?? null,
            'pengesah_nip' => $sopData['pengesah_nip'] ?? null,
            'dasar_hukum' => $sopData['dasar_hukum'] ?? [],
            'kualifikasi_pelaksana' => $sopData['kualifikasi_pelaksana'] ?? [],
            'keterkaitan' => $sopData['keterkaitan'] ?? [],
            'peralatan' => $sopData['peralatan'] ?? [],
            'peringatan' => $sopData['peringatan'] ?? [],
            'pencatatan_pendataan' => $sopData['pencatatan_pendataan'] ?? [],
            'team_id' => $sopData['team_id'] ?? null,
            'kategori' => $sopData['kategori'] ?? 'reguler',
            'status' => $sopData['status'] ?? 'final',
            'current_version' => $sopData['current_version'] ?? 1,
        ]);

        if ($sop->nomor_urut !== null) {
            $sop->nomor_sop = SopNumberService::format($sop, (int) ($sop->current_version ?: 1));
        }

        if (! empty($sop->team_id)) {
            $team = Team::find($sop->team_id);
            $sop->setRelation('team', $team);
        } else {
            $sop->setRelation('team', null);
        }

        // Hydrate executors
        $rawExecutors = $snapshot['executors'] ?? [];
        $executorModels = collect($rawExecutors)->map(function ($item) {
            $exec = new SopExecutor;
            $exec->id = $item['id'] ?? null;
            $exec->nama = $item['nama'] ?? '';
            $exec->urutan = $item['urutan'] ?? 1;

            return $exec;
        });
        $sop->setRelation('executors', $executorModels);

        // Hydrate activities
        $rawActivities = $snapshot['activities'] ?? [];
        $activityModels = collect($rawActivities)->map(function ($item) {
            $act = new SopActivity;
            $act->id = $item['id'] ?? null;
            $act->urutan = $item['urutan'] ?? 1;
            $act->uraian = $item['uraian'] ?? '';
            $act->executor_id = $item['executor_id'] ?? null;
            $act->shape = $item['shape'] ?? 'process';
            $act->next_activity_id = $item['next_activity_id'] ?? null;
            $act->yes_activity_id = $item['yes_activity_id'] ?? null;
            $act->no_activity_id = $item['no_activity_id'] ?? null;
            $act->yes_side = $item['yes_side'] ?? null;
            $act->no_side = $item['no_side'] ?? null;
            $act->input = $item['input'] ?? null;
            $act->waktu = $item['waktu'] ?? null;
            $act->output = $item['output'] ?? null;
            $act->keterangan = $item['keterangan'] ?? null;

            return $act;
        });
        $sop->setRelation('activities', $activityModels);

        return $sop;
    }

    /**
     * Restore an SOP's content from a snapshot array in a transaction.
     * Synchronizes executors and activities: preserves IDs where possible,
     * creates new records, and deletes ones not in the snapshot.
     */
    public static function restoreToSop(Sop $sop, array $snapshot): Sop
    {
        return DB::transaction(function () use ($sop, $snapshot) {
            $sopData = $snapshot['sop'] ?? $snapshot;

            // 1. Update cover
            $updateCover = [
                'bagian_tim_kerja' => $sopData['bagian_tim_kerja'] ?? null,
                'nomor_sop' => $sopData['nomor_sop'] ?? null,
                'nama_sop' => $sopData['nama_sop'] ?? null,
                'tgl_pembuatan' => $sopData['tgl_pembuatan'] ?? null,
                'tgl_revisi' => $sopData['tgl_revisi'] ?? null,
                'tgl_efektif' => $sopData['tgl_efektif'] ?? null,
                'pengesah_jabatan' => $sopData['pengesah_jabatan'] ?? 'Kepala BPS Kabupaten Bangka Barat',
                'pengesah_nama' => $sopData['pengesah_nama'] ?? null,
                'pengesah_nip' => $sopData['pengesah_nip'] ?? null,
                'dasar_hukum' => $sopData['dasar_hukum'] ?? [],
                'kualifikasi_pelaksana' => $sopData['kualifikasi_pelaksana'] ?? [],
                'keterkaitan' => $sopData['keterkaitan'] ?? [],
                'peralatan' => $sopData['peralatan'] ?? [],
                'peringatan' => $sopData['peringatan'] ?? [],
                'pencatatan_pendataan' => $sopData['pencatatan_pendataan'] ?? [],
                'team_id' => $sopData['team_id'] ?? null,
                'kategori' => $sopData['kategori'] ?? 'reguler',
            ];

            if (array_key_exists('nomor_urut', $sopData)) {
                $updateCover['nomor_urut'] = $sopData['nomor_urut'];
            }
            if (array_key_exists('nomor_tahun', $sopData)) {
                $updateCover['nomor_tahun'] = $sopData['nomor_tahun'];
            }
            if (array_key_exists('nomor_kode', $sopData)) {
                $updateCover['nomor_kode'] = $sopData['nomor_kode'];
            }
            if (array_key_exists('revisi_dasar', $sopData)) {
                $updateCover['revisi_dasar'] = (int) ($sopData['revisi_dasar'] ?? 0);
            }

            $sop->update($updateCover);

            // 2. Sync executors
            $rawExecs = $snapshot['executors'] ?? [];
            $existingExecs = SopExecutor::where('sop_id', $sop->id)->get()->keyBy('id');
            $keepExecIds = [];
            $execIdMap = []; // snapshotId => dbId

            foreach ($rawExecs as $index => $item) {
                $snapId = $item['id'] ?? null;
                $urutan = $item['urutan'] ?? ($index + 1);
                $nama = $item['nama'] ?? '';

                if ($snapId && $existingExecs->has($snapId)) {
                    $exec = $existingExecs->get($snapId);
                    $exec->update([
                        'nama' => $nama,
                        'urutan' => $urutan,
                    ]);
                    $keepExecIds[] = $exec->id;
                    $execIdMap[(string) $snapId] = $exec->id;
                } else {
                    $newExec = SopExecutor::create([
                        'sop_id' => $sop->id,
                        'nama' => $nama,
                        'urutan' => $urutan,
                    ]);
                    $keepExecIds[] = $newExec->id;
                    if ($snapId) {
                        $execIdMap[(string) $snapId] = $newExec->id;
                    }
                }
            }

            // Delete executors not present in snapshot
            SopExecutor::where('sop_id', $sop->id)
                ->whereNotIn('id', $keepExecIds)
                ->delete();

            // 3. Sync activities
            $rawActs = $snapshot['activities'] ?? [];
            $existingActs = SopActivity::where('sop_id', $sop->id)->get()->keyBy('id');
            $keepActIds = [];
            $actIdMap = []; // snapshotId => dbId

            // Pass 1: create or update base fields
            foreach ($rawActs as $index => $item) {
                $snapId = $item['id'] ?? null;
                $urutan = $item['urutan'] ?? ($index + 1);
                $snapExecId = (string) ($item['executor_id'] ?? '');
                $realExecId = $execIdMap[$snapExecId] ?? null;

                $data = [
                    'sop_id' => $sop->id,
                    'urutan' => $urutan,
                    'uraian' => $item['uraian'] ?? '',
                    'executor_id' => $realExecId,
                    'shape' => $item['shape'] ?? 'process',
                    'yes_side' => $item['yes_side'] ?? null,
                    'no_side' => $item['no_side'] ?? null,
                    'input' => $item['input'] ?? null,
                    'waktu' => $item['waktu'] ?? null,
                    'output' => $item['output'] ?? null,
                    'keterangan' => $item['keterangan'] ?? null,
                ];

                if ($snapId && $existingActs->has($snapId)) {
                    $act = $existingActs->get($snapId);
                    $act->update($data);
                    $keepActIds[] = $act->id;
                    $actIdMap[(string) $snapId] = $act->id;
                } else {
                    $newAct = SopActivity::create($data);
                    $keepActIds[] = $newAct->id;
                    if ($snapId) {
                        $actIdMap[(string) $snapId] = $newAct->id;
                    }
                }
            }

            // Delete activities not in snapshot
            SopActivity::where('sop_id', $sop->id)
                ->whereNotIn('id', $keepActIds)
                ->delete();

            // Pass 2: wire up next/yes/no references
            foreach ($rawActs as $item) {
                $snapId = (string) ($item['id'] ?? '');
                if (! $snapId || ! isset($actIdMap[$snapId])) {
                    continue;
                }
                $realActId = $actIdMap[$snapId];

                $resolveAct = function ($targetSnapId) use ($actIdMap) {
                    if ($targetSnapId === null || $targetSnapId === '') {
                        return null;
                    }

                    return $actIdMap[(string) $targetSnapId] ?? null;
                };

                SopActivity::where('id', $realActId)->update([
                    'next_activity_id' => $resolveAct($item['next_activity_id'] ?? null),
                    'yes_activity_id' => $resolveAct($item['yes_activity_id'] ?? null),
                    'no_activity_id' => $resolveAct($item['no_activity_id'] ?? null),
                ]);
            }

            return $sop->fresh(['executors', 'activities']);
        });
    }

    /**
     * Duplicate an existing SOP with deep copy of executors and activities.
     * All relationship links (next/yes/no, executor_id) are remapped to new records.
     */
    public static function duplicate(Sop $sop, ?User $user = null): Sop
    {
        return DB::transaction(function () use ($sop, $user) {
            $userId = $user?->id ?? Auth::id() ?? $sop->user_id;
            $actingUser = $user ?? Auth::user();
            $kategori = (string) ($sop->kategori ?? 'reguler');

            if ($actingUser instanceof User && $actingUser->isTim() && $actingUser->hasAssignedTeam()) {
                $targetTeamId = $actingUser->belongsToTeam($sop->owner_team_id)
                    ? (int) $sop->owner_team_id
                    : (int) $actingUser->teamIds()[0];
                $newOwnerTeamId = $targetTeamId;
                if ($kategori === 'inovasi') {
                    $newTeamId = null;
                    $newBagianTimKerja = $sop->bagian_tim_kerja;
                } else {
                    $newTeamId = $targetTeamId;
                    $teamModel = Team::find($targetTeamId);
                    $newBagianTimKerja = $teamModel
                        ? Cover::namaTimTampil($teamModel->nama)
                        : $sop->bagian_tim_kerja;
                }
            } else {
                $newTeamId = $kategori === 'inovasi' ? null : $sop->team_id;
                $newOwnerTeamId = $sop->owner_team_id ?? $newTeamId;
                $newBagianTimKerja = $sop->bagian_tim_kerja;
            }

            // 1. Create duplicate SOP
            $newSop = Sop::create([
                'user_id' => $userId,
                'status' => 'draft',
                'current_version' => 1,
                'revising_from_version' => null,
                'revisi_dasar' => 0,
                'bagian_tim_kerja' => $newBagianTimKerja,
                'nomor_sop' => null, // dikosongkan
                'nomor_urut' => null,
                'nomor_tahun' => null,
                'nomor_kode' => null,
                'nama_sop' => ($sop->nama_sop ?: 'SOP').' (Salinan)',
                'tgl_pembuatan' => null,
                'tgl_revisi' => null,
                'tgl_efektif' => null,
                'pengesah_jabatan' => $sop->pengesah_jabatan ?: 'Kepala BPS Kabupaten Bangka Barat',
                'pengesah_nama' => $sop->pengesah_nama,
                'pengesah_nip' => $sop->pengesah_nip,
                'dasar_hukum' => $sop->dasar_hukum ?? [],
                'kualifikasi_pelaksana' => $sop->kualifikasi_pelaksana ?? [],
                'keterkaitan' => $sop->keterkaitan ?? [],
                'peralatan' => $sop->peralatan ?? [],
                'peringatan' => $sop->peringatan ?? [],
                'pencatatan_pendataan' => $sop->pencatatan_pendataan ?? [],
                'team_id' => $newTeamId,
                'owner_team_id' => $newOwnerTeamId,
                'kategori' => $kategori,
            ]);

            // 2. Duplicate executors & map old -> new
            $execMap = [];
            foreach ($sop->executors()->orderBy('urutan')->get() as $oldExec) {
                $newExec = SopExecutor::create([
                    'sop_id' => $newSop->id,
                    'nama' => $oldExec->nama,
                    'urutan' => $oldExec->urutan,
                ]);
                $execMap[(string) $oldExec->id] = $newExec->id;
            }

            // 3. Duplicate activities Pass 1 (create base records)
            $actMap = [];
            $oldActivities = $sop->activities()->orderBy('urutan')->get();

            foreach ($oldActivities as $oldAct) {
                $newAct = SopActivity::create([
                    'sop_id' => $newSop->id,
                    'urutan' => $oldAct->urutan,
                    'uraian' => $oldAct->uraian,
                    'executor_id' => $execMap[(string) $oldAct->executor_id] ?? null,
                    'shape' => $oldAct->shape,
                    'yes_side' => $oldAct->yes_side,
                    'no_side' => $oldAct->no_side,
                    'input' => $oldAct->input,
                    'waktu' => $oldAct->waktu,
                    'output' => $oldAct->output,
                    'keterangan' => $oldAct->keterangan,
                ]);
                $actMap[(string) $oldAct->id] = $newAct->id;
            }

            // Pass 2: Link next/yes/no to new IDs
            foreach ($oldActivities as $oldAct) {
                $newActId = $actMap[(string) $oldAct->id] ?? null;
                if (! $newActId) {
                    continue;
                }

                $next = $oldAct->next_activity_id ? ($actMap[(string) $oldAct->next_activity_id] ?? null) : null;
                $yes = $oldAct->yes_activity_id ? ($actMap[(string) $oldAct->yes_activity_id] ?? null) : null;
                $no = $oldAct->no_activity_id ? ($actMap[(string) $oldAct->no_activity_id] ?? null) : null;

                SopActivity::where('id', $newActId)->update([
                    'next_activity_id' => $next,
                    'yes_activity_id' => $yes,
                    'no_activity_id' => $no,
                ]);
            }

            // 4. Record action duplicated
            $sourceIdentifier = $sop->nomor_sop ?: $sop->nama_sop ?: 'SOP';
            self::record(
                $newSop,
                'duplicated',
                "Disalin dari {$sourceIdentifier} v{$sop->current_version}",
                $user
            );

            return $newSop;
        });
    }
}
