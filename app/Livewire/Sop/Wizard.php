<?php

namespace App\Livewire\Sop;

use App\Models\Setting;
use App\Models\Sop;
use App\Models\SopActivity;
use App\Models\SopExecutor;
use App\Models\Team;
use App\Models\User;
use App\Services\SopNumberService;
use App\Services\SopRevisionService;
use App\Support\Cover;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Wizard SOP')]
class Wizard extends Component
{
    use AuthorizesRequests;

    public Sop $sop;

    #[Url(as: 'step')]
    public int $step = 1;

    // Cover fields (Langkah 1)
    public string $kategori = 'reguler'; // 'reguler' | 'inovasi'

    public ?int $team_id = null;

    public ?int $owner_team_id = null;

    public string $bagian_tim_kerja = '';

    public bool $showEditCoverTim = false;

    public bool $bagianTimKerjaEditedManually = false;

    /** @var array<int, string> */
    public array $customCoverTimByTeamId = [];

    public string $nomor_sop = '';

    public string $mode_nomor_urut = 'otomatis'; // 'otomatis' | 'manual'

    public int|string|null $nomor_urut = null;

    public string $pernah_revisi = 'belum'; // 'belum' | 'sudah'

    public int|string|null $revisi_dasar = 0;

    public int|string|null $nomor_tahun = null;

    public bool $nomorTahunEditedManually = false;

    public string $nama_sop = '';

    public ?string $tgl_pembuatan = null;

    public ?string $tgl_revisi = null;

    public ?string $tgl_efektif = null;

    // Pengesahan (Langkah 1)
    public string $pengesah_jabatan = 'Kepala BPS Kabupaten Bangka Barat';

    public string $pengesah_nama = '';

    public string $pengesah_nip = '';

    // 6 Numbered Lists (Langkah 1)
    public array $dasar_hukum = [];

    public array $kualifikasi_pelaksana = [];

    public array $keterkaitan = [];

    public array $peralatan = [];

    public array $peringatan = [];

    public array $pencatatan_pendataan = [];

    public bool $showCancelModal = false;

    // Pelaksana fields (Langkah 2)
    // Structure: [['id' => 123, 'nama' => 'Kepala BPS'], ...]
    public array $executors = [];

    // Konfirmasi hapus pelaksana yang sudah terpakai
    public ?int $confirmingDeleteExecutorIndex = null;

    public ?string $confirmingDeleteExecutorName = null;

    // Aktivitas fields (Langkah 3)
    public array $activities = [];

    public ?int $openCardIndex = 0;

    public ?int $confirmingDeleteActivityIndex = null;

    public ?string $activityReferenceWarning = null;

    // Status state
    public ?string $savedAt = null;

    public bool $showSuccessToast = false;

    public string $toastMessage = '';

    // Mode revisi & modal catatan
    public bool $showRevisionModal = false;

    public string $catatanRevisi = '';

    // Modal konfirmasi cover opsional masih kosong
    public bool $showEmptyCoverModal = false;

    public bool $dontAskAgainForThisSop = false;

    public array $skipEmptyCoverPrompt = [];

    // Track original data for dirty detection
    public ?string $originalDataHash = null;

    // Concurrent edit locking (soft lock + optimistic locking)
    public int $loadedLockVersion = 1;

    public bool $showLockConflictModal = false;

    public string $lockConflictEditorName = '';

    public ?string $activeEditorName = null;

    public ?int $activeEditorMinutesAgo = null;

    public string $editorSessionId = '';

    protected function rules(): array
    {
        $maxYear = (int) date('Y') + 1;

        return [
            'kategori' => 'required|in:reguler,inovasi',
            'team_id' => $this->kategori === 'reguler' ? 'required|exists:teams,id' : 'nullable',
            'bagian_tim_kerja' => 'required|string|max:255',
            'mode_nomor_urut' => 'required|in:otomatis,manual',
            'nomor_urut' => $this->mode_nomor_urut === 'manual'
                ? 'required|integer|min:1|max:999'
                : 'nullable|integer|min:1|max:999',
            'pernah_revisi' => 'required|in:belum,sudah',
            'revisi_dasar' => $this->pernah_revisi === 'sudah'
                ? 'required|integer|min:1|max:99'
                : 'nullable|integer|min:0|max:99',
            'nomor_tahun' => "required|integer|min:2000|max:{$maxYear}",
            'nama_sop' => 'required|string|max:500',
            'tgl_pembuatan' => 'required|date',
            'tgl_revisi' => 'nullable|date',
            'tgl_efektif' => 'required|date',
            'pengesah_jabatan' => 'required|string|max:255',
            'pengesah_nama' => 'required|string|max:255',
            'pengesah_nip' => 'required|string|max:50',

            'dasar_hukum' => 'required|array|min:1',
            'dasar_hukum.*' => 'required|string',
            'kualifikasi_pelaksana' => 'nullable|array',
            'kualifikasi_pelaksana.*' => 'nullable|string',
            'keterkaitan' => 'nullable|array',
            'keterkaitan.*' => 'nullable|string',
            'peralatan' => 'nullable|array',
            'peralatan.*' => 'nullable|string',
            'peringatan' => 'nullable|array',
            'peringatan.*' => 'nullable|string',
            'pencatatan_pendataan' => 'nullable|array',
            'pencatatan_pendataan.*' => 'nullable|string',
        ];
    }

    protected function messages(): array
    {
        return [
            'kategori.required' => 'Jenis SOP belum dipilih.',
            'kategori.in' => 'Jenis SOP tidak valid.',
            'team_id.required' => 'Tim belum dipilih.',
            'team_id.exists' => 'Tim yang dipilih tidak valid.',
            'bagian_tim_kerja.required' => 'Tim Kerja belum diisi.',
            'mode_nomor_urut.in' => 'Mode nomor urut tidak valid.',
            'nomor_urut.required' => 'Nomor urut SOP wajib diisi bila memilih mode manual.',
            'nomor_urut.integer' => 'Nomor urut SOP harus berupa bilangan bulat.',
            'nomor_urut.min' => 'Nomor urut SOP minimal 1.',
            'nomor_urut.max' => 'Nomor urut SOP maksimal 999.',
            'revisi_dasar.required' => 'Jumlah revisi sebelumnya wajib diisi.',
            'revisi_dasar.integer' => 'Jumlah revisi sebelumnya harus berupa bilangan bulat.',
            'revisi_dasar.min' => 'Jumlah revisi sebelumnya minimal 1.',
            'revisi_dasar.max' => 'Jumlah revisi sebelumnya maksimal 99.',
            'nomor_tahun.required' => 'Tahun pada nomor SOP wajib diisi.',
            'nomor_tahun.integer' => 'Tahun pada nomor SOP harus berupa angka tahun.',
            'nomor_tahun.min' => 'Tahun pada nomor SOP minimal 2000.',
            'nomor_tahun.max' => 'Tahun pada nomor SOP melebihi batas tahun yang diizinkan.',
            'nama_sop.required' => 'Nama SOP belum diisi.',
            'tgl_pembuatan.required' => 'Tanggal Pembuatan belum diisi.',
            'tgl_revisi.date' => 'Tanggal Revisi tidak valid.',
            'tgl_efektif.required' => 'Tanggal Efektif belum diisi.',
            'pengesah_jabatan.required' => 'Jabatan pengesah belum diisi.',
            'pengesah_nama.required' => 'Nama pejabat pengesah belum diisi.',
            'pengesah_nip.required' => 'NIP pejabat pengesah belum diisi.',

            'dasar_hukum.min' => 'Dasar hukum minimal memiliki 1 butir.',
            'dasar_hukum.*.required' => 'Butir dasar hukum tidak boleh kosong.',
        ];
    }

    public function getIsNumberLockedProperty(): bool
    {
        return $this->sop->status === 'final'
            || $this->sop->isRevising();
    }

    public function getIsTimUserProperty(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isTim();
    }

    public function getIsTeamLockedProperty(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isTim() && count($user->teamIds()) <= 1;
    }

    public function updatedKategori($value): void
    {
        if ($this->isNumberLocked) {
            $this->kategori = (string) ($this->sop->kategori ?: 'reguler');
            $this->addError('kategori', 'Terkunci karena nomor SOP sudah ditetapkan. Bila keliru, duplikat SOP lalu perbaiki.');

            return;
        }

        $user = Auth::user();
        $userTeamIds = ($user instanceof User && $user->isTim()) ? $user->teamIds() : [];

        if ($value === 'inovasi') {
            $this->team_id = null;
            $this->showEditCoverTim = false;
            if (! empty($userTeamIds) && ! in_array((int) $this->owner_team_id, $userTeamIds, true)) {
                $this->owner_team_id = (int) $userTeamIds[0];
            }
        } elseif ($value === 'reguler') {
            if (! empty($userTeamIds)) {
                if (! $this->team_id || ! in_array((int) $this->team_id, $userTeamIds, true)) {
                    $this->team_id = (int) ($this->owner_team_id && in_array((int) $this->owner_team_id, $userTeamIds, true)
                        ? $this->owner_team_id
                        : $userTeamIds[0]);
                }
                $this->owner_team_id = $this->team_id;
            }
            if ($this->team_id) {
                $teamIdInt = (int) $this->team_id;
                $team = Team::find($teamIdInt);
                if ($team) {
                    if (isset($this->customCoverTimByTeamId[$teamIdInt]) && trim($this->customCoverTimByTeamId[$teamIdInt]) !== '') {
                        $this->bagian_tim_kerja = $this->customCoverTimByTeamId[$teamIdInt];
                        $this->bagianTimKerjaEditedManually = true;
                    } else {
                        $this->bagian_tim_kerja = Cover::namaTimTampil($team->nama);
                        $this->bagianTimKerjaEditedManually = false;
                    }
                }
            }
        }
        $this->resetErrorBag(['kategori', 'team_id', 'nomor_urut']);
        $this->validateManualNomorUrutNotTaken();
        $this->dispatch('preview-updated');
    }

    public function updatedTeamId($value): void
    {
        if ($this->isNumberLocked) {
            $this->team_id = $this->sop->team_id ? (int) $this->sop->team_id : null;
            $this->addError('team_id', 'Terkunci karena nomor SOP sudah ditetapkan. Bila keliru, duplikat SOP lalu perbaiki.');

            return;
        }

        $user = Auth::user();
        if ($user instanceof User && $user->isTim()) {
            $userTeamIds = $user->teamIds();
            if ($this->isTeamLocked) {
                $primaryId = $userTeamIds[0] ?? null;
                $this->team_id = $this->kategori === 'inovasi' ? null : $primaryId;
                $this->owner_team_id = $primaryId;

                return;
            }

            if ($value && ! in_array((int) $value, $userTeamIds, true)) {
                $fallbackId = $userTeamIds[0] ?? null;
                $this->team_id = $this->kategori === 'inovasi' ? null : $fallbackId;
                $this->owner_team_id = $fallbackId;
                $this->addError('team_id', 'Anda hanya dapat memilih tim kerja yang terhubung dengan akun Anda.');

                return;
            }

            if ($this->kategori === 'reguler' && $value) {
                $this->owner_team_id = (int) $value;
            }
        }

        if ($this->kategori === 'reguler' && $value) {
            $teamIdInt = (int) $value;
            $team = Team::find($teamIdInt);
            if ($team) {
                if (isset($this->customCoverTimByTeamId[$teamIdInt]) && trim($this->customCoverTimByTeamId[$teamIdInt]) !== '') {
                    $this->bagian_tim_kerja = $this->customCoverTimByTeamId[$teamIdInt];
                    $this->bagianTimKerjaEditedManually = true;
                } else {
                    $this->bagian_tim_kerja = Cover::namaTimTampil($team->nama);
                    $this->bagianTimKerjaEditedManually = false;
                }
            }
        }
        $this->resetErrorBag(['team_id', 'bagian_tim_kerja', 'nomor_urut']);
        $this->validateManualNomorUrutNotTaken();
        $this->dispatch('preview-updated');
    }

