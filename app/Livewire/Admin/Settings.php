<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Pengaturan Sistem')]
class Settings extends Component
{
    public string $pengesah_jabatan = '';

    public string $pengesah_nama = '';

    public string $pengesah_nip = '';

    public array $dasar_hukum = [];

    public string $sop_kode_satker = '1903';

    public string $nomor_sop_format = '';

    public array $pelaksana_saran = [];

    public string $new_dasar_hukum = '';

    public string $new_pelaksana = '';

    public string $nama_instansi = 'Badan Pusat Statistik Kabupaten Bangka Barat';

    public bool $isDirty = false;

    public array $initialState = [];

    public function mount(): void
    {
        if (Auth::user()?->role !== 'admin') {
            abort(403, 'Akses ini khusus untuk Administrator.');
        }

        $this->loadSettings();
        $this->syncInitialState();
    }

    public function loadSettings(): void
    {
        $this->pengesah_jabatan = Setting::get('pengesah_jabatan', 'Kepala BPS Kabupaten Bangka Barat');
        $this->pengesah_nama = Setting::get('pengesah_nama', 'Budi Santoso, S.Si.');
        $this->pengesah_nip = Setting::get('pengesah_nip', '198001012005011001');

        $this->dasar_hukum = Setting::get('dasar_hukum', [
            'Undang-Undang Nomor 16 Tahun 1997 tentang Statistik',
            'Peraturan Pemerintah Nomor 51 Tahun 1999 tentang Penyelenggaraan Statistik',
            'Peraturan Kepala Badan Pusat Statistik tentang Organisasi dan Tata Kerja BPS',
        ]);

        $this->sop_kode_satker = (string) Setting::get('sop_kode_satker', config('sopacak.kode_satker', '1903'));
        $this->nomor_sop_format = Setting::get('nomor_sop_format', 'SOP-0-01/1903/2026');

        $this->pelaksana_saran = Setting::get('pelaksana_saran', [
            'Kepala BPS',
            'Kepala Subbagian Umum',
            'Ketua Tim Kerja',
            'Staf Pelaksana',
            'Pengadministrasi Umum',
        ]);
    }

    public function syncInitialState(): void
    {
        $this->initialState = [
            'pengesah_jabatan' => $this->pengesah_jabatan,
            'pengesah_nama' => $this->pengesah_nama,
            'pengesah_nip' => $this->pengesah_nip,
            'sop_kode_satker' => $this->sop_kode_satker,
            'nomor_sop_format' => $this->nomor_sop_format,
            'dasar_hukum' => $this->dasar_hukum,
            'pelaksana_saran' => $this->pelaksana_saran,
        ];

        $this->isDirty = false;
    }

    public function checkDirty(): void
    {
        $current = [
            'pengesah_jabatan' => $this->pengesah_jabatan,
            'pengesah_nama' => $this->pengesah_nama,
            'pengesah_nip' => $this->pengesah_nip,
            'sop_kode_satker' => $this->sop_kode_satker,
            'nomor_sop_format' => $this->nomor_sop_format,
            'dasar_hukum' => array_values(array_filter($this->dasar_hukum)),
            'pelaksana_saran' => array_values(array_filter($this->pelaksana_saran)),
        ];

        $initial = [
            'pengesah_jabatan' => $this->initialState['pengesah_jabatan'] ?? '',
            'pengesah_nama' => $this->initialState['pengesah_nama'] ?? '',
            'pengesah_nip' => $this->initialState['pengesah_nip'] ?? '',
            'sop_kode_satker' => $this->initialState['sop_kode_satker'] ?? '1903',
            'nomor_sop_format' => $this->initialState['nomor_sop_format'] ?? '',
            'dasar_hukum' => array_values(array_filter($this->initialState['dasar_hukum'] ?? [])),
            'pelaksana_saran' => array_values(array_filter($this->initialState['pelaksana_saran'] ?? [])),
        ];

        $this->isDirty = ($current !== $initial);
    }

    public function updated($property = null): void
    {
        $this->checkDirty();
    }

    public function addDasarHukum(): void
    {
        $val = trim($this->new_dasar_hukum);
        if ($val !== '') {
            $this->dasar_hukum[] = $val;
            $this->new_dasar_hukum = '';
            $this->checkDirty();
        }
    }

    public function removeDasarHukum(int $index): void
    {
        unset($this->dasar_hukum[$index]);
        $this->dasar_hukum = array_values($this->dasar_hukum);
        $this->checkDirty();
    }

    public function addPelaksana(): void
    {
        $val = trim($this->new_pelaksana);
        if ($val !== '' && ! in_array($val, $this->pelaksana_saran, true)) {
            $this->pelaksana_saran[] = $val;
            $this->new_pelaksana = '';
            $this->checkDirty();
        }
    }

    public function removePelaksana(int $index): void
    {
        unset($this->pelaksana_saran[$index]);
        $this->pelaksana_saran = array_values($this->pelaksana_saran);
        $this->checkDirty();
    }

    public function resetForm(): void
    {
        $this->pengesah_jabatan = $this->initialState['pengesah_jabatan'] ?? '';
        $this->pengesah_nama = $this->initialState['pengesah_nama'] ?? '';
        $this->pengesah_nip = $this->initialState['pengesah_nip'] ?? '';
        $this->sop_kode_satker = $this->initialState['sop_kode_satker'] ?? '1903';
        $this->nomor_sop_format = $this->initialState['nomor_sop_format'] ?? '';
        $this->dasar_hukum = $this->initialState['dasar_hukum'] ?? [];
        $this->pelaksana_saran = $this->initialState['pelaksana_saran'] ?? [];
        $this->new_dasar_hukum = '';
        $this->new_pelaksana = '';
        $this->resetValidation();
        $this->isDirty = false;
    }

    public function save(): void
    {
        $this->validate([
            'pengesah_jabatan' => 'required|string|max:255',
            'pengesah_nama' => 'required|string|max:255',
            'pengesah_nip' => 'required|string|max:50',
            'sop_kode_satker' => ['required', 'string', 'min:1', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
            'nomor_sop_format' => 'nullable|string|max:100',
            'dasar_hukum' => 'array',
            'pelaksana_saran' => 'array',
        ], [
            'pengesah_jabatan.required' => 'Jabatan pengesah default wajib diisi.',
            'pengesah_nama.required' => 'Nama pengesah default wajib diisi.',
            'pengesah_nip.required' => 'NIP pengesah default wajib diisi.',
            'sop_kode_satker.required' => 'Kode Satker pada Nomor SOP wajib diisi.',
            'sop_kode_satker.max' => 'Kode Satker maksimal 10 karakter.',
            'sop_kode_satker.regex' => 'Kode Satker hanya boleh berisi angka atau huruf (1-10 karakter).',
        ]);

        Setting::set('pengesah_jabatan', $this->pengesah_jabatan);
        Setting::set('pengesah_nama', $this->pengesah_nama);
        Setting::set('pengesah_nip', $this->pengesah_nip);
        Setting::set('sop_kode_satker', trim($this->sop_kode_satker));
        Setting::set('dasar_hukum', array_values(array_filter($this->dasar_hukum)));
        if ($this->nomor_sop_format !== '') {
            Setting::set('nomor_sop_format', $this->nomor_sop_format);
        }
        Setting::set('pelaksana_saran', array_values(array_filter($this->pelaksana_saran)));

        $this->syncInitialState();

        session()->flash('status', 'Pengaturan sistem berhasil disimpan.');
        $this->dispatch('settings-saved');
    }

    public function render()
    {
        return view('livewire.admin.settings');
    }
}
