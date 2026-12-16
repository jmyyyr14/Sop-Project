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
        if (! Schema::hasTable('team_user')) {
            Schema::create('team_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->cascadeOnDelete();
                $table->foreignId('team_id')
                    ->constrained('teams')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['user_id', 'team_id']);
            });
        }

        DB::table('users')
            ->whereNotNull('team_id')
            ->select(['id', 'team_id'])
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                $now = now();
                $inserts = [];

                foreach ($rows as $row) {
                    $inserts[] = [
                        'user_id' => $row->id,
                        'team_id' => $row->team_id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if (! empty($inserts)) {
                    DB::table('team_user')->insertOrIgnore($inserts);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('team_user');
    }
};
