<?php

namespace App\Console\Commands;

use App\Models\Team;
use App\Models\User;
use Illuminate\Console\Command;

class AssignUserTeamCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sop:user-tim
                            {email : Alamat surel akun pengguna}
                            {team_id : ID tim kerja tujuan}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menghubungkan akun pengguna ke tim kerja tertentu';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $teamIdArg = $this->argument('team_id');

        $user = User::where('email', $email)->first();
        if (! $user) {
            $this->error("Pengguna dengan email '{$email}' tidak ditemukan.");

            return self::FAILURE;
        }

        if (! is_numeric($teamIdArg)) {
            $this->error('ID tim harus berupa angka.');

            return self::FAILURE;
        }

        $team = Team::find((int) $teamIdArg);
        if (! $team) {
            $this->error("Tim dengan ID {$teamIdArg} tidak ditemukan.");

            return self::FAILURE;
        }

        $user->team_id = $team->id;
        if ($user->role === 'pegawai') {
            $user->role = 'tim';
        }
        $user->save();

        $this->info("✓ Akun '{$user->email}' berhasil dihubungkan ke tim '{$team->nama}' (ID: {$team->id}).");

        return self::SUCCESS;
    }
}
