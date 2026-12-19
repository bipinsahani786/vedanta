<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('candidate_job_access_requests')) {
            Schema::create('candidate_job_access_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('candidate_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('job_post_id')->constrained('job_posts')->cascadeOnDelete();
                $table->string('status', 32)->default('pending');
                $table->text('candidate_note')->nullable();
                $table->text('admin_notes')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->unique(['candidate_user_id', 'job_post_id'], 'cand_job_access_unique');
                $table->index(['status', 'updated_at'], 'cand_job_access_status_idx');
            });
        }

        // 1. Backfill any candidate whose MANUAL_* registration_fee transaction succeeded
        // while PaymentFulfillmentService skipped updating candidate_profiles.
        if (Schema::hasTable('payment_transactions') && Schema::hasTable('candidate_profiles')) {
            $manualCandidateIds = DB::table('payment_transactions')
                ->where('status', 'success')
                ->where('type', 'registration_fee')
                ->where('transaction_id', 'like', 'MANUAL_%')
                ->whereNotNull('candidate_id')
                ->distinct()
                ->pluck('candidate_id');

            foreach ($manualCandidateIds as $candidateId) {
                $profile = DB::table('candidate_profiles')->where('user_id', $candidateId)->first();
                if (! $profile) {
                    continue;
                }

                // Skip profiles that were explicitly refunded unless paid amount is still 0 and no refund recorded
                $refundedAmount = (float) ($profile->refunded_amount ?? 0);
                if ($refundedAmount > 0 && empty($profile->initial_fee_paid) && empty($profile->is_fee_paid)) {
                    continue;
                }

                $regTxns = DB::table('payment_transactions')
                    ->where('candidate_id', $candidateId)
                    ->where('type', 'registration_fee')
                    ->where('status', 'success')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->get();

                if ($regTxns->isEmpty()) {
                    continue;
                }

                $sumAmount = (float) $regTxns->sum('amount');
                $latestTxn = $regTxns->first();
                $gatewayData = is_string($latestTxn->gateway_response)
                    ? json_decode($latestTxn->gateway_response, true)
                    : (array) $latestTxn->gateway_response;
                $requestedPlan = is_array($gatewayData) ? ($gatewayData['plan_type'] ?? null) : null;

                $needsRepair = empty($profile->initial_fee_paid)
                    || ((float) ($profile->paid_amount ?? 0) < $sumAmount && $refundedAmount <= 0)
                    || (($sumAmount >= 999 || $requestedPlan === 'premium') && empty($profile->is_fee_paid));

                if (! $needsRepair) {
                    continue;
                }

                $isPremium = $sumAmount >= 999 || $requestedPlan === 'premium';
                $effectivePaid = max((float) ($profile->paid_amount ?? 0), $isPremium ? max(1000.0, $sumAmount) : $sumAmount);
                $hasDetails = ! empty($profile->is_profile_complete)
                    && ! empty($profile->date_of_birth)
                    && ! empty($profile->address)
                    && ! empty($profile->highest_qualification_id)
                    && ! empty($profile->category_id)
                    && ! empty($profile->subject_id);

                $updateFields = [
                    'initial_fee_paid' => true,
                    'is_fee_paid' => $isPremium ? true : (bool) $profile->is_fee_paid,
                    'plan_type' => $isPremium ? 'premium' : ($requestedPlan ?: 'standard'),
                    'total_allowed_applications' => max(
                        (int) ($profile->total_allowed_applications ?? 0),
                        $isPremium ? 3 : 2
                    ),
                    'paid_amount' => $effectivePaid,
                    'pending_amount' => $isPremium ? 0 : max(0.0, 1000.0 - $effectivePaid),
                    'payment_id' => $profile->payment_id ?: $latestTxn->transaction_id,
                    'plan_started_at' => $profile->plan_started_at ?: $latestTxn->created_at,
                    'updated_at' => now(),
                ];

                if ($hasDetails && empty($profile->registration_completed_at)) {
                    $updateFields['registration_completed_at'] = now();
                }

                DB::table('candidate_profiles')
                    ->where('id', $profile->id)
                    ->update($updateFields);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_job_access_requests');
    }
};
