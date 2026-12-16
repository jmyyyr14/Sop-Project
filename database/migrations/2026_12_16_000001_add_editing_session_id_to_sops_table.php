<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sops', 'editing_session_id')) {
            Schema::table('sops', function (Blueprint $table) {
                $table->string('editing_session_id', 100)->nullable()->after('editing_by');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sops', 'editing_session_id')) {
            Schema::table('sops', function (Blueprint $table) {
                $table->dropColumn('editing_session_id');
            });
        }
    }
};