    public function updatedBagianTimKerja($value): void
    {
        if ($this->kategori === 'reguler' && $this->team_id) {
            $teamIdInt = (int) $this->team_id;
            $team = Team::find($teamIdInt);
            $autoName = $team ? Cover::namaTimTampil($team->nama) : '';
            $trimmed = trim((string) $value);

            if ($trimmed !== '' && $trimmed !== $autoName) {
                $this->bagianTimKerjaEditedManually = true;
                $this->customCoverTimByTeamId[$teamIdInt] = (string) $value;
            } else {
                $this->bagianTimKerjaEditedManually = false;
                unset($this->customCoverTimByTeamId[$teamIdInt]);
            }
        }
        $this->resetErrorBag('bagian_tim_kerja');
        $this->dispatch('preview-updated');
    }

    public function toggleEditCoverTim(): void
    {
        $this->showEditCoverTim = ! $this->showEditCoverTim;
    }

    public function resetBagianTimKerjaOtomatis(): void
    {
        if ($this->kategori === 'reguler' && $this->team_id) {
            $teamIdInt = (int) $this->team_id;
            $team = Team::find($teamIdInt);
            if ($team) {
                $this->bagian_tim_kerja = Cover::namaTimTampil($team->nama);
                $this->bagianTimKerjaEditedManually = false;
                unset($this->customCoverTimByTeamId[$teamIdInt]);
            }
        }
        $this->resetErrorBag('bagian_tim_kerja');
        $this->dispatch('preview-updated');
    }

    public function selectPernahRevisi(string $value): void
    {
        if ($this->isNumberLocked) {
            $this->revisi_dasar = (int) ($this->sop->revisi_dasar ?? 0);
            $this->pernah_revisi = $this->revisi_dasar > 0 ? 'sudah' : 'belum';
            $this->addError('revisi_dasar', 'Terkunci karena nomor SOP sudah ditetapkan. Bila keliru, duplikat SOP lalu perbaiki.');

            return;
        }

        $this->pernah_revisi = $value === 'sudah' ? 'sudah' : 'belum';
        if ($this->pernah_revisi === 'belum') {
            $this->revisi_dasar = 0;
            $this->resetErrorBag('revisi_dasar');
        } elseif ((int) $this->revisi_dasar < 1) {
            $this->revisi_dasar = 1;
        }
        $this->dispatch('preview-updated');
    }

    public function updatedPernahRevisi($value): void
    {
        $this->selectPernahRevisi((string) $value);
    }

    public function incrementRevisiDasar(): void
    {
        if ($this->isNumberLocked) {
            $this->addError('revisi_dasar', 'Terkunci karena nomor SOP sudah ditetapkan. Bila keliru, duplikat SOP lalu perbaiki.');

            return;
        }

        $this->pernah_revisi = 'sudah';
        $current = (int) ($this->revisi_dasar ?: 1);
        $this->revisi_dasar = min(99, max(1, $current + 1));
        $this->resetErrorBag('revisi_dasar');
        $this->dispatch('preview-updated');
    }

    public function decrementRevisiDasar(): void
    {
        if ($this->isNumberLocked) {
            $this->addError('revisi_dasar', 'Terkunci karena nomor SOP sudah ditetapkan. Bila keliru, duplikat SOP lalu perbaiki.');

            return;
        }

        $this->pernah_revisi = 'sudah';
        $current = (int) ($this->revisi_dasar ?: 1);
        $this->revisi_dasar = max(1, $current - 1);
        $this->resetErrorBag('revisi_dasar');
        $this->dispatch('preview-updated');
    }

    public function updatedRevisiDasar($value): void
    {
        if ($this->isNumberLocked) {
            $this->revisi_dasar = (int) ($this->sop->revisi_dasar ?? 0);
            $this->pernah_revisi = $this->revisi_dasar > 0 ? 'sudah' : 'belum';
            $this->addError('revisi_dasar', 'Terkunci karena nomor SOP sudah ditetapkan. Bila keliru, duplikat SOP lalu perbaiki.');

            return;
        }

        if ($value !== '' && $value !== null && (int) $value !== 0) {
            $this->pernah_revisi = 'sudah';
        }
        $this->dispatch('preview-updated');
    }

    public function updatedTglPembuatan($value): void
    {
        if (! $this->isNumberLocked && ! $this->nomorTahunEditedManually) {
            $this->nomor_tahun = SopNumberService::resolveYearFromDate($value);
            $this->resetErrorBag('nomor_urut');
            $this->validateManualNomorUrutNotTaken();
        }
        $this->dispatch('preview-updated');
    }

    public function updatedNomorTahun($value): void
    {
        if ($this->isNumberLocked) {
            $this->nomor_tahun = $this->sop->nomor_tahun
                ? (int) $this->sop->nomor_tahun
                : SopNumberService::resolveYear($this->sop);
            $this->addError('nomor_tahun', 'Terkunci karena nomor SOP sudah ditetapkan. Bila keliru, duplikat SOP lalu perbaiki.');

            return;
        }

        $this->nomorTahunEditedManually = true;
        $this->resetErrorBag('nomor_urut');
        $this->validateManualNomorUrutNotTaken();
        $this->dispatch('preview-updated');
    }

    public function resetNomorTahunToDate(): void
    {
        if ($this->isNumberLocked) {
            return;
        }

        $this->nomorTahunEditedManually = false;
        $this->nomor_tahun = SopNumberService::resolveYearFromDate($this->tgl_pembuatan);
        $this->resetErrorBag('nomor_tahun');
        $this->validateManualNomorUrutNotTaken();
        $this->dispatch('preview-updated');
    }

    public function selectModeNomorUrut(string $mode): void
    {
        if ($this->isNumberLocked) {
            $this->mode_nomor_urut = $this->sop->nomor_urut !== null ? 'manual' : 'otomatis';
            $this->nomor_urut = $this->sop->nomor_urut !== null ? (int) $this->sop->nomor_urut : null;
            $this->addError('nomor_urut', 'Terkunci karena nomor SOP sudah ditetapkan. Bila keliru, duplikat SOP lalu perbaiki.');

            return;
        }

        $this->mode_nomor_urut = $mode === 'manual' ? 'manual' : 'otomatis';
        if ($this->mode_nomor_urut === 'otomatis') {
            $this->nomor_urut = null;
            $this->resetErrorBag('nomor_urut');
        } else {
            $this->validateManualNomorUrutNotTaken();
        }
        $this->dispatch('preview-updated');
    }

    public function updatedModeNomorUrut($value): void
    {
        $this->selectModeNomorUrut((string) $value);
    }

    public function updatedNomorUrut($value): void
    {
        if ($this->isNumberLocked) {
            $this->nomor_urut = $this->sop->nomor_urut !== null ? (int) $this->sop->nomor_urut : null;
            $this->addError('nomor_urut', 'Terkunci karena nomor SOP sudah ditetapkan. Bila keliru, duplikat SOP lalu perbaiki.');

            return;
        }

        if ($value !== '' && $value !== null) {
            $this->mode_nomor_urut = 'manual';
        }

        $this->resetErrorBag('nomor_urut');
        $this->validateManualNomorUrutNotTaken();
        $this->dispatch('preview-updated');
    }

    /**
     * @return array{tahun: int, kode: string}
     */
    protected function resolveDraftNumberTarget(): array
    {
        $tempSop = clone $this->sop;
        $tempSop->kategori = $this->kategori ?: 'reguler';
        $tempSop->team_id = $this->kategori === 'inovasi' ? null : ($this->team_id ? (int) $this->team_id : null);
        $tempSop->nomor_kode = null;
        $tempSop->unsetRelation('team');
        $tempSop->tgl_pembuatan = $this->tgl_pembuatan ?: null;
        $tempSop->nomor_tahun = ! empty($this->nomor_tahun)
            ? (int) $this->nomor_tahun
            : SopNumberService::resolveYearFromDate($this->tgl_pembuatan);

        return [
            'tahun' => SopNumberService::resolveYear($tempSop),
            'kode' => SopNumberService::resolveCodeForSop($tempSop, false),
        ];
    }

    protected function validateManualNomorUrutNotTaken(): bool
    {
        if ($this->isNumberLocked || $this->mode_nomor_urut !== 'manual') {
            return true;
        }

        if ($this->nomor_urut === '' || $this->nomor_urut === null || ! is_numeric($this->nomor_urut)) {
            return true;
        }

        $urut = (int) $this->nomor_urut;
        if ($urut < 1 || $urut > 999) {
            return true;
        }

        $target = $this->resolveDraftNumberTarget();
        $conflict = SopNumberService::findConflict(
            $target['tahun'],
            $target['kode'],
            $urut,
            $this->sop->exists ? $this->sop->id : null
        );

        if (! $conflict) {
            return true;
        }

        $urutStr = str_pad((string) $urut, 2, '0', STR_PAD_LEFT);
        $conflictName = trim((string) ($conflict->nama_sop ?: 'SOP lain'));
        $trashNote = $conflict->trashed() ? ' (di Kotak Sampah)' : '';
        $this->addError(
            'nomor_urut',
            "Nomor urut {$urutStr} ({$target['kode']}/{$target['tahun']}) sudah dipakai oleh \"{$conflictName}\"{$trashNote}."
        );

        return false;
    }

