<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\TemporaryPassword;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ResetUserPasswordCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sop:user-password
                            {email : Alamat surel akun pengguna yang akan direset kata sandinya}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset kata sandi pengguna menjadi acak 14 karakter dan wajib ganti saat login';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        $user = User::where('email', $email)->first();
        if (! $user) {
            $this->error("Pengguna dengan email '{$email}' tidak ditemukan.");

            return self::FAILURE;
        }

        $tempPassword = TemporaryPassword::generate(14);

        $user->forceFill([
            'password' => Hash::make($tempPassword),
            'harus_ganti_password' => true,
            'remember_token' => Str::random(60),
        ])->save();

        $this->info("✓ Kata sandi untuk '{$user->email}' berhasil direset.");
        $this->table(
            ['Email', 'Password Sementara', 'Wajib Ganti'],
            [[$user->email, $tempPassword, 'Ya']]
        );
        $this->warn('Password sementara hanya ditampilkan sekali dan tidak dicatat di log.');

        return self::SUCCESS;
    }
}
