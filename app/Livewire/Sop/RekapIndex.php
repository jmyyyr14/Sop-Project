<?php

namespace App\Livewire\Sop;

use App\Services\SopRekapService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Rekap SOP')]
class RekapIndex extends Component
{
    #[Url(as: 'dari')]
    public ?int $tahunMulai = null;

    #[Url(as: 'sampai')]
    public ?int $tahunSampai = null;

    #[Url(as: 'kategori', except: 'semua')]
    public string $kategori = 'semua'; // 'semua' | 'reguler' | 'inovasi'

    #[Url(as: 'ttd', except: true)]
    public bool $includeTtd = true;

    public function mount(): void
    {
        $currentYear = (int) date('Y');

        if ($this->tahunSampai === null) {
            $this->tahunSampai = $currentYear;
        }

        if ($this->tahunMulai === null) {
            $this->tahunMulai = $this->tahunSampai - 4;
        }

        if ($this->tahunMulai > $this->tahunSampai) {
            $this->tahunMulai = $this->tahunSampai;
        }
    }

    public function updatedTahunMulai(): void
    {
        if ($this->tahunMulai !== null && $this->tahunSampai !== null && $this->tahunMulai > $this->tahunSampai) {
            $this->tahunSampai = $this->tahunMulai;
        }
    }

    public function updatedTahunSampai(): void
    {
        if ($this->tahunMulai !== null && $this->tahunSampai !== null && $this->tahunSampai < $this->tahunMulai) {
            $this->tahunMulai = $this->tahunSampai;
        }
    }

    public function downloadCsv()
    {
        $matrix = SopRekapService::matriksTimTahun($this->tahunMulai, $this->tahunSampai, $this->kategori, Auth::user());
        $years = $matrix['years'];
        $rows = $matrix['rows'];
        $totalsPerYear = $matrix['totals_per_year'];
        $grandTotal = $matrix['grand_total'];

        $filename = "rekap-sop-{$this->tahunMulai}-{$this->tahunSampai}.csv";

        return response()->streamDownload(function () use ($years, $rows, $totalsPerYear, $grandTotal) {
            // Output UTF-8 BOM agar terbaca sempurna di Microsoft Excel Indonesia
            echo "\xEF\xBB\xBF";
            $out = fopen('php://output', 'w');

            // Header kolom: Tim;tahun1;tahun2;...;Jumlah
            $header = array_merge(['Tim'], $years, ['Jumlah']);
            fputcsv($out, $header, ';');

            // Baris data tiap tim / inovasi
            foreach ($rows as $r) {
                $line = [$r['clean_nama']];
                foreach ($years as $y) {
                    $line[] = $r['counts'][$y] ?? 0;
                }
                $line[] = $r['total'];
                fputcsv($out, $line, ';');
            }

            // Baris terakhir: Jumlah per tahun & grand total
            $totalLine = ['Jumlah'];
            foreach ($years as $y) {
                $totalLine[] = $totalsPerYear[$y] ?? 0;
            }
            $totalLine[] = $grandTotal;
            fputcsv($out, $totalLine, ';');

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function render()
    {
        $user = Auth::user();
        $yearsAvailable = SopRekapService::daftarTahunTersedia($user);
        $currentYear = (int) date('Y');

        // Validasi fallback rentang: 5 tahun terakhir
        $tahunMulai = $this->tahunMulai ?? ($currentYear - 4);
        $tahunSampai = $this->tahunSampai ?? $currentYear;

        if ($tahunMulai > $tahunSampai) {
            [$tahunMulai, $tahunSampai] = [$tahunSampai, $tahunMulai];
        }

        // Ringkasan 4 angka
        $summary = SopRekapService::ringkasan($tahunMulai, $tahunSampai, $this->kategori, $user);

        // Data grafik per tahun untuk rentang terpilih
        $chartData = SopRekapService::perRentangTahun($tahunMulai, $tahunSampai, $this->kategori, $user);

        // Matriks Tim × Tahun
        $matrix = SopRekapService::matriksTimTahun($tahunMulai, $tahunSampai, $this->kategori, $user);

        return view('livewire.sop.rekap-index', [
            'yearsAvailable' => $yearsAvailable,
            'tahunMulai' => $tahunMulai,
            'tahunSampai' => $tahunSampai,
            'summary' => $summary,
            'chartData' => $chartData,
            'matrix' => $matrix,
        ]);
    }
}
