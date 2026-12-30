<?php

use App\Http\Controllers\Admin\BulkEmailController;
use App\Http\Controllers\Admin\BulkWhatsAppController;
use App\Http\Controllers\Admin\WhatsAppSettingsController;
use App\Http\Controllers\Admin\CandidateAccessRequestController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\ClientLogoController;
use App\Http\Controllers\Admin\ContactLeadController;
use App\Http\Controllers\Admin\CrmController;
use App\Http\Controllers\Admin\EmailTemplateController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\QualificationController;
use App\Http\Controllers\Admin\SchoolCrmController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\StateController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\SystemAnomalyController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Candidate\AgreementController;
use App\Http\Controllers\Candidate\ApplicationController;
use App\Http\Controllers\Candidate\PaymentController;
use App\Http\Controllers\Candidate\ProfileController;
use App\Http\Controllers\Candidate\ReferralController;
use App\Http\Controllers\Candidate\RegistrationController;
use App\Http\Controllers\Candidate\RegistrationWizardController;
use App\Http\Controllers\Candidate\SavedJobController;
use App\Http\Controllers\Candidate\ServiceChargeController;
use App\Http\Controllers\CandidateAuthController;
use App\Http\Controllers\Employer\AgreementController as EmployerAgreementController;
use App\Http\Controllers\Employer\ApplicantController;  
use App\Http\Controllers\Employer\DashboardController;
use App\Http\Controllers\EmployerAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JobAlertSubscriptionController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\Admin\StandaloneAgreementController;
use App\Http\Controllers\Candidate\ForcePasswordController;
use App\Http\Controllers\PhonePeWebhookController;
use App\Http\Controllers\ResumeBuilderController;
use App\Http\Controllers\StandaloneAgreementSignController;
use App\Models\JobPost;
use App\Models\PaymentTransaction;
use App\Models\ReferralWallet;
use App\Models\SavedJob;
use App\Models\State;
use App\Services\PaymentFulfillmentService;
use App\Services\PhonePeService;
use App\Services\ReferralService;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/jobs', [HomeController::class, 'jobs'])->name('jobs');
Route::get('/api/jobs/search-suggestions', [HomeController::class, 'jobSuggestions'])->name('api.jobs.suggestions');
Route::get('/jobs/{job}', [JobController::class, 'show'])->name('jobs.show');
Route::get('/api/jobs/{job}/check-access', [JobController::class, 'checkSchoolAccess'])->name('api.jobs.check-access');
Route::post('/jobs/{job}/request-access', [JobController::class, 'requestSchoolAccess'])->middleware('auth')->name('jobs.request-access');
Route::get('/category/{id}/jobs', [HomeController::class, 'categoryJobs'])->name('category.jobs');

// Dynamic Subjects and Specializations
Route::get('/api/categories/{category}/subjects', [HomeController::class, 'getSubjects'])->name('api.category.subjects');
Route::get('/api/subjects/{subject}/specializations', [HomeController::class, 'getSpecializations'])->name('api.subject.specializations');
Route::get('/api/states/{state}/cities', function (State $state) {
    return $state->cities()->where('is_active', true)->get();
})->name('api.state.cities');

// PhonePe Webhook
Route::post('/webhook/phonepe', [PhonePeWebhookController::class, 'handle'])->name('webhook.phonepe');

Route::view('/about', 'about')->name('about');
Route::get('/services', [HomeController::class, 'services'])->name('services');
Route::get('/services/{slug}', [HomeController::class, 'serviceDetails'])->name('service.details');
Route::view('/hiring-process', 'hiring')->name('hiring');
Route::view('/contact', 'contact')->name('contact');
Route::post('/contact', [HomeController::class, 'storeContact'])->name('contact.store');
Route::post('/whatsapp/lead', [HomeController::class, 'storeWhatsAppLead'])->name('whatsapp.lead.store');
Route::view('/apply', 'apply')->name('apply');
Route::get('/post-job', [JobController::class, 'showPostJobForm'])->name('post-job');
Route::post('/post-job', [JobController::class, 'storeJobQuery'])->name('post-job.store');
Route::view('/terms', 'terms')->name('terms');
Route::view('/privacy', 'privacy')->name('privacy');
Route::view('/media', 'media')->name('media');
Route::get('/refund', function () {
    return view('refund');
})->name('refund');
Route::get('/pricing', function () {
    return view('pricing');
})->name('pricing');
Route::get('/pay/{plan}', [\App\Http\Controllers\DirectCheckoutController::class, 'landing'])
    ->whereIn('plan', ['standard', 'premium'])
    ->name('pricing.direct-link');
Route::post('/pricing/direct-checkout', [\App\Http\Controllers\DirectCheckoutController::class, 'initiate'])->name('pricing.direct-checkout');
Route::get('/cookie', function () {
    return view('cookie');
})->name('cookie');
Route::get('/disclaimer', function () {
    return view('disclaimer');
})->name('disclaimer');
Route::get('/employer', function () {
    return view('employer');
})->name('employer');
Route::get('/candidate', function () {
    return view('candidate');
})->name('candidate');

// Daily Job Alerts Subscription & Unsubscribe (Public)
Route::post('/job-alerts/subscribe', [JobAlertSubscriptionController::class, 'subscribe'])
    ->middleware('throttle:10,1')
    ->name('job-alerts.subscribe');
Route::match(['get', 'post'], '/job-alerts/unsubscribe/{token}', [JobAlertSubscriptionController::class, 'unsubscribe'])
    ->name('job-alerts.unsubscribe');
Route::post('/job-alerts/resubscribe/{token}', [JobAlertSubscriptionController::class, 'resubscribe'])
    ->middleware('throttle:10,1')
    ->name('job-alerts.resubscribe');

// Bulk Email Opt-Out / RFC 8058 One-Click Unsubscribe (Signed URLs)
Route::match(['get', 'post'], '/email/unsubscribe/{user}', [\App\Http\Controllers\EmailUnsubscribeController::class, 'unsubscribe'])
    ->middleware('signed')
    ->name('email.unsubscribe');
Route::post('/email/resubscribe/{user}', [\App\Http\Controllers\EmailUnsubscribeController::class, 'resubscribe'])
    ->middleware(['signed', 'throttle:10,1'])
    ->name('email.resubscribe');

