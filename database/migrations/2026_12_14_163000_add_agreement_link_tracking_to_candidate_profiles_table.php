<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidate_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('candidate_profiles', 'agreement_link_sent_at')) {
                $table->timestamp('agreement_link_sent_at')->nullable()->after('agreement_id');
            }
            if (! Schema::hasColumn('candidate_profiles', 'agreement_link_sent_by')) {
                $table->unsignedBigInteger('agreement_link_sent_by')->nullable()->after('agreement_link_sent_at');
            }
            if (! Schema::hasColumn('candidate_profiles', 'agreement_link_sent_count')) {
                $table->unsignedInteger('agreement_link_sent_count')->default(0)->after('agreement_link_sent_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('candidate_profiles', function (Blueprint $table) {
            foreach (['agreement_link_sent_count', 'agreement_link_sent_by', 'agreement_link_sent_at'] as $col) {
                if (Schema::hasColumn('candidate_profiles', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
