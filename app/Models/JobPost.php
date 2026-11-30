<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobPost extends Model
{
    public const VACANCY_STATUS_LIVE = 'live';
    public const VACANCY_STATUS_UNDER_REVIEW = 'under_review';
    public const VACANCY_STATUS_INTERVIEW_ONGOING = 'interview_ongoing';
    public const VACANCY_STATUS_ON_HOLD = 'on_hold';
    public const VACANCY_STATUS_HIRED_FILLED = 'hired_filled';
    public const VACANCY_ACTION_REOPEN = 'reopen';

    /** @use HasFactory<\Database\Factories\JobPostFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'salary_min' => 'float',
        'salary_max' => 'float',
        'vacancy_status_updated_at' => 'datetime',
    ];

    /**
     * Normalized vacancy status definitions for Admin selector, Website pills, and Employer views.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function vacancyStatusCatalog(): array
    {
        return [
            self::VACANCY_STATUS_LIVE => [
                'key' => self::VACANCY_STATUS_LIVE,
                'label' => 'Live / Active',
                'dot_hex' => '#16a34a',
                'dot_class' => 'bg-emerald-500',
                'light_badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200/70',
                'admin_badge_class' => 'bg-green-500/10 text-green-500 border-green-500/20',
                'accepts_applications' => true,
                'notice' => 'Actively hiring & accepting candidate applications.',
            ],
            self::VACANCY_STATUS_UNDER_REVIEW => [
                'key' => self::VACANCY_STATUS_UNDER_REVIEW,
                'label' => 'Under Review',
                'dot_hex' => '#0d9488',
                'dot_class' => 'bg-teal-500',
                'light_badge_class' => 'bg-teal-50 text-teal-700 border-teal-200/70',
                'admin_badge_class' => 'bg-teal-500/10 text-teal-400 border-teal-500/20',
                'accepts_applications' => true,
                'notice' => 'Applications are currently under review.',
            ],
            self::VACANCY_STATUS_INTERVIEW_ONGOING => [
                'key' => self::VACANCY_STATUS_INTERVIEW_ONGOING,
                'label' => 'Interview Ongoing',
                'dot_hex' => '#7c3aed',
                'dot_class' => 'bg-purple-500',
                'light_badge_class' => 'bg-purple-50 text-purple-700 border-purple-200/70',
                'admin_badge_class' => 'bg-purple-500/10 text-purple-400 border-purple-500/20',
                'accepts_applications' => true,
                'notice' => 'Shortlisted interviews are currently ongoing.',
            ],
            self::VACANCY_STATUS_ON_HOLD => [
                'key' => self::VACANCY_STATUS_ON_HOLD,
                'label' => 'On Hold',
                'dot_hex' => '#d97706',
                'dot_class' => 'bg-amber-500',
                'light_badge_class' => 'bg-amber-50 text-amber-700 border-amber-200/70',
                'admin_badge_class' => 'bg-amber-500/10 text-amber-500 border-amber-500/20',
                'accepts_applications' => false,
                'notice' => 'This vacancy is temporarily placed On Hold.',
            ],
            self::VACANCY_STATUS_HIRED_FILLED => [
                'key' => self::VACANCY_STATUS_HIRED_FILLED,
                'label' => 'Hired / Filled',
                'dot_hex' => '#dc2626',
                'dot_class' => 'bg-rose-500',
                'light_badge_class' => 'bg-rose-50 text-rose-700 border-rose-200/70',
                'admin_badge_class' => 'bg-red-500/10 text-red-500 border-red-500/20',
                'accepts_applications' => false,
                'notice' => 'This position has been Hired / Filled.',
            ],
        ];
    }

    /**
     * Selectable dropdown options including the Reopen Vacancy action shown in Admin Panel.
     *
     * @return array<int, array{value: string, label: string, dot_hex: string}>
     */
    public static function adminVacancyDropdownOptions(): array
    {
        $catalog = self::vacancyStatusCatalog();
        $options = [];
        foreach ($catalog as $key => $meta) {
            $options[] = [
                'value' => $key,
                'label' => $meta['label'],
                'dot_hex' => $meta['dot_hex'],
            ];
        }
        $options[] = [
            'value' => self::VACANCY_ACTION_REOPEN,
            'label' => 'Reopen Vacancy',
            'dot_hex' => '#0891b2',
        ];

        return $options;
    }

    public function resolvedVacancyStatus(): string
    {
        $val = (string) ($this->vacancy_status ?: self::VACANCY_STATUS_LIVE);
        return array_key_exists($val, self::vacancyStatusCatalog()) ? $val : self::VACANCY_STATUS_LIVE;
    }

    /**
     * @return array<string, mixed>
     */
    public function vacancyStatusMeta(): array
    {
        $catalog = self::vacancyStatusCatalog();
        return $catalog[$this->resolvedVacancyStatus()] ?? $catalog[self::VACANCY_STATUS_LIVE];
    }

    public function acceptsApplications(): bool
    {
        if ($this->status !== 'approved') {
            return false;
        }

        $meta = $this->vacancyStatusMeta();
        return (bool) ($meta['accepts_applications'] ?? true);
    }

    public function scopeAcceptingApplications($query)
    {
        return $query->where('status', 'approved')
            ->where(function ($q) {
                $q->whereNull('vacancy_status')
                    ->orWhereNotIn('vacancy_status', [self::VACANCY_STATUS_ON_HOLD, self::VACANCY_STATUS_HIRED_FILLED]);
            });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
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

    public function qualification()
    {
        return $this->belongsTo(Qualification::class);
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function applications()
    {
        return $this->hasMany(JobApplication::class, 'job_post_id');
    }

    /**
     * Aggregate job counts grouped by moderation status.
     *
     * @return array{total: int, live: int, pending: int, rejected: int}
     */
    public static function statusSummary(?int $userId = null): array
    {
        $counts = static::query()
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $vacancyCounts = static::query()
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->where('status', 'approved')
            ->selectRaw("COALESCE(vacancy_status, 'live') as vstatus, COUNT(*) as aggregate")
            ->groupBy('vstatus')
            ->pluck('aggregate', 'vstatus');

        return [
            'total' => (int) $counts->sum(),
            'live' => (int) ($counts['approved'] ?? 0),
            'pending' => (int) ($counts['pending'] ?? 0),
            'rejected' => (int) ($counts['rejected'] ?? 0),
            'vacancy_live' => (int) ($vacancyCounts[self::VACANCY_STATUS_LIVE] ?? 0),
            'under_review' => (int) ($vacancyCounts[self::VACANCY_STATUS_UNDER_REVIEW] ?? 0),
            'interview_ongoing' => (int) ($vacancyCounts[self::VACANCY_STATUS_INTERVIEW_ONGOING] ?? 0),
            'on_hold' => (int) ($vacancyCounts[self::VACANCY_STATUS_ON_HOLD] ?? 0),
            'hired_filled' => (int) ($vacancyCounts[self::VACANCY_STATUS_HIRED_FILLED] ?? 0),
        ];
    }

    public function getSuggestedCandidates($limit = 5)
    {
        return CandidateProfile::with(['user', 'category', 'subject', 'highestQualification', 'preferredState', 'preferredCity'])
            ->where('is_profile_complete', true)
            ->get()
            ->map(function ($candidate) {
                $score = 0;
                $matched = [];
                
                if ($this->category_id && $candidate->category_id == $this->category_id) {
                    $score += 30;
                    $matched[] = 'category';
                }
                if ($this->subject_id && $candidate->subject_id == $this->subject_id) {
                    $score += 50;
                    $matched[] = 'subject';
                }
                if ($this->qualification_id && $candidate->highest_qualification_id == $this->qualification_id) {
                    $score += 20;
                    $matched[] = 'qualification';
                }
                
                $candidate->match_percentage = $score;
                $candidate->matched_criteria = $matched;
                return $candidate;
            })
            ->filter(function ($candidate) {
                return $candidate->match_percentage > 0;
            })
            ->sortByDesc('match_percentage')
            ->take($limit)
            ->values();
    }

    public function savedByUsers()
    {
        return $this->hasMany(SavedJob::class, 'job_post_id');
    }

    /**
     * Unique display code for job (e.g. #JOB-1030)
     */
    public function getJobCodeAttribute(): string
    {
        return '#JOB-' . (1000 + $this->id);
    }

    /**
     * Check if a specific user (or currently authenticated user) can view protected school details.
     */
    public function canUserViewProtectedDetails(?User $user = null): bool
    {
        $user = $user ?? (auth()->check() ? auth()->user() : null);
        if (!$user) {
            return false;
        }
        return $user->canViewJobProtectedDetails($this);
    }

    /**
     * Get formatted salary string based on salary_mode, min, max, rate, or legacy salary_range.
     */
    public function getFormattedSalaryAttribute(): string
    {
        $rate = $this->salary_rate ?: 'per month';

        if ($this->salary_mode === 'range') {
            if ($this->salary_min > 0 && $this->salary_max > 0) {
                return '₹' . number_format($this->salary_min) . ' – ₹' . number_format($this->salary_max) . ' ' . $rate;
            }
        } elseif ($this->salary_mode === 'starting_amount') {
            if ($this->salary_min > 0) {
                return 'From ₹' . number_format($this->salary_min) . ' ' . $rate;
            }
        } elseif ($this->salary_mode === 'maximum_amount') {
            $amount = $this->salary_max > 0 ? $this->salary_max : $this->salary_min;
            if ($amount > 0) {
                return 'Up to ₹' . number_format($amount) . ' ' . $rate;
            }
        } elseif ($this->salary_mode === 'exact_amount') {
            $amount = $this->salary_min > 0 ? $this->salary_min : $this->salary_max;
            if ($amount > 0) {
                return '₹' . number_format($amount) . ' ' . $rate;
            }
        }

        // Fallback to legacy salary_range if specified
        if (!empty($this->salary_range)) {
            $range = trim($this->salary_range);
            // Ensure rupee symbol is present if it's purely numbers
            if (!str_contains($range, '₹') && preg_match('/\d/', $range)) {
                $range = '₹' . $range;
            }
            if (!str_contains($range, 'per month') && !str_contains($range, 'month') && !str_contains($range, 'year')) {
                $range .= ' per month';
            }
            return $range;
        }

        return 'Competitive / As per industry standards';
    }

    /**
     * Get masked or revealed school name depending on eligibility
     */
    public function getMaskedSchoolName(?User $user = null): string
    {
        if ($this->canUserViewProtectedDetails($user)) {
            return $this->school_name ?: 'Reputed School';
        }
        return 'School Name Confidential';
    }

    /**
     * Get masked or revealed city
     */
    public function getMaskedCity(?User $user = null): ?string
    {
        if ($this->canUserViewProtectedDetails($user)) {
            return $this->city?->name;
        }
        return null;
    }

    /**
     * Get masked or revealed location (City, State if unlocked; State only if locked)
     */
    public function getMaskedLocation(?User $user = null): string
    {
        $stateName = $this->state?->name ?? 'India';
        if ($this->canUserViewProtectedDetails($user)) {
            $cityName = $this->city?->name;
            return $cityName ? ($cityName . ', ' . $stateName) : $stateName;
        }
        return $stateName;
    }

    /**
     * Get school image URL or null if locked
     */
    public function getMaskedSchoolImage(?User $user = null): ?string
    {
        if ($this->canUserViewProtectedDetails($user)) {
            if (!empty($this->school_image)) {
                return str_starts_with($this->school_image, 'http') ? $this->school_image : asset('storage/' . $this->school_image);
            }
            return null;
        }
        return null;
    }
}