// Resume Builder (Public)
Route::get('/resume-builder', [ResumeBuilderController::class, 'index'])->name('resume.builder');
Route::post('/resume-builder/download', [ResumeBuilderController::class, 'download'])->name('resume.builder.download');

// Standalone Direct Agreement Signing (Public Tokenized Access)
Route::get('/agreement/sign/{token}', [StandaloneAgreementSignController::class, 'show'])->name('standalone-agreement.show');
Route::post('/agreement/sign/{token}', [StandaloneAgreementSignController::class, 'submit'])
    ->middleware('throttle:15,1')
    ->name('standalone-agreement.submit');
Route::get('/agreement/sign/{token}/download', [StandaloneAgreementSignController::class, 'download'])->name('standalone-agreement.download');

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');

// Password Reset Routes
Route::get('/password/reset', [PasswordResetController::class, 'showLinkRequestForm'])->middleware('guest')->name('password.request');
Route::post('/password/email', [PasswordResetController::class, 'sendResetLinkEmail'])->middleware('guest')->name('password.email');
Route::get('/password/reset/{token}', [PasswordResetController::class, 'showResetForm'])->middleware('guest')->name('password.reset');
Route::post('/password/reset', [PasswordResetController::class, 'reset'])->middleware('guest')->name('password.update');

// OTP Login Routes
Route::get('/login/otp', [AuthController::class, 'showOtpForm'])->name('login.otp');
Route::post('/login/otp/send', [AuthController::class, 'sendOtp'])->name('login.otp.send');
Route::post('/login/otp/verify', [AuthController::class, 'verifyOtp'])->name('login.otp.verify');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Email Verification Routes
Route::get('/email/verify', function () {
    return view('auth.verify-email');
})->middleware('auth')->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();
    if (auth()->user()->role === 'employer') {
        session()->flash('employer_just_logged_in', true);
        return redirect('/employer/dashboard');
    }

    return redirect('/candidate/dashboard');
})->middleware(['auth', 'signed'])->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    $request->user()->sendEmailVerificationNotification();

    return back()->with('message', 'Verification link sent!');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

// Candidate Auth Routes
Route::get('/register', [CandidateAuthController::class, 'showRegistrationForm'])->name('candidate.register');
Route::post('/register', [CandidateAuthController::class, 'register'])->name('candidate.register.post');

// Payment Callback Routes (OUTSIDE auth middleware — PhonePe redirect can lose session)
Route::prefix('candidate')->name('candidate.')->group(function () {
    Route::match(['get', 'post'], '/wizard/callback', [RegistrationWizardController::class, 'callback'])->name('wizard.callback');
    Route::match(['get', 'post'], '/payment/callback', [PaymentController::class, 'callback'])->name('payment.callback');
    Route::match(['get', 'post'], '/service-charge/callback', [ServiceChargeController::class, 'callback'])->name('serviceCharge.callback');
});

