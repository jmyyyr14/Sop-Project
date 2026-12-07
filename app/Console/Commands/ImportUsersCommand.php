<?php

namespace App\Console\Commands;

use App\Models\Team;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportUsersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sop:user-import
                            {file : Path ke berkas CSV (kolom: nama,email,peran,tim)}
                            {--dry-run : Mode simulasi tanpa menulis ke database (bawaan)}
                            {--jalankan : Eksekusi penulisan akun ke database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Impor akun pengguna massal dari berkas CSV (nama,email,peran,tim)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $filePath = (string) $this->argument('file');
        $execute = (bool) $this->option('jalankan');

        if (! is_file($filePath) || ! is_readable($filePath)) {
            $this->error("Berkas CSV '{$filePath}' tidak ditemukan atau tidak dapat dibaca.");

            return self::FAILURE;
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            $this->error("Gagal membuka berkas CSV '{$filePath}'.");

            return self::FAILURE;
        }

        $rows = [];
        $lineNumber = 0;
        $headerMap = null;

        while (($data = fgetcsv($handle)) !== false) {
            $lineNumber++;

            // Lewati baris kosong
            if ($data === [null] || count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            if ($headerMap === null) {
                $normalized = array_map(function ($col) {
                    $col = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col);

                    return strtolower(trim($col));
                }, $data);

                $required = ['nama', 'email', 'peran', 'tim'];
                foreach ($required as $req) {
                    if (! in_array($req, $normalized, true)) {
                        fclose($handle);
                        $this->error("Header CSV harus memuat kolom: nama, email, peran, tim (kolom '{$req}' tidak ditemukan).");

                        return self::FAILURE;
                    }
                }

                $headerMap = array_flip($normalized);

                continue;
            }

            $nama = trim((string) ($data[$headerMap['nama']] ?? ''));
            $email = strtolower(trim((string) ($data[$headerMap['email']] ?? '')));
            $peranRaw = strtolower(trim((string) ($data[$headerMap['peran']] ?? '')));
            $timKode = trim((string) ($data[$headerMap['tim']] ?? ''));

            $rows[] = [
                'line' => $lineNumber,
                'nama' => $nama,
                'email' => $email,
                'peran' => $peranRaw === 'pegawai' ? 'tim' : $peranRaw,
                'tim_kode' => $timKode,
            ];
        }

        fclose($handle);

        if (empty($rows)) {
            $this->warn('Tidak ada baris data yang dapat diproses.');

            return self::SUCCESS;
        }

        $teamsByCode = Team::whereNotNull('kode')->get()->keyBy(fn (Team $t) => strtoupper(trim((string) $t->kode)));
        $existingEmails = User::pluck('email')->map(fn ($e) => strtolower((string) $e))->flip()->all();
        $seenEmails = [];

        $validPlan = [];
        $skippedExisting = [];
        $errors = [];

        foreach ($rows as $row) {
            $line = $row['line'];

            if ($row['nama'] === '') {
                $errors[] = "Baris {$line}: nama kosong.";

                continue;
            }

            if (! filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Baris {$line}: format email '{$row['email']}' tidak valid.";

                continue;
            }

            if (isset($seenEmails[$row['email']])) {
                $errors[] = "Baris {$line}: email duplikat '{$row['email']}' di dalam CSV.";

                continue;
            }
            $seenEmails[$row['email']] = true;

            if (isset($existingEmails[$row['email']])) {
                $skippedExisting[] = "Baris {$line}: email '{$row['email']}' sudah terdaftar (dilewati).";

                continue;
            }

            if (! in_array($row['peran'], ['admin', 'tim', 'pimpinan'], true)) {
                $errors[] = "Baris {$line}: peran '{$row['peran']}' tidak valid (harus admin, tim, atau pimpinan).";

                continue;
            }

            $team = null;
            if ($row['peran'] === 'tim') {
                if ($row['tim_kode'] === '') {
                    $errors[] = "Baris {$line}: kode tim wajib diisi untuk peran tim/pegawai.";

                    continue;
                }

                $team = $teamsByCode->get(strtoupper($row['tim_kode']));
                if (! $team) {
                    $errors[] = "Baris {$line}: kode tim '{$row['tim_kode']}' tidak ditemukan di tabel teams.";

                    continue;
                }
            } elseif ($row['tim_kode'] !== '') {
                $team = $teamsByCode->get(strtoupper($row['tim_kode']));
                if (! $team) {
                    $errors[] = "Baris {$line}: kode tim '{$row['tim_kode']}' tidak ditemukan di tabel teams.";

                    continue;
                }
            }

            $validPlan[] = [
                'nama' => $row['nama'],
                'email' => $row['email'],
                'peran' => $row['peran'],
                'team_id' => $team?->id,
                'team_label' => $team ? "{$team->nama} ({$team->kode})" : '—',
            ];
        }

        foreach ($skippedExisting as $msg) {
            $this->warn($msg);
        }

        if (! empty($errors)) {
            foreach ($errors as $err) {
                $this->error($err);
            }

            return self::FAILURE;
        }

        if (empty($validPlan)) {
            $this->info('Tidak ada akun baru untuk dibuat.');

            return self::SUCCESS;
        }

        if (! $execute) {
            $this->info('MODE DRY-RUN (belum ada data yang ditulis ke database). Tambahkan --jalankan untuk mengeksekusi.');
            $this->table(
                ['Nama', 'Email', 'Peran', 'Tim'],
                array_map(fn ($r) => [$r['nama'], $r['email'], $r['peran'], $r['team_label']], $validPlan)
            );

            return self::SUCCESS;
        }

        $createdRows = [];
        foreach ($validPlan as $item) {
            $tempPassword = Str::password(14, letters: true, numbers: true, symbols: true, spaces: false);

            User::create([
                'name' => $item['nama'],
                'email' => $item['email'],
                'password' => Hash::make($tempPassword),
                'role' => $item['peran'],
                'team_id' => $item['team_id'],
                'aktif' => true,
                'harus_ganti_password' => true,
            ]);

            $createdRows[] = [
                $item['nama'],
                $item['email'],
                $item['peran'],
                $item['team_label'],
                $tempPassword,
            ];
        }

        $this->info('✓ Impor selesai: '.count($createdRows).' akun berhasil dibuat.');
        $this->table(
            ['Nama', 'Email', 'Peran', 'Tim', 'Password Sementara'],
            $createdRows
        );
        $this->warn('Catat password sementara di atas sekarang. Password hanya ditampilkan sekali dan tidak disimpan di log.');

        return self::SUCCESS;
    }
}
