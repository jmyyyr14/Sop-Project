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
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'harus_ganti_password')) {
                $table->boolean('harus_ganti_password')->default(false)->after('aktif');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'harus_ganti_password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('harus_ganti_password');
            });
        }
    }
};
