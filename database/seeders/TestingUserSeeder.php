<?php

namespace Database\Seeders;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TestingUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $accounts = [
            [
                'email' => 'sosial2@uji.test',
                'name' => 'Rekan Sosial',
                'team_pattern' => '%Statistik Sosial%',
            ],
            [
                'email' => 'produksi1@uji.test',
                'name' => 'Rekan Produksi',
                'team_pattern' => '%Statistik Produksi%',
            ],
            [
                'email' => 'distribusi1@uji.test',
                'name' => 'Rekan Distribusi',
                'team_pattern' => '%Statistik Distribusi%',
            ],
            [
                'email' => 'sosial4@uji.test',
                'name' => 'Rekan Ganteng Sosial',
                'team_pattern' => '%Statistik Sosial%',
            ],
        ];

        $teamIds = [];

        foreach ($accounts as $account) {
            $pattern = $account['team_pattern'];

            if (! array_key_exists($pattern, $teamIds)) {
                $teamIds[$pattern] = Team::where('nama', 'like', $pattern)->value('id');
            }

            User::firstOrNew(['email' => $account['email']])
                ->forceFill([
                    'name' => $account['name'],
                    'password' => Hash::make('Uji-Password-12345'),
                    'role' => 'tim',
                    'team_id' => $teamIds[$pattern],
                    'aktif' => true,
                    'harus_ganti_password' => false,
                    'email_verified_at' => now(),
                ])
                ->save();
        }
    }
}
