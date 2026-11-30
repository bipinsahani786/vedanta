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
        Schema::table('job_posts', function (Blueprint $table) {
            if (! Schema::hasColumn('job_posts', 'vacancy_status')) {
                $table->enum('vacancy_status', ['live', 'under_review', 'interview_ongoing', 'on_hold', 'hired_filled'])
                    ->default('live')
                    ->after('status');
            }
            if (! Schema::hasColumn('job_posts', 'vacancy_status_updated_at')) {
                $table->timestamp('vacancy_status_updated_at')
                    ->nullable()
                    ->after('vacancy_status');
            }
        });

        // Backfill any pre-existing records cleanly to 'live' so live site vacancies remain unaffected.
        DB::table('job_posts')
            ->whereNull('vacancy_status')
            ->update(['vacancy_status' => 'live']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_posts', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('job_posts', 'vacancy_status_updated_at')) {
                $cols[] = 'vacancy_status_updated_at';
            }
            if (Schema::hasColumn('job_posts', 'vacancy_status')) {
                $cols[] = 'vacancy_status';
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