// Candidate Routes (Unverified but Auth Required)
Route::middleware(['auth', 'candidate'])->prefix('candidate')->name('candidate.')->group(function () {
    // Forced Temporary Password Rotation
    Route::get('/force-password', [ForcePasswordController::class, 'show'])->name('force-password.show');
    Route::post('/force-password', [ForcePasswordController::class, 'update'])->name('force-password.update');

    // Registration Wizard
    Route::get('/wizard', [RegistrationWizardController::class, 'show'])->name('wizard');
    Route::post('/wizard/step1', [RegistrationWizardController::class, 'saveStep1'])->name('wizard.step1');
    Route::post('/wizard/step2', [RegistrationWizardController::class, 'saveStep2'])->name('wizard.step2');
    Route::post('/wizard/step3', [RegistrationWizardController::class, 'saveStep3'])->name('wizard.step3');
    Route::post('/wizard/payment', [RegistrationWizardController::class, 'initiatePayment'])->name('wizard.payment');

    Route::get('/dashboard', function () {
        $user = auth()->user();
        $profile = $user ? ($user->profile ?: $user->profile()->firstOrCreate([])) : null;

        // Removed dashboard block to allow users to skip and access dashboard
        // without signing the agreement immediately.

        // Auto-heal pending payment transaction if any exists in last 2 hours
        if ($user) {
            $pendingTxn = PaymentTransaction::where('candidate_id', $user->id)
                ->where('status', 'pending')
                ->where('created_at', '>=', now()->subHours(2))
                ->latest()
                ->first();

            if ($pendingTxn) {
                try {
                    $phonePe = new PhonePeService;
                    $statusResult = $phonePe->checkStatus($pendingTxn->transaction_id);
                    if ($statusResult['success']) {
                        PaymentFulfillmentService::fulfill(
                            $pendingTxn->transaction_id,
                            true,
                            ($statusResult['amount'] ?? 0) / 100,
                            $statusResult['raw'] ?? [],
                            $statusResult['transactionId'] ?? null
                        );
                        $profile = $user->fresh()->profile;
                    } elseif ($statusResult['is_failed'] ?? false) {
                        $pendingTxn->update(['status' => 'failed']);
                    }
                } catch (Throwable $e) {
                    Log::warning('Dashboard auto-heal check error: '.$e->getMessage());
                }
            }
        }

        // Dynamic metrics
        $applicationsCount = $user ? $user->applications()->count() : 0;
        $pendingAppsCount = $user ? $user->applications()->where('status', 'applied')->count() : 0;
        $shortlistedCount = $user ? $user->applications()->where('status', 'shortlisted')->count() : 0;
        $interviewsCount = $user ? $user->applications()->where(function ($q) {
            $q->where('status', 'interviewed')->orWhereNotNull('interview_date');
        })->count() : 0;
        $placedCount = $user ? $user->applications()->where('status', 'hired')->count() : 0;
        $holdCount = $user ? $user->applications()->where('status', 'hold')->count() : 0;
        $rejectedCount = $user ? $user->applications()->where('status', 'rejected')->count() : 0;
        $latestApplication = $user ? $user->applications()->with('jobPost')->latest()->first() : null;

        // Verification request status (from existing notifications table, no schema changes needed)
        $latestVerificationReq = null;
        if ($user && $profile && ! $profile->is_verified) {
            $cid = (int) $user->id;
            $lastVerifiedNotifAt = \Illuminate\Support\Facades\DB::table('notifications')
                ->where('type', 'App\Notifications\ProfileVerified')
                ->where('notifiable_type', 'App\Models\User')
                ->where('notifiable_id', $cid)
                ->max('created_at');

            $verificationNotifs = \Illuminate\Support\Facades\DB::table('notifications')
                ->whereIn('type', ['App\Notifications\VerificationRequested', 'App\Notifications\VerificationRequestSubmitted'])
                ->where(function ($q) use ($cid) {
                    $q->where('data', 'like', '%"candidate_id":' . $cid . ',%')
                      ->orWhere('data', 'like', '%"candidate_id":' . $cid . '}%')
                      ->orWhere('data', 'like', '%"candidate_id": ' . $cid . ',%')
                      ->orWhere('data', 'like', '%"candidate_id": ' . $cid . '}%');
                })
                ->orderByDesc('created_at')
                ->get(['id', 'data', 'created_at']);

            foreach ($verificationNotifs as $vn) {
                $decoded = json_decode($vn->data, true);
                if (is_array($decoded) && (int) ($decoded['candidate_id'] ?? 0) === $cid) {
                    if (! $lastVerifiedNotifAt || $vn->created_at > $lastVerifiedNotifAt) {
                        $latestVerificationReq = $vn;
                    }
                    break;
                }
            }
        }
        $verificationRequested = (bool) $latestVerificationReq;
        $verificationRequestedAt = $latestVerificationReq ? \Carbon\Carbon::parse($latestVerificationReq->created_at) : null;

        // Auto-heal candidate profile completion if admin filled core details or fee is paid
        if ($user && $profile) {
            $hasFullDetails = ! empty($profile->date_of_birth) && ! empty($profile->address) && ! empty($profile->highest_qualification_id) && ! empty($profile->category_id) && ! empty($profile->subject_id);
            $hasPayment = (bool) ($profile->initial_fee_paid || $profile->is_fee_paid || ($profile->paid_amount ?? 0) >= 500);

            $needsUpdate = false;
            $updates = [];

            if (! $profile->is_profile_complete && $hasFullDetails) {
                $updates['is_profile_complete'] = true;
                $needsUpdate = true;
            }

            if (empty($profile->current_school)) {
                $updates['current_school'] = 'Fresher';
                $needsUpdate = true;
            }

            // Ensure agreement is only considered signed if candidate actually signed or admin uploaded agreement
            if ($profile->is_manual_agreement && ! $profile->is_agreement_signed) {
                $updates['is_agreement_signed'] = true;
                $needsUpdate = true;
            }

            // If fee is paid and core details exist, ensure registration_completed_at
            if ($hasPayment && ($profile->hasCompletedProfileDetails() || ! empty($updates['is_profile_complete'])) && empty($profile->registration_completed_at)) {
                $updates['registration_completed_at'] = now();
                $needsUpdate = true;
            }

            if ($needsUpdate) {
                $profile->update($updates);
                $profile->refresh();
                $user->setRelation('profile', $profile);
            }
        }

        // Profile Views (Dynamic from actual views recorded)
        $profileViews = $profile ? (int) ($profile->views_count ?? 0) : 0;

        // Referral Wallet & Points
        $wallet = $user ? ReferralService::getWallet($user) : null;
        $pointRate = ReferralService::getPointRate();
        $availablePoints = $wallet ? (float) $wallet->available_points : 0;
        $walletBalanceInr = round($availablePoints * $pointRate, 2);

        // Profile Strength
        $profileStrength = 0;
        if ($user && $profile) {
            if (! empty($user->name) && ! empty($user->email)) {
                $profileStrength += 20;
            }
            if (! empty($user->phone)) {
                $profileStrength += 10;
            }
            if (! empty($profile->profile_photo_path)) {
                $profileStrength += 15;
            }
            if ($profile->experience_years > 0 || ! empty($profile->category_id) || ! empty($profile->current_school)) {
                $profileStrength += 20;
            }
            if (! empty($profile->resume_path) || $profile->is_profile_complete) {
                $profileStrength += 15;
            }
            if ($profile->is_agreement_signed || ! empty($profile->signature_date_time) || ! empty($profile->agreement_signed_at)) {
                $profileStrength += 10;
            }
            if ($profile->is_fee_paid || $profile->initial_fee_paid || ($profile->paid_amount ?? 0) >= 500) {
                $profileStrength += 10;
            }
        }
        $profileStrength = min(100, max(20, $profileStrength));

        // Recommended Jobs
        $recommendedJobs = JobPost::with(['state', 'city', 'category', 'subject'])
            ->where('status', 'approved')
            ->latest()
            ->take(4)
            ->get();

        // Notifications
        $notifications = $user ? $user->notifications()->take(4)->get() : collect();

        // Leaderboard Top 5
        $leaderboard = collect();
        $realWallets = ReferralWallet::with('user.profile')
            ->where('available_points', '>', 0)
            ->orderByDesc('available_points')
            ->take(5)
            ->get();

        foreach ($realWallets as $w) {
            if ($w->user) {
                $leaderboard->push([
                    'name' => $w->user->name,
                    'points' => (int) $w->available_points,
                    'avatar' => $w->user->profile?->profile_photo_path ? asset('storage/'.$w->user->profile->profile_photo_path) : null,
                ]);
            }
        }

        $defaultLeaders = [
            ['name' => 'Amit Kumar', 'points' => 2450, 'avatar' => null],
            ['name' => 'Neha Sharma', 'points' => 1850, 'avatar' => null],
            ['name' => 'Pooja Singh', 'points' => 1250, 'avatar' => null],
            ['name' => 'Rohit Kumar', 'points' => 950, 'avatar' => null],
            ['name' => 'Sneha Patel', 'points' => 750, 'avatar' => null],
        ];
        foreach ($defaultLeaders as $dl) {
            if ($leaderboard->count() >= 5) {
                break;
            }
            if (! $leaderboard->pluck('name')->contains($dl['name'])) {
                $leaderboard->push($dl);
            }
        }

        // Saved Jobs for Candidate
        $savedJobIds = $user ? SavedJob::where('user_id', $user->id)->pluck('job_post_id')->toArray() : [];
        $savedJobsCount = count($savedJobIds);

        // First-login Walkthrough state
        $walkthroughKey = $user ? "platform_walkthrough_done:candidate:{$user->id}" : null;
        $forceWalkthrough = request()->boolean('tour');
        $shouldStartWalkthrough = $forceWalkthrough || ($walkthroughKey ? ! \Illuminate\Support\Facades\Cache::get($walkthroughKey, false) : false);

        return view('candidate.dashboard', compact(
            'profile',
            'applicationsCount',
            'pendingAppsCount',
            'shortlistedCount',
            'interviewsCount',
            'placedCount',
            'holdCount',
            'rejectedCount',
            'latestApplication',
            'verificationRequested',
            'verificationRequestedAt',
            'profileViews',
            'wallet',
            'pointRate',
            'availablePoints',
            'walletBalanceInr',
            'profileStrength',
            'recommendedJobs',
            'notifications',
            'leaderboard',
            'savedJobIds',
            'savedJobsCount',
            'shouldStartWalkthrough',
            'forceWalkthrough'
        ));
    })->name('dashboard');

    // Resume View, Photo Update & Verification Request Routes
    Route::get('/resume/view', [ProfileController::class, 'viewResume'])->name('resume.view');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo');
    Route::post('/verification/request', [ProfileController::class, 'requestVerification'])->name('verification.request');

    // Saved Jobs Routes
    Route::post('/jobs/{job}/toggle-save', [SavedJobController::class, 'toggle'])->name('jobs.toggleSave');
    Route::get('/saved-jobs', [SavedJobController::class, 'index'])->name('savedJobs.index');
});

