<?php

use App\Http\Controllers\SopExportController;
use App\Http\Controllers\SopRekapPrintController;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Livewire\Admin\ManageTeams;
use App\Livewire\Admin\ManageUsers;
use App\Livewire\Admin\Settings;
use App\Livewire\Dashboard;
use App\Livewire\Help\HelpIndex;
use App\Livewire\Sop\RekapIndex;
use App\Livewire\Sop\SopEdit;
use App\Livewire\Sop\SopHistory;
use App\Livewire\Sop\SopIndex;
use App\Livewire\Sop\SopShow;
use App\Livewire\Sop\SopTrash;
use App\Models\Setting;
use App\Models\Sop;
use App\Models\Team;
use App\Services\SopRevisionService;
use App\Support\Cover;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Halaman sambutan → langsung redirect ke login jika belum masuk
Route::get('/', fn () => redirect()->route('dashboard'));

// ── Dashboard ──────────────────────────────────────────────────────────
Route::middleware(['auth', EnsurePasswordChanged::class])->group(function () {

    Route::get('/dashboard', Dashboard::class)
        ->name('dashboard');

    // ── SOP (bagian 8 PRD) ──────────────────────────────────────────
    Route::prefix('sop')->name('sop.')->group(function () {

        // Daftar semua SOP
        Route::get('/', SopIndex::class)->name('index');

        // Kotak sampah SOP
        Route::get('/trash', SopTrash::class)
            ->middleware('can:viewTrash,App\Models\Sop')
            ->name('trash');

        // Buat SOP baru (buat draft kosong, catat revisi v1, redirect ke wizard edit)
        Route::get('/create', function (Request $request) {
            $user = $request->user();
            $defaultDasarHukum = Setting::get('dasar_hukum', [
                'Peraturan Presiden No. 86 Tahun 2007 tentang Badan Pusat Statistik',
                'Peraturan Kepala BPS No. 19 Tahun 2013 tentang Pedoman Penyusunan Standar Operasional Prosedur Administrasi Pemerintah di Lingkungan BPS',
                'Peraturan Kepala Badan Pusat Statistik Nomor 5 Tahun 2023 tentang Organisasi dan Tata Kerja Badan Pusat Statistik Provinsi dan Badan Pusat Statistik Kabupaten/Kota',
            ]);

            $pengesahJabatan = Setting::get('pengesah_jabatan', 'Kepala BPS Kabupaten Bangka Barat');
            $pengesahNama = Setting::get('pengesah_nama', null);
            $pengesahNip = Setting::get('pengesah_nip', null);

            $kategori = $request->query('kategori') === 'inovasi' ? 'inovasi' : 'reguler';
            $teamId = null;
            $ownerTeamId = null;
            $bagianTimKerja = '';

            if ($user && $user->isTim()) {
                $userTeamIds = $user->teamIds();
                $requestedTeamId = $request->filled('tim') ? (int) $request->query('tim') : null;
                $selectedTeamId = ($requestedTeamId && $user->belongsToTeam($requestedTeamId))
                    ? $requestedTeamId
                    : ($userTeamIds[0] ?? null);
                $userTeam = $selectedTeamId ? Team::find($selectedTeamId) : null;
                $ownerTeamId = $userTeam?->id;
                if ($kategori === 'reguler' && $userTeam) {
                    $teamId = $userTeam->id;
                    $bagianTimKerja = Cover::namaTimTampil($userTeam->nama);
                }
            } elseif ($kategori === 'reguler' && $request->filled('tim')) {
                $team = Team::find($request->query('tim'));
                if ($team) {
                    $teamId = $team->id;
                    $ownerTeamId = $team->id;
                    $bagianTimKerja = Cover::namaTimTampil($team->nama);
                }
            }

            $sop = Sop::create([
                'user_id' => $user?->id,
                'status' => 'draft',
                'kategori' => $kategori,
                'team_id' => $teamId,
                'owner_team_id' => $ownerTeamId,
                'bagian_tim_kerja' => $bagianTimKerja,
                'current_version' => 1,
                'pengesah_jabatan' => $pengesahJabatan,
                'pengesah_nama' => $pengesahNama,
                'pengesah_nip' => $pengesahNip,
                'dasar_hukum' => $defaultDasarHukum,
                'kualifikasi_pelaksana' => [],
                'keterkaitan' => [],
                'peralatan' => [],
                'peringatan' => [],
                'pencatatan_pendataan' => [],
            ]);

            SopRevisionService::record($sop, 'created', 'SOP dibuat', $user);

            return redirect()->route('sop.edit', $sop);
        })->middleware('can:create,App\Models\Sop')->name('create');

        // Lihat SOP
        Route::get('/{sop}', SopShow::class)
            ->middleware('can:view,sop')
            ->name('show');

        // Edit SOP (wizard, simpan = revisi)
        Route::get('/{sop}/edit', SopEdit::class)
            ->middleware('can:update,sop')
            ->name('edit');

        // Riwayat versi SOP
        Route::get('/{sop}/history', SopHistory::class)
            ->middleware('can:history,sop')
            ->name('show.history');

        // Lihat versi lama
        Route::get('/{sop}/version/{version}', SopShow::class)
            ->middleware('can:viewVersion,sop')
            ->name('show.version');

        // Halaman cetak (CSS print)
        Route::get('/{sop}/print', [SopExportController::class, 'print'])
            ->middleware('can:print,sop')
            ->name('print');
        Route::get('/{sop}/version/{version}/print', [SopExportController::class, 'printVersion'])
            ->middleware('can:viewVersion,sop')
            ->name('version.print');

        // Unduh PDF
        Route::get('/{sop}/pdf', [SopExportController::class, 'pdf'])
            ->middleware('can:pdf,sop')
            ->name('pdf');
        Route::get('/{sop}/version/{version}/pdf', [SopExportController::class, 'pdfVersion'])
            ->middleware('can:viewVersion,sop')
            ->name('version.pdf');
    });

    // Riwayat lintas SOP (semua revisi)
    Route::get('/history', SopHistory::class)->name('sop.history');
    Route::get('/riwayat', SopHistory::class)->name('sop.riwayat');

    // Rekapitulasi & Monitoring SOP per Tahun
    Route::get('/rekap', RekapIndex::class)->name('rekap');
    Route::get('/rekap/cetak', [SopRekapPrintController::class, 'print'])->name('rekap.print');
    Route::get('/rekap/pdf', [SopRekapPrintController::class, 'pdf'])->name('rekap.pdf');

    // Bantuan & Panduan Penggunaan
    Route::get('/bantuan', HelpIndex::class)->name('help');

    // Pengaturan Sistem (Khusus Administrator)
    Route::get('/pengaturan', Settings::class)->name('settings');
    Route::get('/pengaturan/tim', ManageTeams::class)->name('admin.teams');
    Route::get('/admin/akun', ManageUsers::class)
        ->middleware('can:admin')
        ->name('admin.users');

    // Profil user (dari Breeze)
    Route::view('/profile', 'profile')->name('profile');
});

require __DIR__.'/auth.php';
