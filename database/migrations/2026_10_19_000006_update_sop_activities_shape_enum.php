<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            // Step 1: Temporarily expand the enum to accept both old and new values
            DB::statement("ALTER TABLE sop_activities MODIFY COLUMN shape ENUM('start_end', 'start', 'end', 'process', 'decision') NOT NULL DEFAULT 'process'");

            // Step 2: Migrate old 'start_end' data to 'start' or 'end'
            DB::statement("UPDATE sop_activities SET shape = 'start' WHERE shape = 'start_end' AND urutan = 1");
            DB::statement("UPDATE sop_activities SET shape = 'end' WHERE shape = 'start_end'");

            // Step 3: Narrow the enum to the final set of values
            DB::statement("ALTER TABLE sop_activities MODIFY COLUMN shape ENUM('start', 'end', 'process', 'decision') NOT NULL DEFAULT 'process'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE sop_activities MODIFY COLUMN shape ENUM('start_end', 'start', 'end', 'process', 'decision') NOT NULL DEFAULT 'process'");
            DB::statement("UPDATE sop_activities SET shape = 'start_end' WHERE shape IN ('start', 'end')");
            DB::statement("ALTER TABLE sop_activities MODIFY COLUMN shape ENUM('start_end', 'process', 'decision') NOT NULL DEFAULT 'process'");
        }
    }
};