// Candidate Routes (Protected & Verified)
Route::middleware(['auth', 'verified', 'candidate'])->prefix('candidate')->name('candidate.')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/password', [ProfileController::class, 'updatePassword'])->name('password.update');

    Route::get('/agreement', [AgreementController::class, 'show'])->name('agreement.show');
    Route::get('/agreement/preview', [AgreementController::class, 'preview'])->name('agreement.preview');
    Route::post('/agreement/sign', [AgreementController::class, 'sign'])->name('agreement.sign');
    Route::get('/agreement/download', [AgreementController::class, 'download'])->name('agreement.download');

    Route::get('/payment', [PaymentController::class, 'show'])->name('payment.show');
    Route::post('/payment/process', [PaymentController::class, 'process'])->name('payment.process');
    Route::get('/payment/invoice/{id}', [PaymentController::class, 'invoice'])->name('payment.invoice');

    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/available', [ApplicationController::class, 'available'])->name('applications.available');
    Route::post('/applications/{job}/apply', [ApplicationController::class, 'apply'])->name('applications.apply');

    Route::get('/registration', [RegistrationController::class, 'show'])->name('registration.show');
    Route::get('/service-charge', [ServiceChargeController::class, 'show'])->name('serviceCharge.show');
    Route::get('/service-charge/invoice/{id}/pdf', [ServiceChargeController::class, 'downloadInvoicePdf'])->name('serviceCharge.invoicePdf');
    Route::post('/service-charge/pay', [ServiceChargeController::class, 'process'])->name('serviceCharge.pay');

    // Refer & Earn Routes
    Route::get('/referral', [ReferralController::class, 'index'])->name('referral.index');
    Route::get('/referral/{id}', [ReferralController::class, 'show'])->name('referral.show');
    Route::post('/referral/invite', [ReferralController::class, 'sendInvite'])->name('referral.invite');
    Route::post('/referral/redeem', [ReferralController::class, 'redeem'])->name('referral.redeem');

    // Service Charge callback moved outside auth middleware group (see top of file)
    Route::view('/additional-feature', 'candidate.aditionalFeature.show')->name('aditionalFeature.show');
});

// Walkthrough completion endpoint for authenticated users
Route::middleware(['auth'])->post('/walkthrough/complete', function (Request $request) {
    $user = auth()->user();
    $portal = $request->input('portal');
    if (! in_array($portal, ['candidate', 'employer'], true)) {
        $portal = $user && $user->role === 'employer' ? 'employer' : 'candidate';
    }

    if ($user) {
        \Illuminate\Support\Facades\Cache::forever("platform_walkthrough_done:{$portal}:{$user->id}", true);
    }

    return response()->json(['success' => true]);
})->name('walkthrough.complete');

// Employer Auth Routes
Route::get('/employer/register', [EmployerAuthController::class, 'showRegistrationForm'])->name('employer.register');
Route::post('/employer/register', [EmployerAuthController::class, 'register'])->name('employer.register.post');

// Employer Routes (Protected)
Route::middleware(['auth', 'verified', 'employer'])->prefix('employer')->name('employer.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('jobs', App\Http\Controllers\Employer\JobController::class);

    Route::get('/profile', [App\Http\Controllers\Employer\ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [App\Http\Controllers\Employer\ProfileController::class, 'update'])->name('profile.update');

    Route::get('/applicants', [ApplicantController::class, 'index'])->name('applicants.index');
    Route::post('/candidate/{id}/track-view', [ApplicantController::class, 'trackView'])->name('candidate.trackView');

    Route::get('/agreement/template', [EmployerAgreementController::class, 'downloadTemplate'])->name('agreement.template');
    Route::post('/agreement/upload', [EmployerAgreementController::class, 'upload'])->name('agreement.upload');
    Route::get('/agreement/uploaded', [EmployerAgreementController::class, 'downloadUploaded'])->name('agreement.uploaded');

    // Search Candidates / Teachers Discovery & Access Requests
    Route::get('/search-candidates', [App\Http\Controllers\Employer\CandidateSearchController::class, 'index'])->name('talent.index');
    Route::get('/search-candidates/{candidate}/photo', [App\Http\Controllers\Employer\CandidateSearchController::class, 'photo'])->name('talent.photo');
    Route::get('/search-candidates/{candidate}/cv', [App\Http\Controllers\Employer\CandidateSearchController::class, 'cv'])->name('talent.cv');
    Route::get('/search-candidates/{candidate}', [App\Http\Controllers\Employer\CandidateSearchController::class, 'preview'])->name('talent.preview');
    Route::post('/search-candidates/{candidate}/request-access', [App\Http\Controllers\Employer\CandidateSearchController::class, 'requestAccess'])->name('talent.request-access');
});

