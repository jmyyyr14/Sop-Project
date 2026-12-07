<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'team_id')) {
                $table->foreignId('team_id')
                    ->nullable()
                    ->after('role')
                    ->constrained('teams')
                    ->nullOnDelete();
                $table->index('team_id');
            }

            if (! Schema::hasColumn('users', 'aktif')) {
                $table->boolean('aktif')->default(true)->after('team_id');
            }

            if (! Schema::hasColumn('users', 'terakhir_masuk')) {
                $table->timestamp('terakhir_masuk')->nullable()->after('aktif');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'pegawai', 'tim', 'pimpinan') NOT NULL DEFAULT 'tim'");
        } elseif (DB::getDriverName() === 'sqlite') {
            $tableSql = (string) (DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'users'")->sql ?? '');
            if (str_contains($tableSql, 'pegawai')) {
                Schema::disableForeignKeyConstraints();
                Schema::table('users', function (Blueprint $table) {
                    $table->string('role', 20)->default('tim')->change();
                });
                Schema::enableForeignKeyConstraints();
            }
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 20)->default('tim')->change();
            });
        }

        DB::table('users')
            ->where('role', 'pegawai')
            ->update(['role' => 'tim']);

        Schema::table('sops', function (Blueprint $table) {
            if (! Schema::hasColumn('sops', 'owner_team_id')) {
                $table->foreignId('owner_team_id')
                    ->nullable()
                    ->after('team_id')
                    ->constrained('teams')
                    ->nullOnDelete();
                $table->index('owner_team_id');
            }
        });

        $userTeamMap = DB::table('users')
            ->whereNotNull('team_id')
            ->pluck('team_id', 'id');

        DB::table('sops')
            ->select(['id', 'user_id', 'team_id', 'owner_team_id', 'kategori'])
            ->chunkById(200, function ($rows) use ($userTeamMap) {
                foreach ($rows as $row) {
                    if ($row->owner_team_id !== null) {
                        continue;
                    }

                    $kategori = $row->kategori ?? 'reguler';
                    if ($kategori === 'inovasi') {
                        $ownerTeamId = $row->user_id ? ($userTeamMap[$row->user_id] ?? null) : null;
                    } else {
                        $ownerTeamId = $row->team_id;
                    }

                    if ($ownerTeamId !== null) {
                        DB::table('sops')
                            ->where('id', $row->id)
                            ->update(['owner_team_id' => $ownerTeamId]);
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('sops', 'owner_team_id')) {
            Schema::table('sops', function (Blueprint $table) {
                $table->dropForeign(['owner_team_id']);
                $table->dropIndex(['owner_team_id']);
                $table->dropColumn('owner_team_id');
            });
        }

        if (Schema::hasColumn('users', 'terakhir_masuk')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('terakhir_masuk');
            });
        }

        if (Schema::hasColumn('users', 'aktif')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('aktif');
            });
        }

        if (Schema::hasColumn('users', 'team_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['team_id']);
                $table->dropIndex(['team_id']);
                $table->dropColumn('team_id');
            });
        }
    }
};
