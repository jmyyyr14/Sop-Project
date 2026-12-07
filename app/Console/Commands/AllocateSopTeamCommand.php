<?php

namespace App\Console\Commands;

use App\Models\Sop;
use App\Models\Team;
use App\Support\Cover;
use Illuminate\Console\Command;

class AllocateSopTeamCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sop:sop-alokasi
                            {sop_id : ID SOP yang akan dialokasikan}
                            {team_id : ID tim kerja pemilik SOP}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mengisi owner_team_id (dan team_id untuk SOP reguler tanpa tim) pada SOP';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $sopIdArg = $this->argument('sop_id');
        $teamIdArg = $this->argument('team_id');

        if (! is_numeric($sopIdArg) || ! is_numeric($teamIdArg)) {
            $this->error('sop_id dan team_id harus berupa angka.');

            return self::FAILURE;
        }

        $sop = Sop::withoutGlobalScopes()->withTrashed()->find((int) $sopIdArg);
        if (! $sop) {
            $this->error("SOP dengan ID {$sopIdArg} tidak ditemukan.");

            return self::FAILURE;
        }

        $team = Team::find((int) $teamIdArg);
        if (! $team) {
            $this->error("Tim dengan ID {$teamIdArg} tidak ditemukan.");

            return self::FAILURE;
        }

        $sop->owner_team_id = $team->id;

        if (! $sop->isInovasi() && $sop->team_id === null) {
            $sop->team_id = $team->id;
            if (trim((string) $sop->bagian_tim_kerja) === '') {
                $sop->bagian_tim_kerja = Cover::namaTimTampil($team->nama);
            }
        }

        $sop->save();

        $this->info("✓ SOP #{$sop->id} berhasil dialokasikan ke tim '{$team->nama}' (ID: {$team->id}).");

        return self::SUCCESS;
    }
}