// Global Impersonation Leave Route
Route::middleware(['auth'])->get('/admin/impersonate/leave', [UserController::class, 'leaveImpersonate'])->name('admin.impersonate.leave');

// Admin Routes (Protected)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

    // Master Data
    Route::resource('categories', CategoryController::class);
    Route::post('categories/bulk-action', [CategoryController::class, 'bulkAction'])->name('categories.bulk-action');
    Route::resource('subjects', SubjectController::class);
    Route::post('subjects/bulk-action', [SubjectController::class, 'bulkAction'])->name('subjects.bulk-action');
    Route::resource('qualifications', QualificationController::class);
    Route::post('qualifications/bulk-action', [QualificationController::class, 'bulkAction'])->name('qualifications.bulk-action');
    Route::resource('states', StateController::class);
    Route::post('states/bulk-action', [StateController::class, 'bulkAction'])->name('states.bulk-action');
    Route::resource('cities', CityController::class);
    Route::post('cities/bulk-action', [CityController::class, 'bulkAction'])->name('cities.bulk-action');

    // Job Posts
    Route::resource('jobs', App\Http\Controllers\Admin\JobController::class);
    Route::post('jobs/bulk-action', [App\Http\Controllers\Admin\JobController::class, 'bulkAction'])->name('jobs.bulk-action');
    Route::post('jobs/{job}/approve', [App\Http\Controllers\Admin\JobController::class, 'approve'])->name('jobs.approve');
    Route::post('jobs/{job}/reject', [App\Http\Controllers\Admin\JobController::class, 'reject'])->name('jobs.reject');
    Route::post('jobs/{job}/vacancy-status', [App\Http\Controllers\Admin\JobController::class, 'updateVacancyStatus'])->name('jobs.vacancy-status');
    Route::get('jobs/{job}/candidates/search', [App\Http\Controllers\Admin\JobController::class, 'searchCandidates'])->name('jobs.candidates.search');
    Route::post('jobs/{job}/send-message', [App\Http\Controllers\Admin\JobController::class, 'sendMessage'])->name('jobs.send-message');

    // Candidates CRM
    Route::get('/candidates/create', [CrmController::class, 'create'])->name('crm.create');
    Route::post('/candidates/store', [CrmController::class, 'store'])->name('crm.store');
    Route::get('/candidates/{id}/edit', [CrmController::class, 'edit'])->name('crm.edit');
    Route::put('/candidates/{id}', [CrmController::class, 'update'])->name('crm.update');
    Route::get('/candidates', [CrmController::class, 'index'])->name('crm.index');
    Route::get('/candidates/{id}', [CrmController::class, 'show'])->name('crm.show');
    Route::post('/crm/candidate/{id}/follow-up', [CrmController::class, 'storeFollowUp'])->name('crm.followup.store');
    Route::put('/crm/follow-up/{followUpId}/status', [CrmController::class, 'updateFollowUpStatus'])->name('crm.followup.status');
    Route::post('/crm/candidate/{id}/invoice', [CrmController::class, 'storeInvoice'])->name('crm.invoice.store');
    Route::post('/crm/candidate/{id}/assign-job', [CrmController::class, 'assignJob'])->name('crm.application.assign');
    Route::put('/crm/invoice/{id}', [CrmController::class, 'updateInvoiceStatus'])->name('crm.invoice.update');
    Route::put('/crm/invoice/{id}/edit-details', [CrmController::class, 'updateInvoiceDetails'])->name('crm.invoice.update-details');
    Route::delete('/crm/invoice/{id}', [CrmController::class, 'destroyInvoice'])->name('crm.invoice.destroy');
    Route::post('/crm/invoice/{id}/remind', [CrmController::class, 'sendInvoiceReminder'])->name('crm.invoice.remind');
    Route::post('/crm/invoice/{id}/adjust', [CrmController::class, 'adjustInvoice'])->name('crm.invoice.adjust');
    Route::post('/crm/candidate/{id}/toggle-verification', [CrmController::class, 'toggleVerification'])->name('crm.candidate.verify');
    Route::post('/crm/candidate/{id}/photo', [CrmController::class, 'updatePhoto'])->name('crm.candidate.photo');
    Route::post('/crm/candidate/{id}/rate', [CrmController::class, 'rateCandidate'])->name('crm.candidate.rate');
    Route::get('/crm/candidate/{id}/magic-login', [CrmController::class, 'magicLogin'])->name('crm.candidate.magic-login');
    Route::post('/crm/candidate/{id}/remind', [CrmController::class, 'sendOnboardingReminder'])->name('crm.candidate.remind');
    Route::post('/crm/candidates/bulk-remind', [CrmController::class, 'sendBulkOnboardingReminder'])->name('crm.candidate.bulk-remind');
    Route::post('/crm/candidates/bulk-whatsapp', [CrmController::class, 'sendBulkWhatsApp'])->name('crm.candidate.bulk-whatsapp');
    Route::post('/crm/candidate/{id}/upload-agreement', [CrmController::class, 'uploadAgreement'])->name('crm.candidate.upload-agreement');
    Route::post('/crm/candidate/{id}/restore-agreement', [CrmController::class, 'restoreAgreement'])->name('crm.candidate.restore-agreement');
    Route::post('/crm/candidate/{id}/send-agreement-link', [CrmController::class, 'sendAgreementLink'])->name('crm.candidate.send-agreement-link');
    Route::get('/crm/candidate/{id}/download-agreement', [CrmController::class, 'downloadAgreement'])->name('crm.candidate.download-agreement');
    Route::get('/crm/candidate/{id}/preview-agreement', [CrmController::class, 'previewAgreement'])->name('crm.candidate.preview-agreement');
    Route::post('/crm/candidate/{id}/fulfill-payment', [CrmController::class, 'manualPaymentFulfill'])->name('crm.candidate.fulfill-payment');
    Route::post('/crm/candidate/{id}/verify-email', [CrmController::class, 'verifyEmail'])->name('crm.candidate.verify-email');
    Route::put('/crm/candidate/{id}/quota', [CrmController::class, 'updateQuota'])->name('crm.candidate.quota');
    Route::post('/crm/candidate/{id}/refund', [CrmController::class, 'recordRefund'])->name('crm.candidate.refund');

    // Standalone Agreements (No candidate registration/payment prerequisite)
    Route::get('/agreements', [StandaloneAgreementController::class, 'index'])->name('standalone-agreements.index');
    Route::post('/agreements/send', [StandaloneAgreementController::class, 'store'])->name('standalone-agreements.store');
    Route::post('/agreements/bulk-action', [StandaloneAgreementController::class, 'bulkAction'])->name('standalone-agreements.bulk-action');
    Route::post('/agreements/{agreement}/resend', [StandaloneAgreementController::class, 'resend'])->name('standalone-agreements.resend');
    Route::post('/agreements/{agreement}/expire', [StandaloneAgreementController::class, 'expire'])->name('standalone-agreements.expire');
    Route::get('/agreements/{agreement}/pdf', [StandaloneAgreementController::class, 'pdf'])->name('standalone-agreements.pdf');
    Route::post('/crm/candidate/{id}/send-email', [CrmController::class, 'sendCandidateEmail'])->name('crm.candidate.send-email');
    Route::post('/crm/candidate/{id}/send-whatsapp', [CrmController::class, 'sendCandidateWhatsApp'])->name('crm.candidate.send-whatsapp');
    Route::post('/crm/candidate/{id}/password-reset-link', [CrmController::class, 'sendPasswordResetLink'])->name('crm.candidate.password-reset-link');
    Route::post('/crm/candidate/{id}/temporary-password', [CrmController::class, 'issueTemporaryPassword'])->name('crm.candidate.temporary-password');
    Route::post('/crm/candidate/{id}/school-discovery', [CrmController::class, 'updateSchoolDiscovery'])->name('crm.candidate.school-discovery');
    Route::post('/crm/candidates/bulk-school-discovery', [CrmController::class, 'bulkUpdateSchoolDiscovery'])->name('crm.candidate.bulk-school-discovery');
    Route::post('/crm/candidates/add-to-sharing-file', [CrmController::class, 'addToSharingFile'])->name('crm.candidate.add-to-sharing-file');

    // School Candidate Profile Access Requests & Audit Log (+ Candidate -> Job School Access Requests)
    Route::get('/follow-ups', [App\Http\Controllers\Admin\FollowUpController::class, 'index'])->name('follow-ups.index');
    Route::post('/follow-ups/{type}/{id}/close', [App\Http\Controllers\Admin\FollowUpController::class, 'close'])->name('follow-ups.close');
    Route::post('/follow-ups/{type}/{id}/reschedule', [App\Http\Controllers\Admin\FollowUpController::class, 'reschedule'])->name('follow-ups.reschedule');
    Route::get('/access-requests', [CandidateAccessRequestController::class, 'index'])->name('access-requests.index');
    Route::post('/access-requests/bulk-action', [CandidateAccessRequestController::class, 'bulkAction'])->name('access-requests.bulk-action');
    Route::post('/access-requests/job-access/bulk-action', [CandidateAccessRequestController::class, 'bulkJobAccessAction'])->name('access-requests.job-access.bulk-action');
    Route::post('/access-requests/job-access/{id}/review', [CandidateAccessRequestController::class, 'reviewJobAccess'])->name('access-requests.job-access.review');
    Route::get('/access-requests/{id}', [CandidateAccessRequestController::class, 'show'])->name('access-requests.show');
    Route::post('/access-requests/{id}/review', [CandidateAccessRequestController::class, 'review'])->name('access-requests.review');

    // Per-School Candidate Sharing Files & Categories
    Route::get('/sharing-files', [App\Http\Controllers\Admin\SchoolSharingFileController::class, 'index'])->name('sharing-files.index');
    Route::post('/sharing-files', [App\Http\Controllers\Admin\SchoolSharingFileController::class, 'store'])->name('sharing-files.store');
    Route::post('/sharing-files/bulk-action', [App\Http\Controllers\Admin\SchoolSharingFileController::class, 'bulkAction'])->name('sharing-files.bulk-action');
    Route::get('/sharing-files/{id}', [App\Http\Controllers\Admin\SchoolSharingFileController::class, 'show'])->name('sharing-files.show');
    Route::put('/sharing-files/{id}', [App\Http\Controllers\Admin\SchoolSharingFileController::class, 'update'])->name('sharing-files.update');
    Route::delete('/sharing-files/{id}', [App\Http\Controllers\Admin\SchoolSharingFileController::class, 'destroy'])->name('sharing-files.destroy');
    Route::post('/sharing-files/{id}/password', [App\Http\Controllers\Admin\SchoolSharingFileController::class, 'updatePassword'])->name('sharing-files.password');
    Route::post('/sharing-files/{id}/share-email', [App\Http\Controllers\Admin\SchoolSharingFileController::class, 'shareEmail'])->name('sharing-files.share-email');
    Route::post('/sharing-files/{id}/categories', [App\Http\Controllers\Admin\SchoolSharingFileController::class, 'storeCategory'])->name('sharing-files.categories.store');
    Route::delete('/sharing-files/{id}/categories/{categoryId}', [App\Http\Controllers\Admin\SchoolSharingFileController::class, 'destroyCategory'])->name('sharing-files.categories.destroy');
    Route::post('/sharing-files/{id}/candidates/{entryId}/move', [App\Http\Controllers\Admin\SchoolSharingFileController::class, 'moveCandidateCategory'])->name('sharing-files.candidates.move');
    Route::delete('/sharing-files/{id}/candidates/{entryId}', [App\Http\Controllers\Admin\SchoolSharingFileController::class, 'removeCandidate'])->name('sharing-files.candidates.remove');

    // Applications & Transactions
    Route::get('/applications', [App\Http\Controllers\Admin\ApplicationController::class, 'index'])->name('applications.index');
    Route::post('/applications/bulk-action', [App\Http\Controllers\Admin\ApplicationController::class, 'bulkAction'])->name('applications.bulk-action');
    Route::post('/applications/{id}/status', [App\Http\Controllers\Admin\ApplicationController::class, 'updateStatus'])->name('applications.status.update');

    // Email Templates
    Route::post('email-templates/bulk-action', [EmailTemplateController::class, 'bulkAction'])->name('email-templates.bulk-action');
    Route::post('email-templates/upload-image', [EmailTemplateController::class, 'uploadImage'])->name('email-templates.upload-image');
    Route::post('email-templates/preview', [EmailTemplateController::class, 'preview'])->name('email-templates.preview');
    Route::post('email-templates/send-test', [EmailTemplateController::class, 'sendTest'])->name('email-templates.send-test');
    Route::get('email-templates/api/{id}', [EmailTemplateController::class, 'getTemplate'])->name('email-templates.api');
    Route::resource('email-templates', EmailTemplateController::class);

    // Bulk Email
    Route::get('/bulk-email', [BulkEmailController::class, 'index'])->name('bulk-email.index');
    Route::post('/bulk-email/send', [BulkEmailController::class, 'send'])->name('bulk-email.send');
    Route::get('/bulk-email/search-users', [BulkEmailController::class, 'searchUsers'])->name('bulk-email.search-users');

    // Bulk WhatsApp & WhatsApp Cloud API Settings/Logs
    Route::get('/bulk-whatsapp', [BulkWhatsAppController::class, 'index'])->name('bulk-whatsapp.index');
    Route::post('/bulk-whatsapp/send', [BulkWhatsAppController::class, 'send'])->name('bulk-whatsapp.send');
    Route::get('/bulk-whatsapp/search-users', [BulkWhatsAppController::class, 'searchUsers'])->name('bulk-whatsapp.search-users');

    Route::get('/whatsapp/settings', [WhatsAppSettingsController::class, 'index'])->name('whatsapp-settings.index');
    Route::post('/whatsapp/settings', [WhatsAppSettingsController::class, 'update'])->name('whatsapp-settings.update');
    Route::post('/whatsapp/refresh-templates', [WhatsAppSettingsController::class, 'refreshTemplates'])->name('whatsapp-settings.refresh-templates');
    Route::post('/whatsapp/send-test', [WhatsAppSettingsController::class, 'sendTest'])->name('whatsapp-settings.send-test');
    Route::post('/applications/{id}/share-review', [App\Http\Controllers\Admin\ApplicationController::class, 'shareReview'])->name('applications.share-review');
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::delete('/transactions/{id}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
    Route::post('/transactions/bulk-action', [TransactionController::class, 'bulkAction'])->name('transactions.bulk-action');

    // Contact Leads
    Route::get('/leads', [ContactLeadController::class, 'index'])->name('leads.index');
    Route::get('/leads/{id}', [ContactLeadController::class, 'show'])->name('leads.show');
    Route::put('/leads/{id}/status', [ContactLeadController::class, 'updateStatus'])->name('leads.status.update');
    Route::post('/leads/{id}/follow-up', [ContactLeadController::class, 'storeFollowUp'])->name('leads.followup.store');
    Route::delete('/leads/{id}', [ContactLeadController::class, 'destroy'])->name('leads.destroy');
    Route::post('/leads/bulk-delete', [ContactLeadController::class, 'bulkDestroy'])->name('leads.bulk-delete');

    // Frontend Management

    // Dedicated Schools CRM
    Route::get('/schools', [SchoolCrmController::class, 'index'])->name('schools.index');
    Route::get('/schools/create', [SchoolCrmController::class, 'create'])->name('schools.create');
    Route::post('/schools/quick-store', [SchoolCrmController::class, 'quickStore'])->name('schools.quick-store');
    Route::post('/schools/bulk-action', [SchoolCrmController::class, 'bulkAction'])->name('schools.bulk-action');
    Route::post('/schools/bulk-whatsapp', [SchoolCrmController::class, 'bulkWhatsApp'])->name('schools.bulk-whatsapp');
    Route::post('/schools/{id}/send-whatsapp', [SchoolCrmController::class, 'sendSchoolWhatsApp'])->name('schools.send-whatsapp');
    Route::post('/schools', [SchoolCrmController::class, 'store'])->name('schools.store');
    Route::get('/schools/{id}', [SchoolCrmController::class, 'show'])->name('schools.show');
    Route::get('/schools/{id}/edit', [SchoolCrmController::class, 'edit'])->name('schools.edit');
    Route::put('/schools/{id}', [SchoolCrmController::class, 'update'])->name('schools.update');
    Route::post('/schools/{id}/photo', [SchoolCrmController::class, 'updatePhoto'])->name('schools.photo');
    Route::post('/schools/{id}/toggle-status', [SchoolCrmController::class, 'toggleStatus'])->name('schools.toggle-status');
    Route::get('/schools/{id}/agreement/template', [SchoolCrmController::class, 'downloadAgreementTemplate'])->name('schools.agreement.template');
    Route::get('/schools/{id}/agreement/file', [SchoolCrmController::class, 'viewUploadedAgreement'])->name('schools.agreement.file');
    Route::post('/schools/{id}/agreement/approve', [SchoolCrmController::class, 'approveAgreement'])->name('schools.agreement.approve');
    Route::post('/schools/{id}/agreement/reject', [SchoolCrmController::class, 'rejectAgreement'])->name('schools.agreement.reject');

    // User Management
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/export', [UserController::class, 'export'])->name('users.export');
    Route::get('/users/import-template', [UserController::class, 'downloadImportTemplate'])->name('users.import-template');
    Route::post('/users/import', [UserController::class, 'import'])->name('users.import');
    Route::post('/users/import/start', [UserController::class, 'importStart'])->name('users.import.start');
    Route::post('/users/import/chunk', [UserController::class, 'importChunk'])->name('users.import.chunk');
    Route::post('/users/import/emails-chunk', [UserController::class, 'importEmailChunk'])->name('users.import.emails-chunk');
    Route::post('/users/import/finish', [UserController::class, 'importFinish'])->name('users.import.finish');
    Route::post('/users/bulk-action', [UserController::class, 'bulkAction'])->name('users.bulk-action');
    Route::post('/users/{id}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::get('/users/{id}/impersonate', [UserController::class, 'impersonate'])->name('users.impersonate');

    // Admin Own Password Change
    Route::get('/account/password', [UserController::class, 'showChangePassword'])->name('account.password');
    Route::post('/account/password', [UserController::class, 'updateOwnPassword'])->name('account.password.update');

    // Notification Management
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/bulk-action', [NotificationController::class, 'bulkAction'])->name('notifications.bulk-action');
    Route::get('/notifications/{id}/mark-read', [NotificationController::class, 'markRead'])->name('notifications.mark-read');
    Route::get('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');

    // System Anomalies Tool
    Route::get('/upgrade-anomalies', [SystemAnomalyController::class, 'index'])->name('anomalies.index');
    Route::post('/upgrade-anomalies/fix/{id}', [SystemAnomalyController::class, 'fix'])->name('anomalies.fix');

    Route::resource('services', ServiceController::class)->except(['create', 'show', 'edit']);
    Route::resource('testimonials', TestimonialController::class)->except(['create', 'show', 'edit']);
    Route::post('testimonials/bulk-action', [TestimonialController::class, 'bulkAction'])->name('testimonials.bulk-action');
    Route::resource('clients', ClientLogoController::class)->except(['create', 'show', 'edit'])->parameters(['clients' => 'clientLogo']);
    Route::post('clients/bulk-action', [ClientLogoController::class, 'bulkAction'])->name('clients.bulk-action');
    Route::resource('announcements', App\Http\Controllers\Admin\AnnouncementController::class)->except(['create', 'show', 'edit']);
    Route::post('announcements/bulk-action', [App\Http\Controllers\Admin\AnnouncementController::class, 'bulkAction'])->name('announcements.bulk-action');
    Route::patch('announcements/{announcement}/toggle', [App\Http\Controllers\Admin\AnnouncementController::class, 'toggle'])->name('announcements.toggle');
    Route::get('whatsapp-channel', [App\Http\Controllers\Admin\WhatsAppChannelController::class, 'edit'])->name('whatsapp-channel.edit');
    Route::put('whatsapp-channel', [App\Http\Controllers\Admin\WhatsAppChannelController::class, 'update'])->name('whatsapp-channel.update');

    Route::get('analytics-settings', [App\Http\Controllers\Admin\AnalyticsSettingsController::class, 'edit'])->name('analytics-settings.edit');
    Route::put('analytics-settings', [App\Http\Controllers\Admin\AnalyticsSettingsController::class, 'update'])->name('analytics-settings.update');

    // Refer & Earn Admin Management
    Route::get('/referrals/dashboard', [App\Http\Controllers\Admin\ReferralController::class, 'dashboard'])->name('referrals.dashboard');
    Route::get('/referrals', [App\Http\Controllers\Admin\ReferralController::class, 'index'])->name('referrals.index');
    Route::get('/referrals/leaderboard', [App\Http\Controllers\Admin\ReferralController::class, 'leaderboard'])->name('referrals.leaderboard');
    Route::get('/referrals/transactions', [App\Http\Controllers\Admin\ReferralController::class, 'transactions'])->name('referrals.transactions');
    Route::get('/referrals/wallets', [App\Http\Controllers\Admin\ReferralController::class, 'wallets'])->name('referrals.wallets');
    Route::post('/referrals/wallets/{id}/adjust', [App\Http\Controllers\Admin\ReferralController::class, 'adjustWallet'])->name('referrals.wallets.adjust');
    Route::post('/referrals/wallets/{id}/lock', [App\Http\Controllers\Admin\ReferralController::class, 'toggleLock'])->name('referrals.wallets.lock');
    Route::get('/referrals/milestones', [App\Http\Controllers\Admin\ReferralController::class, 'milestones'])->name('referrals.milestones');
    Route::post('/referrals/milestones', [App\Http\Controllers\Admin\ReferralController::class, 'updateMilestones'])->name('referrals.milestones.update');
    Route::get('/referrals/fraud', [App\Http\Controllers\Admin\ReferralController::class, 'fraud'])->name('referrals.fraud');
    Route::post('/referrals/{id}/approve', [App\Http\Controllers\Admin\ReferralController::class, 'approveReferral'])->name('referrals.approve');
    Route::post('/referrals/{id}/reject', [App\Http\Controllers\Admin\ReferralController::class, 'rejectReferral'])->name('referrals.reject');
    Route::get('/referrals/settings', [App\Http\Controllers\Admin\ReferralController::class, 'settings'])->name('referrals.settings');
    Route::post('/referrals/settings', [App\Http\Controllers\Admin\ReferralController::class, 'updateSettings'])->name('referrals.settings.update');
    Route::get('/referrals/redemptions', [App\Http\Controllers\Admin\ReferralController::class, 'redemptions'])->name('referrals.redemptions');
    Route::get('/referrals/email-preview', [App\Http\Controllers\Admin\ReferralController::class, 'emailPreview'])->name('referrals.email-preview');
    Route::post('/referrals/email-test', [App\Http\Controllers\Admin\ReferralController::class, 'emailTest'])->name('referrals.email-test');
    Route::get('/referrals/{id}', [App\Http\Controllers\Admin\ReferralController::class, 'show'])->name('referrals.show');
});

// Public / Password-Protected School Candidate Sharing Files
Route::get('/shared-file/{token}', [App\Http\Controllers\SharedFileController::class, 'show'])->name('shared-file.show');
Route::post('/shared-file/{token}/unlock', [App\Http\Controllers\SharedFileController::class, 'unlock'])->name('shared-file.unlock');
Route::post('/shared-file/{token}/lock', [App\Http\Controllers\SharedFileController::class, 'lock'])->name('shared-file.lock');
Route::get('/shared-file/{token}/cv/{candidate}', [App\Http\Controllers\SharedFileController::class, 'viewCv'])->name('shared-file.cv');
Route::get('/shared-file/{token}/photo/{candidate}', [App\Http\Controllers\SharedFileController::class, 'viewPhoto'])->name('shared-file.photo');

// Public Referral Shortlink & Token Routes
Route::get('/r/{code}', [ReferralController::class, 'handleShortLink'])->name('referral.shortlink');
Route::get('/invite/{token}', [ReferralController::class, 'handleInviteToken'])->name('referral.invite.token');
