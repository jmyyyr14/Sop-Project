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
            $table->unsignedInteger('revising_from_version')->nullable()->after('current_version');
        });

        Schema::table('sop_revisions', function (Blueprint $table) {
            $table->string('action')->default('created')->after('version');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sops', function (Blueprint $table) {
            $table->dropColumn('revising_from_version');
        });

        Schema::table('sop_revisions', function (Blueprint $table) {
            $table->dropColumn('action');
        });
    }
};
