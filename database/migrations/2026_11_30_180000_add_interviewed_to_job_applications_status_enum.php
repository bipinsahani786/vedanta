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
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE job_applications MODIFY COLUMN status ENUM('applied', 'interviewed', 'shortlisted', 'rejected', 'hired', 'hold') NOT NULL DEFAULT 'applied'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::table('job_applications')
                ->where('status', 'interviewed')
                ->update(['status' => 'shortlisted']);

            DB::statement("ALTER TABLE job_applications MODIFY COLUMN status ENUM('applied', 'shortlisted', 'rejected', 'hired', 'hold') NOT NULL DEFAULT 'applied'");
        }
    }
};