    public function mount(Sop $sop): void
    {
        $this->authorize('update', $sop);
        $this->sop = $sop;

        // Pastikan langkah dalam rentang 1 sampai 4
        if ($this->step > 4) {
            $this->step = 4;
        } elseif ($this->step < 1) {
            $this->step = 1;
        }

        // Data Langkah 1 (Cover)
        $this->kategori = (string) ($sop->kategori ?: 'reguler');
        $this->team_id = $sop->team_id ? (int) $sop->team_id : null;
        $this->owner_team_id = $sop->owner_team_id ? (int) $sop->owner_team_id : null;
        $mountUser = Auth::user();
        if ($mountUser instanceof User && $mountUser->isTim()) {
            $userTeamIds = $mountUser->teamIds();
            if (! empty($userTeamIds)) {
                if (! $this->owner_team_id || ! in_array((int) $this->owner_team_id, $userTeamIds, true)) {
                    $this->owner_team_id = (int) $userTeamIds[0];
                }
                if ($this->kategori === 'reguler' && (! $this->team_id || ! in_array((int) $this->team_id, $userTeamIds, true))) {
                    $this->team_id = (int) $this->owner_team_id;
                }
            }
        }
        $this->bagian_tim_kerja = (string) ($sop->bagian_tim_kerja ?? '');

        // Otomatis isi bagian_tim_kerja dari nama tim jika kategori reguler
        if ($this->kategori === 'reguler' && $this->team_id) {
            $team = Team::find($this->team_id);
            if ($team) {
                $autoName = Cover::namaTimTampil($team->nama);
                if (trim($this->bagian_tim_kerja) === '') {
                    $this->bagian_tim_kerja = $autoName;
                    $this->bagianTimKerjaEditedManually = false;
                } elseif (Cover::namaTimTampil($this->bagian_tim_kerja) !== $autoName) {
                    $this->bagianTimKerjaEditedManually = true;
                    $this->customCoverTimByTeamId[(int) $this->team_id] = $this->bagian_tim_kerja;
                } else {
                    $this->bagian_tim_kerja = $autoName;
                    $this->bagianTimKerjaEditedManually = false;
                }
            }
        }
        $this->nomor_sop = (string) ($sop->nomor_sop ?? '');
        $this->nomor_urut = $sop->nomor_urut !== null ? (int) $sop->nomor_urut : null;
        $this->mode_nomor_urut = $this->nomor_urut !== null ? 'manual' : 'otomatis';
        $this->revisi_dasar = (int) ($sop->revisi_dasar ?? 0);
        $this->pernah_revisi = $this->revisi_dasar > 0 ? 'sudah' : 'belum';
        $this->nama_sop = (string) ($sop->nama_sop ?? '');

        $this->tgl_pembuatan = $sop->tgl_pembuatan?->format('Y-m-d');
        $this->tgl_revisi = $sop->tgl_revisi?->format('Y-m-d');
        $this->tgl_efektif = $sop->tgl_efektif?->format('Y-m-d');

        $tglYear = SopNumberService::resolveYearFromDate($this->tgl_pembuatan);
        if ($this->isNumberLocked) {
            $this->nomor_tahun = ! empty($sop->nomor_tahun) ? (int) $sop->nomor_tahun : $tglYear;
            $this->nomorTahunEditedManually = false;
        } elseif (! empty($sop->nomor_tahun) && ! empty($this->tgl_pembuatan) && (int) $sop->nomor_tahun !== $tglYear) {
            $this->nomor_tahun = (int) $sop->nomor_tahun;
            $this->nomorTahunEditedManually = true;
        } else {
            $this->nomor_tahun = $tglYear;
            $this->nomorTahunEditedManually = false;
        }

        $this->pengesah_jabatan = (string) ($sop->pengesah_jabatan ?: 'Kepala BPS Kabupaten Bangka Barat');
        $this->pengesah_nama = (string) ($sop->pengesah_nama ?? '');
        $this->pengesah_nip = (string) ($sop->pengesah_nip ?? '');

        // Populate lists or defaults
        $defaultDasarHukum = [
            'Peraturan Presiden No. 86 Tahun 2007 tentang Badan Pusat Statistik',
            'Peraturan Kepala BPS No. 19 Tahun 2013 tentang Pedoman Penyusunan Standar Operasional Prosedur Administrasi Pemerintah di Lingkungan BPS',
            'Peraturan Kepala Badan Pusat Statistik Nomor 5 Tahun 2023 tentang Organisasi dan Tata Kerja Badan Pusat Statistik Provinsi dan Badan Pusat Statistik Kabupaten/Kota',
        ];

        $this->dasar_hukum = ! empty($sop->dasar_hukum) ? $this->cleanList($sop->dasar_hukum) : $defaultDasarHukum;
        $this->kualifikasi_pelaksana = $this->cleanList($sop->kualifikasi_pelaksana ?? []);
        $this->keterkaitan = $this->cleanList($sop->keterkaitan ?? []);
        $this->peralatan = $this->cleanList($sop->peralatan ?? []);
        $this->peringatan = $this->cleanList($sop->peringatan ?? []);
        $this->pencatatan_pendataan = $this->cleanList($sop->pencatatan_pendataan ?? []);

        // Data Langkah 2 (Pelaksana)
        $dbExecutors = $sop->executors()->orderBy('urutan')->get();
        if ($dbExecutors->isNotEmpty()) {
            $this->executors = $dbExecutors->map(fn ($e) => [
                'id' => $e->id,
                'nama' => $e->nama,
            ])->toArray();
        } else {
            $this->executors = [
                ['id' => null, 'nama' => ''],
            ];
        }

        // Data Langkah 3 (Aktivitas)
        $dbActivities = $sop->activities()->orderBy('urutan')->get();
        if ($dbActivities->isNotEmpty()) {
            $this->activities = $dbActivities->map(fn ($a) => [
                'id' => $a->id,
                'temp_id' => (string) $a->id,
                'uraian' => $a->uraian ?? '',
                'executor_id' => $a->executor_id,
                'shape' => in_array($a->shape, ['start', 'end', 'process', 'decision'], true) ? $a->shape : 'process',
                'next_activity_id' => $a->next_activity_id ? (string) $a->next_activity_id : null,
                'yes_activity_id' => $a->yes_activity_id ? (string) $a->yes_activity_id : null,
                'no_activity_id' => $a->no_activity_id ? (string) $a->no_activity_id : null,
                'yes_side' => $a->yes_side ?? null,
                'no_side' => $a->no_side ?? null,
                'input' => $a->input ?? '',
                'waktu' => $a->waktu ?? '',
                'output' => $a->output ?? '',
                'keterangan' => $a->keterangan ?? '',
            ])->toArray();
        } else {
            $firstExecId = $this->executors[0]['id'] ?? null;
            $this->activities = [
                [
                    'id' => null,
                    'temp_id' => 'act_init_1',
                    'uraian' => 'Mulai',
                    'executor_id' => $firstExecId,
                    'shape' => 'start',
                    'next_activity_id' => null,
                    'yes_activity_id' => null,
                    'no_activity_id' => null,
                    'yes_side' => null,
                    'no_side' => null,
                    'input' => '',
                    'waktu' => '',
                    'output' => '',
                    'keterangan' => '',
                ],
            ];
        }

        $this->savedAt = now()->format('H:i');
        $this->originalDataHash = $this->computeDataHash();
        $this->loadedLockVersion = (int) ($sop->lock_version ?: 1);
        $this->editorSessionId = (string) session()->getId();
        $this->acquireOrCheckEditingLock();
    }

    protected function currentEditingSessionId(): string
    {
        return $this->editorSessionId !== '' ? $this->editorSessionId : (string) session()->getId();
    }

    protected function acquireOrCheckEditingLock(): void
    {
        $fresh = Sop::withoutGlobalScopes()
            ->with('editingBy:id,name')
            ->find($this->sop->id);

        if (! $fresh) {
            return;
        }

        $userId = Auth::id();
        $sessionId = $this->currentEditingSessionId();
        $ttlCutoff = now()->subMinutes(5);
        $isExpired = $fresh->editing_at === null || $fresh->editing_at->lte($ttlCutoff);
        $isSameUser = $fresh->editing_by !== null && (int) $fresh->editing_by === (int) $userId;
        $isSameSession = $fresh->editing_session_id === null || $sessionId === '' || $fresh->editing_session_id === $sessionId;
        $isOwnedOrFree = $fresh->editing_by === null || ($isSameUser && $isSameSession);

        if ($isOwnedOrFree || $isExpired) {
            DB::table('sops')
                ->where('id', $this->sop->id)
                ->update([
                    'editing_by' => $userId,
                    'editing_session_id' => $sessionId !== '' ? $sessionId : null,
                    'editing_at' => now(),
                ]);

            $this->activeEditorName = null;
            $this->activeEditorMinutesAgo = null;

            return;
        }

        $editorName = $fresh->editingBy?->name ?? 'pengguna lain';
        $this->activeEditorName = $isSameUser ? "perangkat/sesi lain ({$editorName})" : $editorName;
        $this->activeEditorMinutesAgo = max(0, (int) $fresh->editing_at->diffInMinutes(now()));
    }

    public function refreshEditingLock(): void
    {
        $this->authorize('update', $this->sop);
        $this->acquireOrCheckEditingLock();
    }

    protected function releaseEditingLock(): void
    {
        $userId = Auth::id();
        if (! $userId) {
            return;
        }

        $sessionId = $this->currentEditingSessionId();

        DB::table('sops')
            ->where('id', $this->sop->id)
            ->where('editing_by', $userId)
            ->where(function ($query) use ($sessionId): void {
                $query->whereNull('editing_session_id');
                if ($sessionId !== '') {
                    $query->orWhere('editing_session_id', $sessionId);
                }
            })
            ->update([
                'editing_by' => null,
                'editing_session_id' => null,
                'editing_at' => null,
            ]);

        $this->activeEditorName = null;
        $this->activeEditorMinutesAgo = null;
    }

    protected function runWithOptimisticLock(callable $callback, bool $releaseLock = false): bool
    {
        $expectedVersion = $this->loadedLockVersion;
        $nextVersion = $expectedVersion + 1;
        $sessionId = $this->currentEditingSessionId();

        $committed = DB::transaction(function () use ($expectedVersion, $nextVersion, $releaseLock, $sessionId, $callback): bool {
            $affected = DB::table('sops')
                ->where('id', $this->sop->id)
                ->where('lock_version', $expectedVersion)
                ->update([
                    'lock_version' => $nextVersion,
                    'editing_by' => $releaseLock ? null : Auth::id(),
                    'editing_session_id' => $releaseLock ? null : ($sessionId !== '' ? $sessionId : null),
                    'editing_at' => $releaseLock ? null : now(),
                    'updated_at' => now(),
                ]);

            if ($affected === 0) {
                return false;
            }

            $this->sop->lock_version = $nextVersion;
            $callback();

            return true;
        }, 3);

        if ($committed) {
            $this->loadedLockVersion = $nextVersion;
            if ($releaseLock) {
                $this->activeEditorName = null;
                $this->activeEditorMinutesAgo = null;
            }

            return true;
        }

        $fresh = Sop::withoutGlobalScopes()
            ->with(['editingBy:id,name', 'user:id,name'])
            ->find($this->sop->id);

        $editorName = $fresh?->editingBy?->name;
        if (! $editorName && $fresh) {
            $editorName = $fresh->revisions()
                ->with('user:id,name')
                ->latest('id')
                ->first()?->user?->name;
        }
        $resolvedName = $editorName ?: ($fresh?->user?->name ?? 'pengguna lain');
        $this->lockConflictEditorName = ($fresh && (int) $fresh->editing_by === (int) Auth::id())
            ? "perangkat/sesi lain ({$resolvedName})"
            : $resolvedName;
        $this->showLockConflictModal = true;

        return false;
    }

    // ── METODE COVER (LANGKAH 1) ──────────────────────────────────────────

    protected function cleanList(array $list): array
    {
        return array_values(array_filter(
            array_map(fn ($item) => trim((string) $item), $list),
            fn ($item) => $item !== ''
        ));
    }

    public function addListItem(string $field): void
    {
        if (property_exists($this, $field) && is_array($this->$field)) {
            $this->{$field}[] = '';
        }
    }

    public function removeListItem(string $field, int $index): void
    {
        if (property_exists($this, $field) && is_array($this->$field)) {
            $minItems = ($field === 'dasar_hukum') ? 1 : 0;
            if (count($this->$field) > $minItems) {
                unset($this->{$field}[$index]);
                $this->$field = array_values($this->$field);
            }
        }

        // Set original data hash untuk dirty detection
        $this->originalDataHash = $this->computeDataHash();
    }

