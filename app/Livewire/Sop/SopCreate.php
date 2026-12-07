<?php

namespace App\Livewire\Sop;

use App\Models\Sop;
use App\Models\Team;
use App\Support\Cover;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Buat SOP Baru')]
class SopCreate extends Component
{
    public function mount()
    {
        $defaultDasarHukum = [
            'Peraturan Presiden No. 86 Tahun 2007 tentang Badan Pusat Statistik',
            'Peraturan Kepala BPS No. 19 Tahun 2013 tentang Pedoman Penyusunan Standar Operasional Prosedur Administrasi Pemerintah di Lingkungan BPS',
            'Peraturan Kepala Badan Pusat Statistik Nomor 5 Tahun 2023 tentang Organisasi dan Tata Kerja Badan Pusat Statistik Provinsi dan Badan Pusat Statistik Kabupaten/Kota',
        ];

        $kategori = request()->query('kategori') === 'inovasi' ? 'inovasi' : 'reguler';
        $teamId = null;
        $bagianTimKerja = '';

        if ($kategori === 'reguler' && request()->filled('tim')) {
            $team = Team::find(request()->query('tim'));
            if ($team) {
                $teamId = $team->id;
                $bagianTimKerja = Cover::namaTimTampil($team->nama);
            }
        }

        $sop = Sop::create([
            'user_id' => Auth::id(),
            'status' => 'draft',
            'kategori' => $kategori,
            'team_id' => $teamId,
            'bagian_tim_kerja' => $bagianTimKerja,
            'current_version' => 1,
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'dasar_hukum' => $defaultDasarHukum,
            'kualifikasi_pelaksana' => [''],
            'keterkaitan' => [''],
            'peralatan' => [''],
            'peringatan' => [''],
            'pencatatan_pendataan' => [''],
        ]);

        $sop->revisions()->create([
            'user_id' => Auth::id(),
            'version' => 1,
            'catatan' => 'SOP dibuat',
            'snapshot' => $sop->toArray(),
        ]);

        return redirect()->route('sop.edit', $sop);
    }

    public function render()
    {
        return view('livewire.sop.create');
    }
}
