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
        Schema::table('sop_activities', function (Blueprint $table) {
            $table->string('yes_side', 20)->nullable()->after('no_activity_id');
            $table->string('no_side', 20)->nullable()->after('yes_side');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sop_activities', function (Blueprint $table) {
            $table->dropColumn(['yes_side', 'no_side']);
        });
    }
};