    public function saveDraft(bool $isAuto = false): bool
    {
        $this->authorize('update', $this->sop);

        $cleanedKualifikasi = $this->cleanList($this->kualifikasi_pelaksana);
        $cleanedKeterkaitan = $this->cleanList($this->keterkaitan);
        $cleanedPeralatan = $this->cleanList($this->peralatan);
        $cleanedPeringatan = $this->cleanList($this->peringatan);
        $cleanedPencatatan = $this->cleanList($this->pencatatan_pendataan);
        $cleanedDh = $this->cleanList($this->dasar_hukum);

        if (! $isAuto) {
            $this->kualifikasi_pelaksana = $cleanedKualifikasi;
            $this->keterkaitan = $cleanedKeterkaitan;
            $this->peralatan = $cleanedPeralatan;
            $this->peringatan = $cleanedPeringatan;
            $this->pencatatan_pendataan = $cleanedPencatatan;
            if (! empty($cleanedDh)) {
                $this->dasar_hukum = $cleanedDh;
            }
        }

        $updatePayload = [
            'bagian_tim_kerja' => $this->bagian_tim_kerja ?: null,
            'nama_sop' => $this->nama_sop ?: null,
            'tgl_pembuatan' => $this->tgl_pembuatan ?: null,
            'tgl_revisi' => $this->tgl_revisi ?: null,
            'tgl_efektif' => $this->tgl_efektif ?: null,
            'pengesah_jabatan' => $this->pengesah_jabatan ?: null,
            'pengesah_nama' => $this->pengesah_nama ?: null,
            'pengesah_nip' => $this->pengesah_nip ?: null,
            'dasar_hukum' => ! empty($cleanedDh) ? $cleanedDh : $this->dasar_hukum,
            'kualifikasi_pelaksana' => $cleanedKualifikasi,
            'keterkaitan' => $cleanedKeterkaitan,
            'peralatan' => $cleanedPeralatan,
            'peringatan' => $cleanedPeringatan,
            'pencatatan_pendataan' => $cleanedPencatatan,
        ];

        if (! $this->isNumberLocked) {
            $kategori = $this->kategori ?: 'reguler';
            $updatePayload['kategori'] = $kategori;

            $currentUser = Auth::user();
            if ($currentUser instanceof User && $currentUser->isTim()) {
                $userTeamIds = $currentUser->teamIds();
                $fallbackTeamId = $userTeamIds[0] ?? null;

                if ($kategori === 'inovasi') {
                    $resolvedOwner = ($this->owner_team_id && in_array((int) $this->owner_team_id, $userTeamIds, true))
                        ? (int) $this->owner_team_id
                        : $fallbackTeamId;
                    $this->team_id = null;
                    $this->owner_team_id = $resolvedOwner;
                    $updatePayload['team_id'] = null;
                    $updatePayload['owner_team_id'] = $resolvedOwner;
                } else {
                    $resolvedTeam = ($this->team_id && in_array((int) $this->team_id, $userTeamIds, true))
                        ? (int) $this->team_id
                        : $fallbackTeamId;
                    $this->team_id = $resolvedTeam;
                    $this->owner_team_id = $resolvedTeam;
                    $updatePayload['team_id'] = $resolvedTeam;
                    $updatePayload['owner_team_id'] = $resolvedTeam;
                }
            } else {
                $updatePayload['team_id'] = $kategori === 'inovasi' ? null : $this->team_id;
                $updatePayload['owner_team_id'] = $kategori === 'inovasi' ? $this->owner_team_id : $this->team_id;
            }

            $updatePayload['revisi_dasar'] = $this->pernah_revisi === 'sudah'
                ? max(1, min(99, (int) $this->revisi_dasar))
                : 0;
            $updatePayload['nomor_tahun'] = ($this->nomorTahunEditedManually && ! empty($this->nomor_tahun))
                ? (int) $this->nomor_tahun
                : (! empty($this->tgl_pembuatan) ? SopNumberService::resolveYearFromDate($this->tgl_pembuatan) : null);

            if ($this->mode_nomor_urut === 'manual') {
                if (is_numeric($this->nomor_urut) && (int) $this->nomor_urut >= 1 && (int) $this->nomor_urut <= 999) {
                    $this->resetErrorBag('nomor_urut');
                    if (! $this->validateManualNomorUrutNotTaken()) {
                        if (! $isAuto) {
                            return false;
                        }
                    } else {
                        $target = $this->resolveDraftNumberTarget();
                        $updatePayload['nomor_urut'] = (int) $this->nomor_urut;
                        $updatePayload['nomor_kode'] = $target['kode'];
                        $updatePayload['nomor_tahun'] = $target['tahun'];
                    }
                }
            } else {
                if ($this->sop->nomor_urut !== null) {
                    $updatePayload['nomor_sop'] = null;
                }
                $updatePayload['nomor_urut'] = null;
                $updatePayload['nomor_kode'] = null;
            }
        } elseif (! $this->isTeamLocked && ($this->kategori === 'inovasi' || $this->sop->isInovasi())) {
            $updatePayload['owner_team_id'] = $this->owner_team_id;
        }

        $saved = $this->runWithOptimisticLock(function () use ($updatePayload): void {
            $this->sop->update($updatePayload);
            SopNumberService::refreshNomorSop($this->sop);
        });

        if (! $saved) {
            return false;
        }

        $this->nomor_sop = (string) ($this->sop->nomor_sop ?? '');

        if ($this->step === 2) {
            if (! $this->saveExecutors(true)) {
                return false;
            }
        } elseif ($this->step === 3) {
            if (! $this->saveActivities($isAuto)) {
                return false;
            }
        }

        $this->savedAt = now()->format('H:i');
        $this->originalDataHash = $this->computeDataHash();
        $this->dispatch('draft-saved', time: $this->savedAt);

        if (! $isAuto) {
            $this->toastMessage = 'Draft berhasil disimpan.';
            $this->showSuccessToast = true;
            $this->dispatch('show-toast', message: $this->toastMessage);
        }

        return true;
    }

    // ── METODE PELAKSANA (LANGKAH 2) ──────────────────────────────────────

    public function addExecutor(?string $name = ''): void
    {
        if (count($this->executors) >= 12) {
            return;
        }

        $this->executors[] = [
            'id' => null,
            'nama' => $name ?: '',
        ];

        $this->dispatch('executor-added');
    }

    public function addExecutorFromChip(string $name): void
    {
        if (count($this->executors) >= 12) {
            return;
        }

        $cleanName = trim($name);
        if ($cleanName === '') {
            return;
        }

        // Cek duplikasi (case-insensitive)
        $existing = array_map(fn ($e) => strtolower(trim($e['nama'] ?? '')), $this->executors);
        if (in_array(strtolower($cleanName), $existing, true)) {
            return;
        }

        // Jika baris terakhir kosong, isi baris kosong tersebut
        $lastIdx = count($this->executors) - 1;
        if ($lastIdx >= 0 && trim($this->executors[$lastIdx]['nama'] ?? '') === '') {
            $this->executors[$lastIdx]['nama'] = $cleanName;

            return;
        }

        // Atau tambahkan baris baru
        $this->executors[] = [
            'id' => null,
            'nama' => $cleanName,
        ];

        $this->dispatch('executor-added');
    }

    public function removeExecutor(int $index): void
    {
        if (count($this->executors) <= 1) {
            return;
        }

        $executorId = $this->executors[$index]['id'] ?? null;
        if ($executorId && $this->sop->activities()->where('executor_id', $executorId)->exists()) {
            $this->confirmingDeleteExecutorIndex = $index;
            $this->confirmingDeleteExecutorName = $this->executors[$index]['nama'];

            return;
        }

        unset($this->executors[$index]);
        $this->executors = array_values($this->executors);
    }

    public function confirmDeleteExecutor(): void
    {
        $this->authorize('update', $this->sop);
        if ($this->confirmingDeleteExecutorIndex !== null) {
            unset($this->executors[$this->confirmingDeleteExecutorIndex]);
            $this->executors = array_values($this->executors);
            $this->confirmingDeleteExecutorIndex = null;
            $this->confirmingDeleteExecutorName = null;
        }
    }

    public function cancelDeleteExecutor(): void
    {
        $this->confirmingDeleteExecutorIndex = null;
        $this->confirmingDeleteExecutorName = null;
    }

    public function moveExecutorUp(int $index): void
    {
        if ($index > 0 && isset($this->executors[$index])) {
            $temp = $this->executors[$index - 1];
            $this->executors[$index - 1] = $this->executors[$index];
            $this->executors[$index] = $temp;
        }
    }

    public function moveExecutorDown(int $index): void
    {
        if ($index < count($this->executors) - 1 && isset($this->executors[$index])) {
            $temp = $this->executors[$index + 1];
            $this->executors[$index + 1] = $this->executors[$index];
            $this->executors[$index] = $temp;
        }
    }

    public function validateExecutors(): void
    {
        $this->resetErrorBag();

        if (empty($this->executors)) {
            $this->addError('executors', 'Minimal harus ada 1 pelaksana.');
            throw ValidationException::withMessages([
                'executors' => 'Minimal harus ada 1 pelaksana.',
            ]);
        }

        $seen = [];
        $hasError = false;

        foreach ($this->executors as $i => $exec) {
            $nama = trim($exec['nama'] ?? '');
            $rowNum = $i + 1;

            if ($nama === '') {
                $this->addError("executors.{$i}.nama", "Nama pelaksana nomor {$rowNum} belum diisi.");
                $hasError = true;

                continue;
            }

            if (mb_strlen($nama) > 40) {
                $this->addError("executors.{$i}.nama", "Nama pelaksana nomor {$rowNum} maksimal 40 karakter.");
                $hasError = true;

                continue;
            }

            $lower = strtolower($nama);
            if (isset($seen[$lower])) {
                $this->addError("executors.{$i}.nama", "Nama pelaksana '{$nama}' sudah dipakai.");
                $hasError = true;
            } else {
                $seen[$lower] = true;
            }
        }

        if ($hasError) {
            throw ValidationException::withMessages($this->getErrorBag()->toArray());
        }
    }

    public function saveExecutors(bool $isAuto = false): bool
    {
        $this->authorize('update', $this->sop);
        $saved = $this->runWithOptimisticLock(function (): void {
            $keepIds = [];

            foreach ($this->executors as $index => $exec) {
                $nama = trim($exec['nama'] ?? '');
                if ($nama === '') {
                    continue;
                }

                $urutan = $index + 1;
                $id = $exec['id'] ?? null;

                if ($id) {
                    $existing = SopExecutor::where('sop_id', $this->sop->id)->where('id', $id)->first();
                    if ($existing) {
                        $existing->update([
                            'nama' => $nama,
                            'urutan' => $urutan,
                        ]);
                        $keepIds[] = $existing->id;

                        continue;
                    }
                }

                $new = SopExecutor::create([
                    'sop_id' => $this->sop->id,
                    'nama' => $nama,
                    'urutan' => $urutan,
                ]);
                $keepIds[] = $new->id;
                $this->executors[$index]['id'] = $new->id;
            }

            // Hapus pelaksana yang dibuang
            SopExecutor::where('sop_id', $this->sop->id)
                ->whereNotIn('id', $keepIds)
                ->delete();
        });

        if (! $saved) {
            return false;
        }

        $this->savedAt = now()->format('H:i');
        $this->originalDataHash = $this->computeDataHash();
        $this->dispatch('draft-saved', time: $this->savedAt);

        if (! $isAuto) {
            $this->toastMessage = 'Draft pelaksana berhasil disimpan.';
            $this->showSuccessToast = true;
            $this->dispatch('show-toast', message: $this->toastMessage);
        }

        return true;
    }

    // ── METODE AKTIVITAS (LANGKAH 3) ──────────────────────────────────────

    public function addActivity(?int $afterIndex = null): void
    {
        $newTempId = 'temp_'.uniqid();
        $firstExecutorId = $this->executors[0]['id'] ?? null;

        $newActivity = [
            'id' => null,
            'temp_id' => $newTempId,
            'uraian' => '',
            'executor_id' => $firstExecutorId,
            'shape' => 'process',
            'next_activity_id' => null,
            'yes_activity_id' => null,
            'no_activity_id' => null,
            'yes_side' => null,
            'no_side' => null,
            'input' => '',
            'waktu' => '',
            'output' => '',
            'keterangan' => '',
        ];

        if ($afterIndex !== null && isset($this->activities[$afterIndex])) {
            $insertedIndex = $afterIndex + 1;
            array_splice($this->activities, $insertedIndex, 0, [$newActivity]);
            $this->openCardIndex = $insertedIndex;
        } else {
            $this->activities[] = $newActivity;
            $insertedIndex = count($this->activities) - 1;
            $this->openCardIndex = $insertedIndex;
        }

        $prevIndex = $insertedIndex - 1;
        if (
            $prevIndex >= 0
            && ($this->activities[$prevIndex]['shape'] ?? '') === 'decision'
            && empty($this->activities[$prevIndex]['yes_activity_id'])
        ) {
            $this->activities[$prevIndex]['yes_activity_id'] = $newTempId;
            $this->resetErrorBag("activities.{$prevIndex}.yes_activity_id");
            $this->toastMessage = 'Cabang YA aktivitas No. '.($prevIndex + 1).' otomatis diarahkan ke No. '.($insertedIndex + 1).'.';
            $this->showSuccessToast = true;
            $this->dispatch('show-toast', message: $this->toastMessage);
        }

        $this->dispatch('preview-updated');
    }

