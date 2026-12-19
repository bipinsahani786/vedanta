<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'role', 'password', 'referral_code', 'referred_by_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'temp_password_issued_at' => 'datetime',
        ];
    }

    protected static function booted()
    {
        static::creating(function ($user) {
            if (empty($user->getAttributes()['referral_code'] ?? null)) {
                $user->referral_code = self::generateUniqueReferralCode();
            }
        });
    }

    public static function generateUniqueReferralCode(): string
    {
        do {
            $code = 'VPA-REF-' . strtoupper(\Illuminate\Support\Str::random(6));
        } while (self::where('referral_code', $code)->exists());

        return $code;
    }

    public function getReferralCodeAttribute($value): ?string
    {
        if (empty($value)) {
            $value = self::generateUniqueReferralCode();
            if ($this->exists) {
                $this->forceFill(['referral_code' => $value])->saveQuietly();
            }
        }
        return $value;
    }

    public function getReferralLinkAttribute(): string
    {
        return url('/r/' . $this->referral_code);
    }

    public function profile()
    {
        return $this->hasOne(CandidateProfile::class);
    }

    public function applications()
    {
        return $this->hasMany(JobApplication::class, 'candidate_id');
    }

    public function employerProfile()
    {
        return $this->hasOne(EmployerProfile::class);
    }

    public function jobPosts()
    {
        return $this->hasMany(JobPost::class, 'user_id')->latest();
    }

    public function rating()
    {
        return $this->hasOne(CandidateRating::class, 'candidate_id');
    }

    public function paymentTransactions()
    {
        return $this->hasMany(PaymentTransaction::class, 'candidate_id');
    }

    public function referralWallet()
    {
        return $this->hasOne(ReferralWallet::class);
    }

    public function referralsMade()
    {
        return $this->hasMany(Referral::class, 'referrer_id')->latest();
    }

    public function referralReceived()
    {
        return $this->hasOne(Referral::class, 'referee_id');
    }

    public function referredBy()
    {
        return $this->belongsTo(User::class, 'referred_by_id');
    }

    public function referralTransactions()
    {
        return $this->hasMany(ReferralWalletTransaction::class, 'user_id')->latest();
    }

    public function referralEmailInvites()
    {
        return $this->hasMany(ReferralEmailInvite::class, 'referrer_id')->latest();
    }

    public function referralRedemptions()
    {
        return $this->hasMany(ReferralRedemption::class, 'user_id')->latest();
    }

    public function savedJobs()
    {
        return $this->hasMany(SavedJob::class, 'user_id')->latest();
    }

    public function crmFollowUps()
    {
        return $this->hasMany(CrmFollowUp::class, 'candidate_id')->latest();
    }

    public function latestFollowUp()
    {
        return $this->hasOne(CrmFollowUp::class, 'candidate_id')->latestOfMany();
    }

    public function openFollowUps()
    {
        return $this->hasMany(CrmFollowUp::class, 'candidate_id')->where('status', 'open');
    }

    public function serviceChargeInvoices()
    {
        return $this->hasMany(ServiceChargeInvoice::class, 'candidate_id');
    }

    public function scopeWithPendingPlanDues($query)
    {
        return $query->where(function ($pq) {
            $pq->whereHas('serviceChargeInvoices', fn ($iq) => $iq->unpaid()->planBalanceOnly())
                ->orWhereHas('profile', function ($pr) {
                    $pr->where('is_fee_paid', false)
                        ->where('plan_type', 'standard')
                        ->where(function ($f) {
                            $f->where('initial_fee_paid', true)
                                ->orWhere('paid_amount', '>=', 500)
                                ->orWhere('pending_amount', '>', 0);
                        });
                })
                ->orWhere(function ($legacy) {
                    $legacy->whereHas('profile', fn ($pr) => $pr->where('is_fee_paid', false)->where('pending_amount', '>', 0))
                        ->whereDoesntHave('serviceChargeInvoices', fn ($iq) => $iq->unpaid()->serviceChargeOnly());
                });
        });
    }

    public function scopeWithPendingServiceChargeDues($query)
    {
        return $query->where(function ($sq) {
            $sq->whereHas('serviceChargeInvoices', fn ($iq) => $iq->unpaid()->serviceChargeOnly())
                ->orWhereHas('profile', fn ($pr) => $pr->where('is_fee_paid', true)->where('pending_amount', '>', 0));
        });
    }

    public function scopeWithAnyPendingDues($query)
    {
        return $query->where(function ($dq) {
            $dq->withPendingPlanDues()
                ->orWhere(fn ($sub) => $sub->withPendingServiceChargeDues());
        });
    }

    /**
     * Separate remaining plan balance dues from placement service charge invoice dues.
     *
     * @return array{plan_due: float, service_charge_due: float, total_due: float}
     */
    public function duesBreakdown(): array
    {
        $profile = $this->profile;
        $unpaidInvoices = $this->relationLoaded('serviceChargeInvoices')
            ? $this->serviceChargeInvoices->whereIn('status', ['pending', 'overdue'])
            : $this->serviceChargeInvoices()->unpaid()->get();

        $planBalanceInvoices = $unpaidInvoices->filter(
            fn ($inv) => $inv->description === ServiceChargeInvoice::PLAN_BALANCE_DESCRIPTION
        );
        $serviceChargeInvoices = $unpaidInvoices->reject(
            fn ($inv) => $inv->description === ServiceChargeInvoice::PLAN_BALANCE_DESCRIPTION
        );

        $serviceChargeDue = (float) $serviceChargeInvoices->sum(fn ($inv) => $inv->net_amount);

        $planDue = 0.0;
        if ($planBalanceInvoices->isNotEmpty()) {
            $planDue = (float) $planBalanceInvoices->sum(fn ($inv) => $inv->net_amount);
        } elseif ($profile && ! $profile->is_fee_paid) {
            if ($profile->plan_type === 'standard' && ($profile->initial_fee_paid || ($profile->paid_amount ?? 0) >= 500 || ($profile->pending_amount ?? 0) > 0)) {
                $planDue = (float) max(0, 500 - max(0, (float) ($profile->paid_amount ?? 0) - 500));
                if ($planDue <= 0 && ($profile->pending_amount ?? 0) > $serviceChargeDue) {
                    $planDue = (float) ($profile->pending_amount - $serviceChargeDue);
                }
            } elseif (($profile->pending_amount ?? 0) > $serviceChargeDue) {
                $planDue = (float) ($profile->pending_amount - $serviceChargeDue);
            }
        }

        if ($serviceChargeDue <= 0 && $profile && $profile->is_fee_paid && ($profile->pending_amount ?? 0) > 0) {
            $serviceChargeDue = (float) $profile->pending_amount;
        }

        return [
            'plan_due' => round($planDue, 2),
            'service_charge_due' => round($serviceChargeDue, 2),
            'total_due' => round($planDue + $serviceChargeDue, 2),
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isEmployer(): bool
    {
        return $this->role === 'employer';
    }

    public function isCandidate(): bool
    {
        return $this->role === 'candidate';
    }

    public function requiresPasswordChange(): bool
    {
        return array_key_exists('must_change_password', $this->getAttributes())
            && (bool) $this->must_change_password;
    }

    /**
     * Store only a one-way hash of the temporary password and require rotation on next login.
     */
    public function issueTemporaryPassword(string $plainTemporaryPassword): void
    {
        $updates = [
            'password' => \Illuminate\Support\Facades\Hash::make($plainTemporaryPassword),
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'must_change_password')) {
            $updates['must_change_password'] = true;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'temp_password_issued_at')) {
            $updates['temp_password_issued_at'] = now();
        }

        $this->forceFill($updates)
            ->setRememberToken(\Illuminate\Support\Str::random(60));
        $this->save();
    }

    /**
     * Hash and persist a user-chosen password and clear any temporary password lock.
     */
    public function completePasswordUpdate(string $newPlainPassword): void
    {
        $updates = [
            'password' => \Illuminate\Support\Facades\Hash::make($newPlainPassword),
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'must_change_password')) {
            $updates['must_change_password'] = false;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'password_changed_at')) {
            $updates['password_changed_at'] = now();
        }

        $this->forceFill($updates)
            ->setRememberToken(\Illuminate\Support\Str::random(60));
        $this->save();
    }

    protected ?array $jobAccessStatusCache = null;

    /**
     * Check if a candidate currently holds a completed registration and active paid plan.
     */
    public function hasEligibleActiveRegistration(): bool
    {
        if (! $this->isCandidate() || ! $this->profile) {
            return false;
        }

        return $this->profile->isRegistrationCompleted() && $this->profile->is_plan_active;
    }

    /**
     * Clear the per-request job access status cache (e.g. after submitting a new request).
     */
    public function clearJobAccessCache(): void
    {
        $this->jobAccessStatusCache = null;
    }

    /**
     * Return cached CandidateJobAccessRequest status ('pending', 'approved', 'declined') or null.
     */
    public function jobAccessRequestStatusFor(JobPost $job): ?string
    {
        if (! $this->isCandidate()) {
            return null;
        }

        if ($this->jobAccessStatusCache === null) {
            $this->jobAccessStatusCache = [];
            if (\Illuminate\Support\Facades\Schema::hasTable('candidate_job_access_requests')) {
                $this->jobAccessStatusCache = CandidateJobAccessRequest::where('candidate_user_id', $this->id)
                    ->pluck('status', 'job_post_id')
                    ->all();
            }
        }

        return $this->jobAccessStatusCache[$job->id] ?? null;
    }

    public function canViewJobProtectedDetails(?JobPost $job = null): bool
    {
        // Admins can always see details
        if ($this->isAdmin()) {
            return true;
        }

        // Employer who owns the job can see details
        if ($this->isEmployer() && $job && $job->user_id === $this->id) {
            return true;
        }

        // Candidates see school name & exact location only with an active paid registration AND explicit Admin approval for this job
        if ($this->isCandidate()) {
            if (! $job || ! $this->hasEligibleActiveRegistration()) {
                return false;
            }

            return $this->jobAccessRequestStatusFor($job) === CandidateJobAccessRequest::STATUS_APPROVED;
        }

        return false;
    }
}
