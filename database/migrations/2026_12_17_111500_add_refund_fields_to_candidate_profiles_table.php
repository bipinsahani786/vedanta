<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidate_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('candidate_profiles', 'refunded_amount')) {
                $table->decimal('refunded_amount', 10, 2)->default(0)->after('paid_amount');
            }
            if (! Schema::hasColumn('candidate_profiles', 'refund_reason')) {
                $table->string('refund_reason', 500)->nullable()->after('refunded_amount');
            }
            if (! Schema::hasColumn('candidate_profiles', 'refunded_at')) {
                $table->timestamp('refunded_at')->nullable()->after('refund_reason');
            }
            if (! Schema::hasColumn('candidate_profiles', 'refunded_by')) {
                $table->unsignedBigInteger('refunded_by')->nullable()->after('refunded_at');
            }
        });

        // Backfill email verification for existing Direct Checkout / already-paid candidates
        try {
            if (Schema::hasTable('payment_transactions') && Schema::hasTable('users')) {
                $directUserIds = DB::table('payment_transactions')
                    ->where(function ($q) {
                        $q->where('status', 'success')
                            ->orWhere('gateway_response', 'like', '%direct_pricing_checkout%');
                    })
                    ->pluck('candidate_id')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                if (! empty($directUserIds)) {
                    DB::table('users')
                        ->whereIn('id', $directUserIds)
                        ->whereNull('email_verified_at')
                        ->update(['email_verified_at' => now()]);
                }
            }
        } catch (\Throwable $e) {
            // Do not fail migration on optional backfill
        }
    }

    public function down(): void
    {
        Schema::table('candidate_profiles', function (Blueprint $table) {
            foreach (['refunded_by', 'refunded_at', 'refund_reason', 'refunded_amount'] as $col) {
                if (Schema::hasColumn('candidate_profiles', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