    public function addActivityAndLinkBranch(int $sourceIndex, string $branch = 'yes'): void
    {
        $this->authorize('update', $this->sop);

        if (! isset($this->activities[$sourceIndex])) {
            return;
        }

        $branch = in_array($branch, ['yes', 'no'], true) ? $branch : 'yes';
        $newTempId = 'temp_'.uniqid();
        $defaultExecutorId = $this->activities[$sourceIndex]['executor_id'] ?? ($this->executors[0]['id'] ?? null);

        $newActivity = [
            'id' => null,
            'temp_id' => $newTempId,
            'uraian' => '',
            'executor_id' => $defaultExecutorId,
            'shape' => 'process',
            'next_activity_id' => null,
            'yes_activity_id' => null,
            'no_activity_id' => null,
            'yes_side' => null,
            'no_side' => null,
            'input' => '',
            'waktu' => '',
            'output' => '',
            'keterangan' => '',
        ];

        $insertedIndex = $sourceIndex + 1;
        array_splice($this->activities, $insertedIndex, 0, [$newActivity]);

        $field = $branch === 'no' ? 'no_activity_id' : 'yes_activity_id';
        $this->activities[$sourceIndex][$field] = $newTempId;
        $this->resetErrorBag("activities.{$sourceIndex}.{$field}");

        $this->openCardIndex = $insertedIndex;
        $branchLabel = $branch === 'no' ? 'TIDAK' : 'YA';
        $this->toastMessage = 'Aktivitas No. '.($insertedIndex + 1)." dibuat & dihubungkan ke cabang {$branchLabel} No. ".($sourceIndex + 1).'.';
        $this->showSuccessToast = true;
        $this->dispatch('show-toast', message: $this->toastMessage);
        $this->dispatch('preview-updated');
    }

    public function updatedActivities(mixed $value, ?string $key = null): void
    {
        if ($key !== null && preg_match('/^(\d+)\.shape$/', $key, $matches) === 1 && $value === 'decision') {
            $index = (int) $matches[1];

            if (
                isset($this->activities[$index])
                && empty($this->activities[$index]['yes_activity_id'])
                && isset($this->activities[$index + 1])
            ) {
                $nextTarget = $this->activities[$index + 1]['id'] ?? $this->activities[$index + 1]['temp_id'] ?? null;

                if ($nextTarget !== null && (string) $nextTarget !== (string) ($this->activities[$index]['no_activity_id'] ?? '')) {
                    $this->activities[$index]['yes_activity_id'] = (string) $nextTarget;
                    $this->resetErrorBag("activities.{$index}.yes_activity_id");
                }
            }
        }
    }

    public function duplicateActivity(int $index): void
    {
        if (! isset($this->activities[$index])) {
            return;
        }

        $copy = $this->activities[$index];
        $copy['id'] = null;
        $copy['temp_id'] = 'temp_'.uniqid();

        foreach (['input', 'waktu', 'output', 'keterangan'] as $mbKey) {
            if (! isset($copy[$mbKey]) || $copy[$mbKey] === null || trim((string) $copy[$mbKey]) === '-') {
                $copy[$mbKey] = '';
            }
        }

        array_splice($this->activities, $index + 1, 0, [$copy]);
        $this->openCardIndex = $index + 1;
        $this->dispatch('preview-updated');
    }

    public function confirmDeleteActivity(int $index): void
    {
        $this->confirmingDeleteActivityIndex = $index;
    }

    public function cancelDeleteActivity(): void
    {
        $this->confirmingDeleteActivityIndex = null;
    }

    public function deleteActivity(): void
    {
        $this->authorize('update', $this->sop);
        if ($this->confirmingDeleteActivityIndex === null || ! isset($this->activities[$this->confirmingDeleteActivityIndex])) {
            return;
        }

        $delTarget = $this->activities[$this->confirmingDeleteActivityIndex];
        $delId = (string) ($delTarget['id'] ?? '');
        $delTemp = (string) ($delTarget['temp_id'] ?? '');

        // Hapus elemen
        array_splice($this->activities, $this->confirmingDeleteActivityIndex, 1);
        $this->confirmingDeleteActivityIndex = null;

        // Reset referensi yang mengarah ke aktivitas yang dihapus
        $referenceReset = false;
        foreach ($this->activities as $i => &$act) {
            $chk = function (&$field) use ($delId, $delTemp, &$referenceReset) {
                if ($field !== null && ($field === $delId || $field === $delTemp)) {
                    $field = null;
                    $referenceReset = true;
                }
            };
            $chk($act['next_activity_id']);
            $chk($act['yes_activity_id']);
            $chk($act['no_activity_id']);
        }
        unset($act);

        if ($referenceReset) {
            $this->activityReferenceWarning = 'Aktivitas telah dihapus. Referensi alur yang mengarah ke nomor ini telah diatur ulang ke otomatis.';
        }

        $this->dispatch('preview-updated');
    }

    public function moveActivityUp(int $index): void
    {
        if ($index > 0 && isset($this->activities[$index])) {
            $temp = $this->activities[$index - 1];
            $this->activities[$index - 1] = $this->activities[$index];
            $this->activities[$index] = $temp;
            if ($this->openCardIndex === $index) {
                $this->openCardIndex = $index - 1;
            } elseif ($this->openCardIndex === $index - 1) {
                $this->openCardIndex = $index;
            }
            $this->dispatch('preview-updated');
        }
    }

    public function moveActivityDown(int $index): void
    {
        if ($index < count($this->activities) - 1 && isset($this->activities[$index])) {
            $temp = $this->activities[$index + 1];
            $this->activities[$index + 1] = $this->activities[$index];
            $this->activities[$index] = $temp;
            if ($this->openCardIndex === $index) {
                $this->openCardIndex = $index + 1;
            } elseif ($this->openCardIndex === $index + 1) {
                $this->openCardIndex = $index;
            }
            $this->dispatch('preview-updated');
        }
    }

    public function getCanFillSampleActivitiesProperty(): bool
    {
        if (empty($this->activities)) {
            return true;
        }

        if (count($this->activities) === 1) {
            $first = $this->activities[0];

            return empty(trim($first['uraian'] ?? ''));
        }

        return false;
    }

    public function fillSampleActivities(): void
    {
        $this->authorize('update', $this->sop);
        $firstExec = $this->executors[0]['id'] ?? $this->executors[0]['temp_id'] ?? null;
        $secondExec = $this->executors[1]['id'] ?? $this->executors[1]['temp_id'] ?? $firstExec;

        $t1 = 'temp_'.uniqid('act_');
        $t2 = 'temp_'.uniqid('act_');
        $t3 = 'temp_'.uniqid('act_');

        $this->activities = [
            [
                'id' => null,
                'temp_id' => $t1,
                'uraian' => 'Pengusul mengajukan formulir permohonan dan kelengkapan dokumen pendukung',
                'executor_id' => $firstExec,
                'shape' => 'start',
                'next_activity_id' => $t2,
                'yes_activity_id' => null,
                'no_activity_id' => null,
                'input' => 'Formulir permohonan',
                'waktu' => '15 menit',
                'output' => 'Berkas permohonan masuk',
                'keterangan' => '',
            ],
            [
                'id' => null,
                'temp_id' => $t2,
                'uraian' => 'Petugas memverifikasi kelengkapan berkas dan mencatat agenda penerimaan',
                'executor_id' => $secondExec,
                'shape' => 'process',
                'next_activity_id' => $t3,
                'yes_activity_id' => null,
                'no_activity_id' => null,
                'input' => 'Berkas permohonan masuk',
                'waktu' => '30 menit',
                'output' => 'Tanda terima berkas terverifikasi',
                'keterangan' => '',
            ],
            [
                'id' => null,
                'temp_id' => $t3,
                'uraian' => 'Pejabat menandatangani persetujuan dan mengarsipkan dokumen resmi',
                'executor_id' => $firstExec,
                'shape' => 'end',
                'next_activity_id' => null,
                'yes_activity_id' => null,
                'no_activity_id' => null,
                'input' => 'Tanda terima berkas terverifikasi',
                'waktu' => '15 menit',
                'output' => 'Dokumen persetujuan resmi',
                'keterangan' => '',
            ],
        ];

        $this->openCardIndex = 0;
        $this->saveActivities(true);
        $this->dispatch('preview-updated');

        $this->toastMessage = '3 contoh aktivitas SOP berhasil disisipkan.';
        $this->showSuccessToast = true;
        $this->dispatch('show-toast', message: $this->toastMessage);
    }

    public function toggleCard(int $index): void
    {
        $this->openCardIndex = ($this->openCardIndex === $index) ? null : $index;
    }

