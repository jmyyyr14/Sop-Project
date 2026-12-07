<?php

namespace App\Console\Commands;

use App\Models\Team;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateUserCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sop:user-create
                            {name : Nama lengkap pegawai/pengguna}
                            {email : Alamat surel (email) pengguna}
                            {--peran= : Peran pengguna (admin, tim, atau pimpinan)}
                            {--tim= : ID tim kerja (wajib untuk peran tim)}
                            {--role= : Alias lama untuk --peran}
                            {--password= : Kata sandi (minimal 8 karakter, jika kosong dibuat acak 14 karakter)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menambah akun pengguna (admin, tim, atau pimpinan) tanpa tinker';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = trim((string) $this->argument('name'));
        $email = strtolower(trim((string) $this->argument('email')));
        $rawRole = $this->option('peran') ?: $this->option('role') ?: 'tim';
        $role = strtolower(trim((string) $rawRole));
        if ($role === 'pegawai') {
            $role = 'tim';
        }

        $password = $this->option('password');
        $teamOption = $this->option('tim');

        // Validasi Email
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("Format email '{$email}' tidak valid.");

            return self::FAILURE;
        }

        // Cek duplikasi email
        if (User::where('email', $email)->exists()) {
            $this->error("Pengguna dengan alamat surel '{$email}' sudah terdaftar.");

            return self::FAILURE;
        }

        // Validasi Peran
        if (! in_array($role, ['admin', 'tim', 'pimpinan'], true)) {
            $this->error("Peran harus bernilai 'admin', 'tim', atau 'pimpinan'.");

            return self::FAILURE;
        }

        // Validasi Tim untuk peran tim
        $teamId = null;
        $teamLabel = '—';
        if ($role === 'tim') {
            if ($teamOption === null || trim((string) $teamOption) === '' || ! is_numeric($teamOption)) {
                $this->error('Peran tim wajib menyertakan opsi --tim={id}.');

                return self::FAILURE;
            }

            $team = Team::find((int) $teamOption);
            if (! $team) {
                $this->error("Tim dengan ID {$teamOption} tidak ditemukan.");

                return self::FAILURE;
            }

            $teamId = $team->id;
            $teamLabel = "{$team->nama} (ID: {$team->id})";
        }

        // Atur kata sandi (14 karakter acak bila kosong)
        $isGenerated = false;
        if (empty($password)) {
            $password = Str::password(14, letters: true, numbers: true, symbols: true, spaces: false);
            $isGenerated = true;
        } elseif (strlen((string) $password) < 8) {
            $this->error('Kata sandi minimal harus terdiri dari 8 karakter.');

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make((string) $password),
            'role' => $role,
            'team_id' => $teamId,
            'aktif' => true,
            'harus_ganti_password' => $isGenerated,
        ]);

        $appName = config('sopacak.nama', 'SOPACAK');
        $this->info("✓ [{$appName}] Akun pengguna berhasil dibuat!");
        $this->table(
            ['ID', 'Nama Lengkap', 'Alamat Email', 'Peran', 'Tim Kerja', 'Kata Sandi'],
            [[
                $user->id,
                $user->name,
                $user->email,
                $user->role,
                $teamLabel,
                $password.($isGenerated ? ' (Ditampilkan sekali)' : ''),
            ]]
        );

        if ($isGenerated) {
            $this->warn('Simpan kata sandi di atas sekarang. Kata sandi ini hanya ditampilkan sekali dan tidak dicatat di log.');
        }

        return self::SUCCESS;
    }
}
