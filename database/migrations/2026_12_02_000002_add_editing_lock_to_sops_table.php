<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sops', function (Blueprint $table) {
            if (! Schema::hasColumn('sops', 'lock_version')) {
                $table->unsignedInteger('lock_version')
                    ->default(1)
                    ->after('current_version');
            }

            if (! Schema::hasColumn('sops', 'editing_by')) {
                $table->foreignId('editing_by')
                    ->nullable()
                    ->after('lock_version')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('sops', 'editing_at')) {
                $table->timestamp('editing_at')
                    ->nullable()
                    ->after('editing_by');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sops', function (Blueprint $table) {
            if (Schema::hasColumn('sops', 'editing_at')) {
                $table->dropColumn('editing_at');
            }

            if (Schema::hasColumn('sops', 'editing_by')) {
                $table->dropConstrainedForeignId('editing_by');
            }

            if (Schema::hasColumn('sops', 'lock_version')) {
                $table->dropColumn('lock_version');
            }
        });
    }
};