    public function validateActivities(): void
    {
        $this->resetErrorBag();

        if (empty($this->activities)) {
            $this->addError('activities', 'Minimal harus ada 1 aktivitas.');
            throw ValidationException::withMessages(['activities' => 'Minimal harus ada 1 aktivitas.']);
        }

        $startCount = 0;
        $endCount = 0;
        foreach ($this->activities as $act) {
            $sh = $act['shape'] ?? 'process';
            if ($sh === 'start') {
                $startCount++;
            }
            if ($sh === 'end') {
                $endCount++;
            }
        }

        if ($startCount !== 1) {
            if ($startCount === 0) {
                $this->addError('activities', 'Harus ada tepat 1 aktivitas Mulai (saat ini belum ada).');
            } else {
                $this->addError('activities', "Hanya boleh ada 1 aktivitas Mulai (saat ini terdapat {$startCount} aktivitas Mulai).");
            }
        }

        if ($endCount < 1) {
            $this->addError('activities', 'Harus ada minimal 1 aktivitas Selesai (saat ini belum ada).');
        }

        foreach ($this->activities as $i => $act) {
            $rowNum = $i + 1;

            if (trim($act['uraian'] ?? '') === '') {
                $this->addError("activities.{$i}.uraian", "Aktivitas no. {$rowNum}: uraian aktivitas belum diisi.");
            }

            if (empty($act['executor_id'])) {
                $this->addError("activities.{$i}.executor_id", "Aktivitas no. {$rowNum}: pelaksana belum dipilih.");
            }

            if (($act['shape'] ?? '') === 'decision') {
                $yes = $act['yes_activity_id'] ?? null;
                $no = $act['no_activity_id'] ?? null;

                if ($yes === null || $yes === '') {
                    $this->addError("activities.{$i}.yes_activity_id", "Aktivitas no. {$rowNum}: tujuan cabang 'Jika YA' belum dipilih.");
                }

                if ($no === null || $no === '') {
                    $this->addError("activities.{$i}.no_activity_id", "Aktivitas no. {$rowNum}: tujuan cabang 'Jika TIDAK' belum dipilih.");
                }

                if ($yes !== null && $no !== null && $yes !== '' && $no !== '' && $yes === $no) {
                    $this->addError("activities.{$i}.no_activity_id", "Aktivitas no. {$rowNum}: tujuan cabang YA dan TIDAK harus berbeda.");
                }

                $yesSide = ! empty($act['yes_side']) ? $act['yes_side'] : null;
                $noSide = ! empty($act['no_side']) ? $act['no_side'] : null;
                if ($yesSide !== null && $noSide !== null && $yesSide === $noSide) {
                    $this->addError("activities.{$i}.no_side", 'Posisi garis Ya dan Tidak tidak boleh sama');
                }
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            throw ValidationException::withMessages($this->getErrorBag()->toArray());
        }
    }

    public function computeActivityWarnings(): array
    {
        $warnings = [];
        if (empty($this->activities)) {
            return $warnings;
        }

        // 1. Cek apakah baris 1 adalah Mulai
        if (($this->activities[0]['shape'] ?? '') !== 'start') {
            $warnings[] = 'Aktivitas nomor 1 disarankan berupa Mulai.';
        }

        // Build mapping
        $map = [];
        $startIndices = [];
        $endIndices = [];
        foreach ($this->activities as $idx => $act) {
            $key1 = (string) ($act['id'] ?? '');
            $key2 = (string) ($act['temp_id'] ?? '');
            if ($key1 !== '') {
                $map[$key1] = $idx;
            }
            if ($key2 !== '') {
                $map[$key2] = $idx;
            }

            if (($act['shape'] ?? '') === 'start') {
                $startIndices[] = $idx;
            } elseif (($act['shape'] ?? '') === 'end') {
                $endIndices[] = $idx;
            }
        }

        // BFS reachability from all start nodes
        if (! empty($startIndices)) {
            $visited = [];
            $queue = $startIndices;
            foreach ($startIndices as $sIdx) {
                $visited[$sIdx] = true;
            }

            while (! empty($queue)) {
                $curr = array_shift($queue);
                $act = $this->activities[$curr] ?? null;
                if (! $act) {
                    continue;
                }

                $shape = $act['shape'] ?? 'process';
                if ($shape === 'end') {
                    continue;
                }

                $nextTargets = [];
                if ($shape === 'decision') {
                    $yesId = (string) ($act['yes_activity_id'] ?? '');
                    $noId = (string) ($act['no_activity_id'] ?? '');
                    if ($yesId !== '' && isset($map[$yesId])) {
                        $nextTargets[] = $map[$yesId];
                    } elseif ($curr + 1 < count($this->activities)) {
                        $nextTargets[] = $curr + 1;
                    }

                    if ($noId !== '' && isset($map[$noId])) {
                        $nextTargets[] = $map[$noId];
                    }
                } else {
                    $nextId = (string) ($act['next_activity_id'] ?? '');
                    if ($nextId !== '' && isset($map[$nextId])) {
                        $nextTargets[] = $map[$nextId];
                    } elseif ($curr + 1 < count($this->activities)) {
                        $nextTargets[] = $curr + 1;
                    }
                }

                foreach ($nextTargets as $tIdx) {
                    if (! isset($visited[$tIdx])) {
                        $visited[$tIdx] = true;
                        $queue[] = $tIdx;
                    }
                }
            }

            // Flag unreached activities
            foreach ($this->activities as $idx => $act) {
                if (! isset($visited[$idx]) && ($act['shape'] ?? '') !== 'start') {
                    $no = $idx + 1;
                    $warnings[] = "Aktivitas no. {$no} tidak memiliki panah masuk (tidak dapat dijangkau dari Mulai).";
                }
            }

            // Flag unreachable end
            $endReached = false;
            foreach ($endIndices as $eIdx) {
                if (isset($visited[$eIdx])) {
                    $endReached = true;
                    break;
                }
            }
            if (! empty($endIndices) && ! $endReached) {
                $warnings[] = 'Aktivitas Selesai tidak dapat dicapai dari Mulai.';
            }
        }

        return $warnings;
    }

    public function saveActivities(bool $isAuto = false): bool
    {
        $this->authorize('update', $this->sop);
        $saved = $this->runWithOptimisticLock(function (): void {
            $keepIds = [];
            $tempIdToDbId = [];

            // Pass 1: Simpan / update record dasar
            foreach ($this->activities as $index => $act) {
                $urutan = $index + 1;
                $id = $act['id'] ?? null;
                $tempId = (string) ($act['temp_id'] ?? $id);

                $cleanMutuBaku = function (?string $val): ?string {
                    if ($val === null) {
                        return null;
                    }
                    $trimmed = trim($val);

                    return $trimmed === '' ? null : $trimmed;
                };

                $shape = in_array($act['shape'] ?? '', ['start', 'end', 'process', 'decision'], true) ? $act['shape'] : 'process';
                $allowedSides = ['bawah', 'kiri', 'kanan'];
                $yesSide = ($shape === 'decision' && in_array($act['yes_side'] ?? '', $allowedSides, true)) ? $act['yes_side'] : null;
                $noSide = ($shape === 'decision' && in_array($act['no_side'] ?? '', $allowedSides, true)) ? $act['no_side'] : null;
                if ($yesSide !== null && $noSide !== null && $yesSide === $noSide) {
                    $noSide = null;
                }

                $data = [
                    'sop_id' => $this->sop->id,
                    'urutan' => $urutan,
                    'uraian' => $act['uraian'] ?? '',
                    'executor_id' => $act['executor_id'] ?: null,
                    'shape' => $shape,
                    'yes_side' => $yesSide,
                    'no_side' => $noSide,
                    'input' => $cleanMutuBaku($act['input'] ?? null),
                    'waktu' => $cleanMutuBaku($act['waktu'] ?? null),
                    'output' => $cleanMutuBaku($act['output'] ?? null),
                    'keterangan' => $cleanMutuBaku($act['keterangan'] ?? null),
                ];

                if ($id) {
                    $existing = SopActivity::where('sop_id', $this->sop->id)->where('id', $id)->first();
                    if ($existing) {
                        $existing->update($data);
                        $keepIds[] = $existing->id;
                        $tempIdToDbId[$tempId] = $existing->id;
                        $tempIdToDbId[(string) $existing->id] = $existing->id;

                        continue;
                    }
                }

                $new = SopActivity::create($data);
                $keepIds[] = $new->id;
                $tempIdToDbId[$tempId] = $new->id;
                $tempIdToDbId[(string) $new->id] = $new->id;
                $this->activities[$index]['id'] = $new->id;
            }

            // Hapus aktivitas yang dihilangkan
            SopActivity::where('sop_id', $this->sop->id)
                ->whereNotIn('id', $keepIds)
                ->delete();

            // Pass 2: Hubungkan target foreign key
            foreach ($this->activities as $index => $act) {
                $actId = $this->activities[$index]['id'] ?? null;
                if (! $actId) {
                    continue;
                }

                $resolveTarget = function ($targetId) use ($tempIdToDbId) {
                    if ($targetId === null || $targetId === '') {
                        return null;
                    }
                    $str = (string) $targetId;

                    return $tempIdToDbId[$str] ?? (is_numeric($targetId) ? (int) $targetId : null);
                };

                $shape = $act['shape'] ?? 'process';
                $next = ($shape !== 'end' && $shape !== 'decision') ? $resolveTarget($act['next_activity_id'] ?? null) : null;
                $yes = ($shape === 'decision') ? $resolveTarget($act['yes_activity_id'] ?? null) : null;
                $no = ($shape === 'decision') ? $resolveTarget($act['no_activity_id'] ?? null) : null;

                SopActivity::where('id', $actId)->update([
                    'next_activity_id' => $next,
                    'yes_activity_id' => $yes,
                    'no_activity_id' => $no,
                ]);
            }
        });

        if (! $saved) {
            return false;
        }

        $this->savedAt = now()->format('H:i');
        $this->originalDataHash = $this->computeDataHash();
        $this->dispatch('draft-saved', time: $this->savedAt);

        if (! $isAuto) {
            $this->toastMessage = 'Draft aktivitas berhasil disimpan.';
            $this->showSuccessToast = true;
            $this->dispatch('show-toast', message: $this->toastMessage);
        }

        return true;
    }

    // ── KELENGKAPAN & VALIDASI LANGKAH 4 ──────────────────────────────────

    public function getCoverIssues(): array
    {
        $issues = [];
        if ($this->kategori === 'reguler') {
            if (empty($this->team_id)) {
                $issues[] = 'Tim belum dipilih.';
            } elseif (trim($this->bagian_tim_kerja) === '') {
                $issues[] = 'Tim Kerja belum diisi.';
            }
        } else {
            if (trim($this->bagian_tim_kerja) === '') {
                $issues[] = 'Tim Kerja belum diisi.';
            }
        }
        if (trim($this->nama_sop) === '') {
            $issues[] = 'Nama SOP belum diisi.';
        }
        if (empty($this->tgl_pembuatan)) {
            $issues[] = 'Tanggal Pembuatan belum diisi.';
        }
        if (empty($this->tgl_efektif)) {
            $issues[] = 'Tanggal Efektif belum diisi.';
        }
        if ($this->pernah_revisi === 'sudah' && (! is_numeric($this->revisi_dasar) || (int) $this->revisi_dasar < 1 || (int) $this->revisi_dasar > 99)) {
            $issues[] = 'Jumlah revisi sebelumnya harus bilangan bulat antara 1 sampai 99.';
        }
        if (! $this->isNumberLocked && $this->mode_nomor_urut === 'manual') {
            if ($this->nomor_urut === '' || $this->nomor_urut === null || ! is_numeric($this->nomor_urut) || (int) $this->nomor_urut < 1 || (int) $this->nomor_urut > 999) {
                $issues[] = 'Nomor urut SOP manual harus diisi antara 1 sampai 999.';
            } else {
                $target = $this->resolveDraftNumberTarget();
                $conflict = SopNumberService::findConflict(
                    $target['tahun'],
                    $target['kode'],
                    (int) $this->nomor_urut,
                    $this->sop->exists ? $this->sop->id : null
                );
                if ($conflict) {
                    $urutStr = str_pad((string) ((int) $this->nomor_urut), 2, '0', STR_PAD_LEFT);
                    $issues[] = "Nomor urut {$urutStr} ({$target['kode']}/{$target['tahun']}) sudah dipakai oleh SOP lain.";
                }
            }
        }
        if (trim($this->pengesah_jabatan) === '') {
            $issues[] = 'Jabatan pengesah belum diisi.';
        }
        if (trim($this->pengesah_nama) === '') {
            $issues[] = 'Nama pejabat pengesah belum diisi.';
        }
        if (trim($this->pengesah_nip) === '') {
            $issues[] = 'NIP pejabat pengesah belum diisi.';
        }

        $checkList = function ($arr, $label) use (&$issues) {
            $filtered = array_filter($arr, fn ($x) => trim((string) $x) !== '');
            if (empty($filtered)) {
                $issues[] = "{$label} minimal memiliki 1 butir isian.";
            }
        };

        $checkList($this->dasar_hukum, 'Dasar Hukum');

        return $issues;
    }

    /**
     * Mengambil daftar cover opsional yang masih kosong (tidak ada butir terisi setelah trim).
     *
     * @return array<string, string> Key nama property => Label bagian
     */
    public function getEmptyOptionalCoverLists(): array
    {
        $definitions = [
            'kualifikasi_pelaksana' => 'Kualifikasi Pelaksana',
            'keterkaitan' => 'Keterkaitan',
            'peralatan' => 'Peralatan / Perlengkapan',
            'peringatan' => 'Peringatan',
            'pencatatan_pendataan' => 'Pencatatan dan Pendataan',
        ];

        $empty = [];
        foreach ($definitions as $key => $label) {
            $items = $this->{$key} ?? [];
            $hasFilled = false;
            foreach ($items as $item) {
                if (trim((string) $item) !== '') {
                    $hasFilled = true;
                    break;
                }
            }
            if (! $hasFilled) {
                $empty[$key] = $label;
            }
        }

        return $empty;
    }

    public function getExecutorIssues(): array
    {
        $issues = [];
        $validExecs = array_filter($this->executors, fn ($e) => trim($e['nama'] ?? '') !== '');
        if (empty($validExecs)) {
            $issues[] = 'Minimal harus ada 1 pelaksana.';

            return $issues;
        }

        $seen = [];
        foreach ($this->executors as $i => $exec) {
            $nama = trim($exec['nama'] ?? '');
            $no = $i + 1;
            if ($nama === '') {
                $issues[] = "Nama pelaksana no. {$no} belum diisi.";

                continue;
            }
            if (mb_strlen($nama) > 40) {
                $issues[] = "Nama pelaksana no. {$no} maksimal 40 karakter.";

                continue;
            }
            $lower = strtolower($nama);
            if (isset($seen[$lower])) {
                $issues[] = "Nama pelaksana '{$nama}' duplikat.";
            } else {
                $seen[$lower] = true;
            }
        }

        return $issues;
    }

    public function getActivityIssues(): array
    {
        $issues = [];
        if (empty($this->activities)) {
            $issues[] = 'Minimal harus ada 1 aktivitas.';

            return $issues;
        }

        $startCount = 0;
        $endCount = 0;
        foreach ($this->activities as $act) {
            $sh = $act['shape'] ?? 'process';
            if ($sh === 'start') {
                $startCount++;
            }
            if ($sh === 'end') {
                $endCount++;
            }
        }

        if ($startCount !== 1) {
            if ($startCount === 0) {
                $issues[] = 'Harus ada tepat 1 aktivitas Mulai (saat ini belum ada).';
            } else {
                $issues[] = "Hanya boleh ada 1 aktivitas Mulai (saat ini terdapat {$startCount}).";
            }
        }

        if ($endCount < 1) {
            $issues[] = 'Harus ada minimal 1 aktivitas Selesai (saat ini belum ada).';
        }

        foreach ($this->activities as $i => $act) {
            $no = $i + 1;
            if (trim($act['uraian'] ?? '') === '') {
                $issues[] = "Aktivitas no. {$no}: uraian belum diisi.";
            }
            if (empty($act['executor_id'])) {
                $issues[] = "Aktivitas no. {$no}: pelaksana belum dipilih.";
            }
            if (($act['shape'] ?? '') === 'decision') {
                $yes = $act['yes_activity_id'] ?? null;
                $noBranch = $act['no_activity_id'] ?? null;
                if ($yes === null || $yes === '') {
                    $issues[] = "Aktivitas no. {$no}: cabang 'Jika YA' belum dipilih.";
                }
                if ($noBranch === null || $noBranch === '') {
                    $issues[] = "Aktivitas no. {$no}: cabang 'Jika TIDAK' belum dipilih.";
                }
                if ($yes !== null && $noBranch !== null && $yes !== '' && $noBranch !== '' && $yes === $noBranch) {
                    $issues[] = "Aktivitas no. {$no}: cabang YA dan TIDAK harus berbeda.";
                }
                $yesSide = ! empty($act['yes_side']) ? $act['yes_side'] : null;
                $noSide = ! empty($act['no_side']) ? $act['no_side'] : null;
                if ($yesSide !== null && $noSide !== null && $yesSide === $noSide) {
                    $issues[] = "Aktivitas no. {$no}: Posisi garis Ya dan Tidak tidak boleh sama";
                }
            }
        }

        return $issues;
    }

    public function getIsAllValidProperty(): bool
    {
        return empty($this->getCoverIssues()) && empty($this->getExecutorIssues()) && empty($this->getActivityIssues());
    }

    // ── NAVIGASI WIZARD ───────────────────────────────────────────────────

    public function goToStep(int $targetStep): void
    {
        if ($targetStep === $this->step) {
            return;
        }

        // Simpan data langkah saat ini sebelum berpindah
        if ($this->step === 1) {
            if (! $this->saveDraft(true)) {
                return;
            }
        } elseif ($this->step === 2) {
            if (! $this->saveExecutors(true)) {
                return;
            }
        } elseif ($this->step === 3) {
            if (! $this->saveActivities(true)) {
                return;
            }
        }

        if ($targetStep === 1) {
            $this->step = 1;
            $this->resetErrorBag();
            $this->dispatch('preview-updated');

            return;
        }

        if ($targetStep === 2) {
            if ($this->step === 1) {
                $this->validate();
            }
            $this->step = 2;
            $this->resetErrorBag();
            $this->dispatch('preview-updated');

            return;
        }

        if ($targetStep === 3) {
            if ($this->step === 1) {
                $this->validate();
            } elseif ($this->step === 2) {
                $this->validateExecutors();
            }
            $this->step = 3;
            $this->resetErrorBag();
            $this->dispatch('preview-updated');

            return;
        }

        if ($targetStep === 4) {
            $this->validate();
            $this->validateExecutors();
            $this->validateActivities();
            $this->step = 4;
            $this->resetErrorBag();
            $this->dispatch('preview-updated');

            return;
        }
    }

    public function lanjut(): void
    {
        $this->authorize('update', $this->sop);
        $this->validate();

        if ($this->step === 1) {
            $emptyLists = $this->getEmptyOptionalCoverLists();
            $sopKey = (string) ($this->sop->id ?? 'new');
            $isSkipped = ! empty($this->skipEmptyCoverPrompt[$sopKey]) || session()->get('skip_empty_cover_'.$sopKey, false);

            if (! empty($emptyLists) && ! $isSkipped) {
                $this->showEmptyCoverModal = true;
                $this->dispatch('open-modal', 'confirm-empty-cover');

                return;
            }

            if (! $this->saveDraft(true)) {
                return;
            }
            $this->step = 2;
            $this->resetErrorBag();
            $this->dispatch('preview-updated');
        }
    }

    public function nextStep(): void
    {
        $this->authorize('update', $this->sop);
        if ($this->step === 1) {
            $this->lanjut();
        } elseif ($this->step === 2) {
            $this->validateExecutors();
            if (! $this->saveExecutors(true)) {
                return;
            }
            $this->step = 3;
            $this->resetErrorBag();
            $this->dispatch('preview-updated');
        } elseif ($this->step === 3) {
            // Tombol "Lanjut" di langkah 3 menuju langkah 4 (?step=4), hanya jika validasi langkah 1-3 lolos.
            $this->validate();
            $this->validateExecutors();
            $this->validateActivities();
            if (! $this->saveActivities(true)) {
                return;
            }
            $this->step = 4;
            $this->resetErrorBag();
            $this->dispatch('preview-updated');
        }
    }

    /**
     * Melanjutkan ke langkah 2 tanpa mengisi daftar cover opsional yang masih kosong.
     */
    public function lanjutTanpaMengisi(): void
    {
        $this->authorize('update', $this->sop);
        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->showEmptyCoverModal = false;
            $this->dispatch('close-modal', 'confirm-empty-cover');
            $this->toastMessage = 'Masih ada isian wajib yang belum lengkap';
            $this->showSuccessToast = false;
            $this->dispatch('show-toast', message: 'Masih ada isian wajib yang belum lengkap');

            $firstErrorKey = array_key_first($e->validator->errors()->toArray()) ?? 'nama_sop';
            $this->dispatch('focus-error-field', field: $firstErrorKey);

            throw $e;
        }

        $sopKey = (string) ($this->sop->id ?? 'new');
        if ($this->dontAskAgainForThisSop) {
            $this->skipEmptyCoverPrompt[$sopKey] = true;
            session()->put('skip_empty_cover_'.$sopKey, true);
        }

        $this->showEmptyCoverModal = false;
        $this->dispatch('close-modal', 'confirm-empty-cover');
        if (! $this->saveDraft(true)) {
            return;
        }
        $this->step = 2;
        $this->resetErrorBag();
        $this->dispatch('preview-updated');
    }

