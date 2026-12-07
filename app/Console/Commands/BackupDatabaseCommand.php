<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BackupDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sop:backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mencadangkan database aplikasi ke folder storage/app/backups';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $appName = config('sopacak.nama', 'SOPACAK');
        $backupDir = storage_path('app/backups');

        if (! is_dir($backupDir)) {
            @mkdir($backupDir, 0755, true);
        }

        $timestamp = now()->format('Y-m-d_H-i-s');
        $filename = "sopacak-backup-{$timestamp}.sql";
        $filePath = $backupDir.DIRECTORY_SEPARATOR.$filename;

        $lines = [
            "-- {$appName} Database Backup",
            '-- Generated at: '.now()->toIso8601String(),
            '',
        ];

        try {
            $tables = Schema::getTableListing();
            foreach ($tables as $table) {
                $rows = DB::table($table)->get();
                $lines[] = "-- Table: {$table} (".$rows->count().' rows)';
                foreach ($rows as $row) {
                    $data = (array) $row;
                    $columns = array_map(fn ($col) => '`'.str_replace('`', '``', (string) $col).'`', array_keys($data));
                    $values = array_map(function ($val) {
                        if ($val === null) {
                            return 'NULL';
                        }

                        return "'".addslashes((string) $val)."'";
                    }, array_values($data));

                    $lines[] = sprintf(
                        'INSERT INTO `%s` (%s) VALUES (%s);',
                        $table,
                        implode(', ', $columns),
                        implode(', ', $values)
                    );
                }
                $lines[] = '';
            }

            file_put_contents($filePath, implode("\n", $lines));

            $this->info("✓ [{$appName}] Pencadangan database berhasil disimpan: {$filename}");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("✖ [{$appName}] Gagal mencadangkan database: ".$e->getMessage());

            return self::FAILURE;
        }
    }
}
