<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ToggleUserActiveCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sop:user-aktif
                            {email : Alamat surel akun pengguna}
                            {status : Status aktif (1 untuk aktif, 0 untuk nonaktif)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mengaktifkan (1) atau menonaktifkan (0) akun pengguna';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $statusArg = trim((string) $this->argument('status'));

        if (! in_array($statusArg, ['0', '1'], true)) {
            $this->error('Status harus bernilai 1 (aktif) atau 0 (nonaktif).');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            $this->error("Pengguna dengan email '{$email}' tidak ditemukan.");

            return self::FAILURE;
        }

        $aktif = $statusArg === '1';
        $user->forceFill(['aktif' => $aktif])->save();

        $label = $aktif ? 'diaktifkan' : 'dinonaktifkan';
        $this->info("✓ Akun '{$user->email}' berhasil {$label}.");

        return self::SUCCESS;
    }
}
