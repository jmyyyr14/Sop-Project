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
        // 1. Create teams table
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->enum('jenis', ['teknis', 'non_teknis']);
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // 2. Add team_id and kategori to sops table
        Schema::table('sops', function (Blueprint $table) {
            $table->foreignId('team_id')
                ->nullable()
                ->after('user_id')
                ->constrained('teams')
                ->nullOnDelete();

            $table->enum('kategori', ['reguler', 'inovasi'])
                ->default('reguler')
                ->after('status');

            $table->index('team_id');
            $table->index('kategori');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sops', function (Blueprint $table) {
            $table->dropForeign(['team_id']);
            $table->dropIndex(['team_id']);
            $table->dropIndex(['kategori']);
            $table->dropColumn(['team_id', 'kategori']);
        });

        Schema::dropIfExists('teams');
    }
};