    /**
     * Alias untuk lanjutTanpaMengisi.
     */
    public function proceedWithoutFillingCover(): void
    {
        $this->lanjutTanpaMengisi();
    }

    /**
     * Menutup modal konfirmasi dan mengarahkan fokus ke tombol tambah butir daftar cover kosong pertama.
     */
    public function isiSekarang(): void
    {
        $this->showEmptyCoverModal = false;
        $this->dispatch('close-modal', 'confirm-empty-cover');

        $emptyLists = $this->getEmptyOptionalCoverLists();
        $firstKey = ! empty($emptyLists) ? array_key_first($emptyLists) : 'kualifikasi_pelaksana';

        $this->dispatch('focus-add-item-cover-list', list: $firstKey);
    }

    /**
     * Alias untuk isiSekarang.
     */
    public function focusFirstEmptyCoverList(): void
    {
        $this->isiSekarang();
    }

    /**
     * Menutup modal konfirmasi tanpa berpindah langkah.
     */
    public function closeEmptyCoverModal(): void
    {
        $this->showEmptyCoverModal = false;
        $this->dispatch('close-modal', 'confirm-empty-cover');
    }

    /**
     * Berpindah ke langkah 1 dan membuka accordion bagian cover tertentu.
     */
    public function goToCoverList(string $listKey): void
    {
        $this->goToStep(1);
        $this->dispatch('focus-cover-list', list: $listKey);
    }

    public function previousStep(): void
    {
        if ($this->step === 4) {
            $this->step = 3;
            $this->resetErrorBag();
            $this->dispatch('preview-updated');
        } elseif ($this->step === 3) {
            if (! $this->saveActivities(true)) {
                return;
            }
            $this->step = 2;
            $this->resetErrorBag();
            $this->dispatch('preview-updated');
        } elseif ($this->step === 2) {
            if (! $this->saveExecutors(true)) {
                return;
            }
            $this->step = 1;
            $this->resetErrorBag();
            $this->dispatch('preview-updated');
        }
    }

    public function saveAsDraftAndExit()
    {
        $this->authorize('update', $this->sop);

        if (! $this->saveDraft(true) || ! $this->saveExecutors(true) || ! $this->saveActivities(true)) {
            return;
        }

        $this->releaseEditingLock();
        session()->flash('success', 'SOP berhasil disimpan sebagai Draft. Anda dapat melanjutkannya kapan saja.');

        return $this->redirect(route('sop.index'), navigate: true);
    }

    public function finalize()
    {
        $this->authorize('update', $this->sop);
        $coverIssues = $this->getCoverIssues();
        $execIssues = $this->getExecutorIssues();
        $actIssues = $this->getActivityIssues();

        if (! empty($coverIssues) || ! empty($execIssues) || ! empty($actIssues)) {
            $this->toastMessage = 'SOP belum dapat difinalkan. Harap perbaiki masalah pada data SOP terlebih dahulu.';
            $this->showSuccessToast = false;
            $this->dispatch('show-toast', message: $this->toastMessage);

            return;
        }

        // Jika dalam mode revisi, buka modal catatan revisi terlebih dahulu
        if ($this->sop->isRevising()) {
            $this->showRevisionModal = true;

            return;
        }

        // Simpan semua perubahan
        if (! $this->saveDraft(true) || ! $this->saveExecutors(true) || ! $this->saveActivities(true)) {
            return;
        }

        if (! $this->isNumberLocked) {
            $this->sop->update([
                'nomor_tahun' => ! empty($this->nomor_tahun)
                    ? (int) $this->nomor_tahun
                    : SopNumberService::resolveYearFromDate($this->tgl_pembuatan),
            ]);
        }

        // Update status ke final, tetapkan nomor SOP (manual atau otomatis), dan catat revisi
        // Penomoran punya transaksi sendiri, jalankan di luar transaksi finalisasi
        if (! $this->isNumberLocked && $this->mode_nomor_urut === 'manual') {
            $target = $this->resolveDraftNumberTarget();
            $conflict = SopNumberService::assignManual(
                $this->sop,
                (int) $this->nomor_urut,
                $target['tahun'],
                $target['kode']
            );

            if ($conflict) {
                $urutStr = str_pad((string) ((int) $this->nomor_urut), 2, '0', STR_PAD_LEFT);
                $conflictName = trim((string) ($conflict->nama_sop ?: 'SOP lain'));
                $trashNote = $conflict->trashed() ? ' (di Kotak Sampah)' : '';
                $msg = "Nomor urut {$urutStr} ({$target['kode']}/{$target['tahun']}) sudah dipakai oleh \"{$conflictName}\"{$trashNote}.";
                $this->addError('nomor_urut', $msg);
                $this->toastMessage = $msg;
                $this->showSuccessToast = false;
                $this->dispatch('show-toast', message: $msg);

                return;
            }
        } else {
            SopNumberService::assignIfNeeded($this->sop);
        }

        try {
            $committed = $this->runWithOptimisticLock(function (): void {
                $version = $this->sop->current_version ?: 1;
                $this->sop->update([
                    'status' => 'final',
                    'current_version' => $version,
                    'revising_from_version' => null,
                ]);

                SopNumberService::refreshNomorSop($this->sop, $version);

                $this->sop->refresh()->load('executors', 'activities');

                SopRevisionService::record($this->sop, 'finalized', 'SOP difinalkan', Auth::user());
            }, releaseLock: true);
        } catch (\Throwable $e) {
            Log::error('FINALIZE gagal: '.get_class($e).' | '.$e->getMessage());
            throw $e;
        }

        if (! $committed) {
            return;
        }

        $this->nomor_sop = (string) ($this->sop->nomor_sop ?? '');
        session()->flash('success', "SOP difinalkan. Nomor SOP: {$this->sop->nomor_sop}.");

        return $this->redirect(route('sop.show', $this->sop), navigate: true);
    }

