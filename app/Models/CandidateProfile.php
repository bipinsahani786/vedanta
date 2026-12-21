<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\CandidateProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CandidateProfile extends Model
{
    /** @use HasFactory<CandidateProfileFactory> */
    use HasFactory;

    protected $guarded = [];

    protected static function booted()
    {
        static::creating(function ($profile) {
            if (empty($profile->vpa_id)) {
                $year = date('Y');
                $lastProfile = self::where('vpa_id', 'like', "VPA-{$year}-%")->orderBy('id', 'desc')->first();
                $nextSequence = 1;
                if ($lastProfile && $lastProfile->vpa_id) {
                    $parts = explode('-', $lastProfile->vpa_id);
                    if (count($parts) === 3) {
                        $nextSequence = intval($parts[2]) + 1;
                    }
                }
                $profile->vpa_id = sprintf('VPA-%s-%03d', $year, $nextSequence);
            }
        });

        static::updating(function ($profile) {
            if ($profile->is_agreement_signed && empty($profile->agreement_id)) {
                if (! empty($profile->vpa_id)) {
                    $profile->agreement_id = str_replace('VPA-', 'VPA-AGR-', $profile->vpa_id);
                    // Ensure CAN is replaced if it exists
                    $profile->agreement_id = str_replace('VPA-AGR-CAN-', 'VPA-AGR-', $profile->agreement_id);
                } else {
                    $profile->agreement_id = 'VPA-AGR-'.date('Y').'-'.str_pad($profile->id, 6, '0', STR_PAD_LEFT);
                }
            }
        });
    }

    public function ensureIdsAssigned(): void
    {
        $dirty = false;
        $year = $this->created_at ? $this->created_at->format('Y') : date('Y');

        if (empty($this->vpa_id)) {
            $lastProfile = self::where('vpa_id', 'like', "VPA-{$year}-%")->orderBy('id', 'desc')->first();
            $nextSequence = 1;
            if ($lastProfile && $lastProfile->vpa_id) {
                $parts = explode('-', $lastProfile->vpa_id);
                if (count($parts) === 3 && is_numeric($parts[2])) {
                    $nextSequence = intval($parts[2]) + 1;
                }
            }
            $this->vpa_id = sprintf('VPA-%s-%03d', $year, $nextSequence);
            $dirty = true;
        }

        $isSigned = $this->is_agreement_signed
            || ! empty($this->signature_data)
            || ! empty($this->signature_date_time)
            || $this->is_manual_agreement;

        if ($isSigned) {
            if (! $this->is_agreement_signed) {
                $this->is_agreement_signed = true;
                $dirty = true;
            }
            if (empty($this->agreement_id)) {
                $this->agreement_id = str_replace('VPA-', 'VPA-AGR-', $this->vpa_id);
                $dirty = true;
            }
        }

        if ($dirty) {
            $this->saveQuietly();
        }
    }

    protected $casts = [
        'date_of_birth' => 'date',
        'is_profile_complete' => 'boolean',
        'is_agreement_signed' => 'boolean',
        'is_fee_paid' => 'boolean',
        'is_verified' => 'boolean',
        'school_discovery_visible' => 'boolean',
        'is_best_profile' => 'boolean',
        'registration_completed_at' => 'datetime',
        'signature_date_time' => 'datetime',
        'plan_started_at' => 'datetime',
        'agreement_signed_at' => 'datetime',
        'agreement_link_sent_at' => 'datetime',
    ];

    /**
     * Resolve the public identifier/name shown to schools on discovery cards.
     */
    public function resolveSchoolDisplayName(bool $canViewFullProfile = false, ?string $rawName = null): string
    {
        $name = trim((string) ($rawName ?: $this->user?->name ?: 'Candidate'));
        $vpa = $this->vpa_id ?: ('VPA-CAN-' . str_pad((string) ($this->user_id ?: $this->id), 4, '0', STR_PAD_LEFT));
        $mode = $this->school_display_mode ?: 'vpa_id';

        if ($canViewFullProfile || $mode === 'full_name') {
            return $name;
        }

        if ($mode === 'masked_name') {
            $parts = preg_split('/\s+/', $name) ?: [];
            $maskedParts = array_map(function ($word) {
                $len = mb_strlen($word);
                if ($len <= 1) {
                    return $word . '*';
                }

                return mb_substr($word, 0, 1) . str_repeat('*', min(3, $len - 1));
            }, $parts);

            return trim(implode(' ', $maskedParts)) . " ({$vpa})";
        }

        return $vpa;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getIsManualAgreementAttribute(): bool
    {
        return ! empty($this->agreement_pdf_path) && (
            str_contains($this->agreement_pdf_path, 'admin_uploaded') ||
            str_contains($this->agreement_pdf_path, 'manual') ||
            (! empty($this->manual_agreement_path) && $this->agreement_pdf_path === $this->manual_agreement_path)
        );
    }

    public function getHasUploadedManualBackupAttribute(): bool
    {
        return ! empty($this->manual_agreement_path) &&
            Storage::disk('public')->exists($this->manual_agreement_path);
    }

    /**
     * True when Admin sent a fresh agreement link after the candidate's last signature.
     */
    public function getNeedsAgreementResignAttribute(): bool
    {
        if (empty($this->agreement_link_sent_at)) {
            return false;
        }

        $lastSigned = $this->agreement_signed_at ?: $this->signature_date_time;
        if (! $lastSigned) {
            return true;
        }

        return Carbon::parse($this->agreement_link_sent_at)->gt(Carbon::parse($lastSigned));
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function specialization()
    {
        return $this->belongsTo(Specialization::class);
    }

    public function highestQualification()
    {
        return $this->belongsTo(Qualification::class, 'highest_qualification_id');
    }

    public function preferredState()
    {
        return $this->belongsTo(State::class, 'preferred_state_id');
    }

    public function preferredCity()
    {
        return $this->belongsTo(City::class, 'preferred_city_id');
    }

    public function getAgreementSignedAtAttribute()
    {
        if (! empty($this->attributes['agreement_signed_at'])) {
            return $this->asDateTime($this->attributes['agreement_signed_at']);
        }

        return $this->signature_date_time;
    }

    public function setAgreementSignedAtAttribute($value)
    {
        $dt = $value ? $this->fromDateTime($value) : null;
        if (array_key_exists('agreement_signed_at', $this->attributes)) {
            $this->attributes['agreement_signed_at'] = $dt;
        }
        $this->attributes['signature_date_time'] = $dt;
    }

    public function hasCompletedProfileDetails(): bool
    {
        if (! $this->is_profile_complete) {
            return false;
        }

        return ! empty($this->date_of_birth)
            && ! empty($this->address)
            && ! empty($this->highest_qualification_id)
            && ! empty($this->category_id)
            && ! empty($this->subject_id);
    }

    public function getPendingReasonAttribute()
    {
        if ($this->isRegistrationCompleted()) {
            return 'Completed';
        }
        $hasAgreement = (bool) (
            $this->is_agreement_signed ||
            ! empty($this->signature_date_time) ||
            ! empty($this->agreement_signed_at) ||
            ! empty($this->agreement_pdf_path) ||
            $this->is_manual_agreement
        );
        if (! $hasAgreement) {
            return 'Pending Agreement Upload';
        }
        if (! $this->has_paid_plan) {
            return 'Pending Registration Fee';
        }
        if (! $this->hasCompletedProfileDetails()) {
            return 'Pending Profile Completion';
        }

        return 'Completed';
    }

    public function getPendingActionUrlAttribute()
    {
        if ($this->isRegistrationCompleted()) {
            return route('candidate.dashboard');
        }
        $hasAgreement = (bool) (
            $this->is_agreement_signed ||
            ! empty($this->signature_date_time) ||
            ! empty($this->agreement_signed_at) ||
            ! empty($this->agreement_pdf_path) ||
            $this->is_manual_agreement
        );
        if (! $hasAgreement) {
            return route('candidate.wizard', ['step' => $this->is_terms_agreed ? 2 : 1]);
        }
        if (! $this->has_paid_plan) {
            return route('candidate.wizard', ['step' => 3]);
        }
        if (! $this->hasCompletedProfileDetails()) {
            return route('candidate.wizard', ['step' => 4]);
        }

        return route('candidate.dashboard');
    }

    public function getHasPaidPlanAttribute(): bool
    {
        if ($this->initial_fee_paid || $this->is_fee_paid) {
            return true;
        }

        return (float) ($this->paid_amount ?? 0) >= 500 && ! empty($this->plan_type);
    }

    public function getPlanDurationMonthsAttribute(): int
    {
        $type = strtolower($this->plan_type ?? '');
        if ($type === 'premium' || ($this->paid_amount ?? 0) >= 1000) {
            return 6;
        }

        return 3;
    }

    public function getPlanValidityDateAttribute(): ?Carbon
    {
        if (! $this->has_paid_plan || ! $this->plan_started_at) {
            return null;
        }

        return Carbon::parse($this->plan_started_at)->addMonths($this->plan_duration_months);
    }

    public function getIsPlanDateExpiredAttribute(): bool
    {
        if (! $this->has_paid_plan || ! $this->plan_started_at) {
            return false;
        }

        return $this->plan_validity_date ? $this->plan_validity_date->isPast() : false;
    }

    public function getIsQuotaExhaustedAttribute(): bool
    {
        if (! $this->has_paid_plan) {
            return false;
        }

        $allowed = (int) ($this->total_allowed_applications ?? 0);
        if ($allowed <= 0) {
            return false;
        }

        return (int) ($this->used_applications ?? 0) >= $allowed;
    }

    public function getIsPlanExpiredAttribute(): bool
    {
        if (! $this->has_paid_plan) {
            return false;
        }

        return $this->is_plan_date_expired || $this->is_quota_exhausted;
    }

    public function getIsPlanActiveAttribute(): bool
    {
        return $this->has_paid_plan && ! $this->is_plan_expired;
    }

    public function getCurrentPlanNameAttribute(): string
    {
        if (! $this->has_paid_plan) {
            return 'No Active Plan';
        }

        return ($this->plan_type ? ucfirst($this->plan_type) : 'Standard').' Plan';
    }

    public function getPlanStatusBadgeAttribute(): string
    {
        if (! $this->has_paid_plan) {
            return 'Inactive';
        }
        if ($this->is_plan_expired) {
            return 'Expired';
        }

        return 'Active';
    }

    public function isRegistrationCompleted(): bool
    {
        $hasDetails = $this->hasCompletedProfileDetails();

        $hasAgreement = (bool) (
            $this->is_agreement_signed ||
            ! empty($this->signature_date_time) ||
            ! empty($this->agreement_signed_at) ||
            ! empty($this->agreement_pdf_path) ||
            $this->is_manual_agreement
        );

        $hasPayment = $this->has_paid_plan;

        return (bool) ($hasDetails && $hasAgreement && $hasPayment);
    }

    public function scopeWithCompletedDetails($query)
    {
        return $query->where('is_profile_complete', true)
            ->whereNotNull('date_of_birth')
            ->whereNotNull('address')
            ->where('address', '!=', '')
            ->whereNotNull('highest_qualification_id')
            ->whereNotNull('category_id')
            ->whereNotNull('subject_id');
    }

    public function scopeWithSignedAgreement($query)
    {
        return $query->where(function ($aq) {
            $aq->where('is_agreement_signed', true)
                ->orWhereNotNull('signature_date_time')
                ->orWhereNotNull('agreement_signed_at')
                ->orWhere(function ($pq) {
                    $pq->whereNotNull('agreement_pdf_path')
                        ->where('agreement_pdf_path', '!=', '');
                })
                ->orWhere(function ($mq) {
                    $mq->whereNotNull('manual_agreement_path')
                        ->where('manual_agreement_path', '!=', '');
                });
        });
    }

    public function scopeWithPaidPlan($query)
    {
        return $query->where(function ($fq) {
            $fq->where('initial_fee_paid', true)
                ->orWhere('is_fee_paid', true)
                ->orWhere(function ($pq) {
                    $pq->where('paid_amount', '>=', 500)
                        ->whereNotNull('plan_type')
                        ->where('plan_type', '!=', '');
                });
        });
    }

    public function scopeRegistrationCompleted($query)
    {
        return $query->withCompletedDetails()
            ->withSignedAgreement()
            ->withPaidPlan();
    }

    /**
     * Summarize registration & onboarding statuses across a base candidate user query.
     *
     * @return array{total: int, completed: int, pending: int, pending_agreement: int, pending_fee: int, pending_profile: int}
     */
    public static function onboardingSummary($userQuery = null): array
    {
        $base = $userQuery
            ? (clone $userQuery)
            : User::where('role', 'candidate');

        $total = (clone $base)->count();
        $completed = (clone $base)->whereHas('profile', fn ($q) => $q->registrationCompleted())->count();

        return [
            'total' => $total,
            'completed' => $completed,
            'pending' => max(0, $total - $completed),
            'pending_agreement' => (clone $base)->whereDoesntHave('profile', fn ($q) => $q->withSignedAgreement())->count(),
            'pending_fee' => (clone $base)->whereDoesntHave('profile', fn ($q) => $q->withPaidPlan())->count(),
            'pending_profile' => (clone $base)->whereDoesntHave('profile', fn ($q) => $q->withCompletedDetails())->count(),
        ];
    }
}