    public function confirmFinalizeRevision()
    {
        $this->authorize('update', $this->sop);
        $this->validate([
            'catatanRevisi' => 'required|string|min:5',
        ], [
            'catatanRevisi.required' => 'Catatan revisi wajib diisi.',
            'catatanRevisi.min' => 'Catatan revisi minimal 5 karakter.',
        ]);

        $coverIssues = $this->getCoverIssues();
        $execIssues = $this->getExecutorIssues();
        $actIssues = $this->getActivityIssues();

        if (! empty($coverIssues) || ! empty($execIssues) || ! empty($actIssues)) {
            $this->showRevisionModal = false;
            $this->toastMessage = 'SOP belum dapat difinalkan. Harap perbaiki masalah pada data SOP terlebih dahulu.';
            $this->showSuccessToast = false;
            $this->dispatch('show-toast', message: $this->toastMessage);

            return;
        }

        // Simpan semua perubahan
        if (! $this->saveDraft(true) || ! $this->saveExecutors(true) || ! $this->saveActivities(true)) {
            $this->showRevisionModal = false;

            return;
        }

        // Naikkan versi, perbarui nomor SOP revisi, dan catat revisi dalam satu transaksi
        $nextVersion = ($this->sop->current_version ?: 1) + 1;

        SopNumberService::assignIfNeeded($this->sop);

        try {
            $committed = $this->runWithOptimisticLock(function () use ($nextVersion): void {
                $this->sop->update([
                    'status' => 'final',
                    'current_version' => $nextVersion,
                    'revising_from_version' => null,
                ]);

                SopNumberService::refreshNomorSop($this->sop, $nextVersion);

                $this->sop->refresh()->load('executors', 'activities');

                SopRevisionService::record($this->sop, 'revised', $this->catatanRevisi, Auth::user());
            }, releaseLock: true);
        } catch (\Throwable $e) {
            Log::error('FINALIZE REVISI gagal: '.get_class($e).' | '.$e->getMessage());
            throw $e;
        }

        if (! $committed) {
            $this->showRevisionModal = false;

            return;
        }

        $this->nomor_sop = (string) ($this->sop->nomor_sop ?? '');
        $this->showRevisionModal = false;
        session()->flash('success', "SOP berhasil direvisi ke versi v{$nextVersion} dan difinalkan. Nomor SOP: {$this->sop->nomor_sop}.");

        return $this->redirect(route('sop.show', $this->sop), navigate: true);
    }

    public function cancelRevision()
    {
        $this->authorize('update', $this->sop);
        if (! $this->sop->isRevising()) {
            return;
        }

        $fromVersion = $this->sop->revising_from_version;
        $committed = $this->runWithOptimisticLock(function () use ($fromVersion): void {
            $rev = $this->sop->revisions()
                ->where('version', $fromVersion)
                ->whereIn('action', ['finalized', 'revised', 'restored'])
                ->whereNotNull('snapshot')
                ->latest('id')
                ->first();

            if ($rev && ! empty($rev->snapshot)) {
                SopRevisionService::restoreToSop($this->sop, $rev->snapshot);
            }

            $this->sop->update([
                'status' => 'final',
                'revising_from_version' => null,
            ]);

            SopNumberService::refreshNomorSop($this->sop->refresh(), (int) $fromVersion);
        }, releaseLock: true);

        if (! $committed) {
            return;
        }

        session()->flash('success', "Revisi dibatalkan. SOP dikembalikan ke versi v{$fromVersion}.");

        return $this->redirect(route('sop.show', $this->sop), navigate: true);
    }

    public function autosave(): void
    {
        $this->authorize('update', $this->sop);
        if (! $this->isDirty) {
            return;
        }

        if ($this->step === 1) {
            $this->saveDraft(true);
        } elseif ($this->step === 2) {
            $this->saveExecutors(true);
        } elseif ($this->step === 3) {
            $this->saveActivities(true);
        }
    }

    // ── COMPUTED PROPERTIES ───────────────────────────────────────────────

    public function getPreviewNomorSopProperty(): string
    {
        $tempSop = clone $this->sop;

        if (! $this->isNumberLocked) {
            $tempSop->kategori = $this->kategori ?: 'reguler';
            $tempSop->team_id = $this->kategori === 'inovasi' ? null : ($this->team_id ? (int) $this->team_id : null);
            $tempSop->nomor_kode = null;
            $tempSop->unsetRelation('team');
            $tempSop->tgl_pembuatan = $this->tgl_pembuatan ?: null;
            $tempSop->nomor_tahun = ! empty($this->nomor_tahun)
                ? (int) $this->nomor_tahun
                : SopNumberService::resolveYearFromDate($this->tgl_pembuatan);
            $tempSop->nomor_urut = ($this->mode_nomor_urut === 'manual' && is_numeric($this->nomor_urut) && (int) $this->nomor_urut >= 1)
                ? (int) $this->nomor_urut
                : null;
            $tempSop->revisi_dasar = $this->pernah_revisi === 'sudah'
                ? max(0, (int) $this->revisi_dasar)
                : 0;
        }

        return SopNumberService::format($tempSop);
    }

    /**
     * @return array{tahun: int, kode: string, used: array<int, int>, next_auto: int}
     */
    public function getUsedNumbersInfoProperty(): array
    {
        $target = $this->resolveDraftNumberTarget();
        $summary = SopNumberService::usedNumbersSummary(
            $target['tahun'],
            $target['kode'],
            $this->sop->exists ? $this->sop->id : null
        );

        return [
            'tahun' => $target['tahun'],
            'kode' => $target['kode'],
            'used' => $summary['used'],
            'next_auto' => $summary['next_auto'],
        ];
    }

    public function getCoverDataProperty(): array
    {
        return [
            'kategori' => $this->kategori,
            'team_id' => $this->team_id,
            'bagian_tim_kerja' => $this->bagian_tim_kerja,
            'nomor_sop' => $this->previewNomorSop,
            'nama_sop' => $this->nama_sop,
            'tgl_pembuatan' => $this->tgl_pembuatan,
            'tgl_revisi' => $this->tgl_revisi,
            'tgl_efektif' => $this->tgl_efektif,
            'pengesah_jabatan' => $this->pengesah_jabatan,
            'pengesah_nama' => $this->pengesah_nama,
            'pengesah_nip' => $this->pengesah_nip,
            'dasar_hukum' => $this->dasar_hukum,
            'kualifikasi_pelaksana' => $this->kualifikasi_pelaksana,
            'keterkaitan' => $this->keterkaitan,
            'peralatan' => $this->peralatan,
            'peringatan' => $this->peringatan,
            'pencatatan_pendataan' => $this->pencatatan_pendataan,
        ];
    }

    public function getTeamsListProperty()
    {
        $query = Team::query()
            ->where(function ($q) {
                $q->where('aktif', true);
                if ($this->team_id) {
                    $q->orWhere('id', $this->team_id);
                }
            });

        $user = Auth::user();
        if ($user instanceof User && $user->isTim()) {
            $query->whereIn('id', $user->teamIds());
        }

        return $query->ordered()->get();
    }

    public function getSuggestedExecutorsProperty(): array
    {
        $settingChips = Setting::get('pelaksana_saran', [
            'Kepala BPS',
            'Kepala Subbagian Umum',
            'Ketua Tim Kerja',
            'Staf Pelaksana',
            'Pengadministrasi Umum',
        ]);

        try {
            $fromDb = Cache::remember(
                'wizard_suggested_executors_db',
                120,
                fn () => SopExecutor::whereNotNull('nama')
                    ->where('nama', '!=', '')
                    ->select('nama', DB::raw('count(*) as count'))
                    ->groupBy('nama')
                    ->orderByDesc('count')
                    ->limit(12)
                    ->pluck('nama')
                    ->toArray()
            );
        } catch (\Throwable $e) {
            $fromDb = [];
        }

        $combined = [];
        foreach (array_merge($settingChips, $fromDb) as $name) {
            $clean = trim($name);
            if ($clean !== '' && ! in_array(strtolower($clean), array_map('strtolower', $combined), true)) {
                $combined[] = $clean;
            }
            if (count($combined) >= 14) {
                break;
            }
        }

        return $combined;
    }

    public function getExecutorsDataProperty(): array
    {
        return array_map(fn ($e) => $e['nama'], $this->executors);
    }

    private function computeDataHash(): string
    {
        $data = [
            'kategori' => $this->kategori,
            'team_id' => $this->team_id,
            'bagian_tim_kerja' => $this->bagian_tim_kerja,
            'pernah_revisi' => $this->pernah_revisi,
            'revisi_dasar' => (int) $this->revisi_dasar,
            'nomor_tahun' => (int) $this->nomor_tahun,
            'nomor_sop' => $this->nomor_sop,
            'nama_sop' => $this->nama_sop,
            'tgl_pembuatan' => $this->tgl_pembuatan,
            'tgl_revisi' => $this->tgl_revisi,
            'tgl_efektif' => $this->tgl_efektif,
            'pengesah_jabatan' => $this->pengesah_jabatan,
            'pengesah_nama' => $this->pengesah_nama,
            'pengesah_nip' => $this->pengesah_nip,
            'dasar_hukum' => $this->dasar_hukum,
            'kualifikasi_pelaksana' => $this->kualifikasi_pelaksana,
            'keterkaitan' => $this->keterkaitan,
            'peralatan' => $this->peralatan,
            'peringatan' => $this->peringatan,
            'pencatatan_pendataan' => $this->pencatatan_pendataan,
            'executors' => $this->executors,
            'activities' => $this->activities,
        ];

        return md5(json_encode($data));
    }

    public function getIsDirtyProperty(): bool
    {
        if ($this->originalDataHash === null) {
            return false;
        }

        return $this->originalDataHash !== $this->computeDataHash();
    }

    public function cancelCreation()
    {
        $this->authorize('update', $this->sop);
        $this->releaseEditingLock();
        // Jika SOP baru (belum ada ID atau status draft dan bukan revisi SOP final), hapus
        if ($this->sop->exists && $this->sop->status === 'draft' && ! $this->sop->isRevising()) {
            $this->sop->delete();
        }

        return redirect()->route('sop.index');
    }

    public function render()
    {
        $coverIssues = $this->getCoverIssues();
        $executorIssues = $this->getExecutorIssues();
        $activityIssues = $this->getActivityIssues();

        return view('livewire.sop.wizard', [
            'coverData' => $this->coverData,
            'previewNomorSop' => $this->previewNomorSop,
            'isNumberLocked' => $this->isNumberLocked,
            'defaultKodeSatker' => SopNumberService::resolveKodeSatker(),
            'teamsList' => $this->step === 1 ? $this->teamsList : collect(),
            'suggestedExecutors' => $this->step === 2 ? $this->suggestedExecutors : [],
            'executorsData' => $this->executorsData,
            'activityWarnings' => $this->computeActivityWarnings(),
            'coverIssues' => $coverIssues,
            'executorIssues' => $executorIssues,
            'activityIssues' => $activityIssues,
            'emptyOptionalCoverLists' => $this->getEmptyOptionalCoverLists(),
            'isAllValid' => empty($coverIssues) && empty($executorIssues) && empty($activityIssues),
            'canFillSampleActivities' => $this->canFillSampleActivities,
            'nomorSopFormat' => Setting::get('nomor_sop_format', 'SOP-0-01/1903/2026'),
            'usedNumbersInfo' => $this->step === 1 ? $this->usedNumbersInfo : null,
        ]);
    }
}
