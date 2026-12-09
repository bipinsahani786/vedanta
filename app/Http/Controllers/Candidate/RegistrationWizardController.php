<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use App\Services\PhonePeService;

class RegistrationWizardController extends Controller
{
    private PhonePeService $phonePe;

    public function __construct()
    {
        $this->phonePe = new PhonePeService();
    }
    public function show()
    {
        $user = auth()->user();
        $profile = $user->profile ?: $user->profile()->firstOrCreate([]);

        $hasSigned = $profile->is_agreement_signed
            || ! empty($profile->signature_data)
            || ! empty($profile->agreement_signed_at)
            || ! empty($profile->agreement_pdf_path)
            || $profile->is_manual_agreement;

        $hasPaid = (bool) ($profile->initial_fee_paid || $profile->is_fee_paid || ($profile->paid_amount ?? 0) >= 500);

        // Redirect to dashboard only if agreement is signed, fee is paid, AND profile details are complete
        if ($hasPaid && $hasSigned && $profile->hasCompletedProfileDetails()) {
            return redirect()->route('candidate.dashboard');
        }

        // Load relationships if necessary
        $profile->load(['category', 'subject', 'highestQualification', 'preferredState', 'preferredCity']);
        
        $categories = \App\Models\Category::all();
        $subjects = \App\Models\Subject::all();
        $qualifications = \App\Models\Qualification::all();
        $states = \App\Models\State::where('is_active', true)->get();

        return view('candidate.wizard', compact('user', 'profile', 'categories', 'subjects', 'qualifications', 'states'));
    }

    public function saveStep1(Request $request)
    {
        try {
            $user = auth()->user();
            $profile = $user->profile ?: $user->profile()->firstOrCreate([]);

            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
                'date_of_birth' => 'required|date',
                'gender' => 'required|in:Male,Female,Other',
                'address' => 'required|string',
                'category_id' => 'required|exists:categories,id',
                'subject_id' => 'required|exists:subjects,id',
                'highest_qualification_id' => 'required|exists:qualifications,id',
                'other_qualifications' => 'nullable',
                'preferred_state_id' => 'required|exists:states,id',
                'preferred_city_id' => 'required|exists:cities,id',
                'experience_years' => 'required|integer|min:0',
                'current_salary' => 'required|string',
                'expected_salary' => 'required|string',
                'current_school' => 'nullable|string',
                'english_fluency' => 'required|in:beginner,intermediate,fluent',
                'residential_preference' => 'required|in:residential,day,both',
                'availability_to_join' => 'required|string',
                'resume' => ($profile && $profile->resume_path) ? 'nullable|file|mimes:pdf,doc,docx|max:5120' : 'required|file|mimes:pdf,doc,docx|max:5120',
                'profile_photo' => ($profile && $profile->profile_photo_path) ? 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:5120' : 'required|file|image|mimes:jpeg,png,jpg,webp|max:5120',
                'salary_slip' => 'nullable|file|mimes:pdf,doc,docx,jpg,png,jpeg|max:5120',
                'offer_letter' => 'nullable|file|mimes:pdf,doc,docx,jpg,png,jpeg|max:5120',
            ], [
                'resume.required' => 'Resume / CV file is required.',
                'resume.mimes' => 'Resume must be a PDF, DOC, or DOCX document.',
                'resume.max' => 'Resume file size cannot exceed 5MB.',
                'resume.uploaded' => 'Resume failed to upload. Please select a valid PDF/DOC file under 5MB.',
                'profile_photo.required' => 'Profile Photo is required.',
                'profile_photo.image' => 'Profile Photo must be a valid image (JPG, PNG, WEBP).',
                'profile_photo.max' => 'Profile Photo size cannot exceed 5MB.',
                'profile_photo.uploaded' => 'Profile Photo failed to upload. Please select an image under 5MB.',
                'salary_slip.required' => 'Salary Slip is required.',
                'salary_slip.mimes' => 'Salary Slip must be a PDF, DOC, DOCX, JPG, or PNG file.',
                'salary_slip.max' => 'Salary Slip size cannot exceed 5MB.',
                'salary_slip.uploaded' => 'Salary Slip failed to upload. Please select a file under 5MB.',
                'current_school.required' => 'Current School is required. If fresher, write "Fresher".',
                'english_fluency.required' => 'English Fluency is required.',
                'residential_preference.required' => 'School Type Preference is required.',
                'current_salary.required' => 'Current Salary is required.',
                'expected_salary.required' => 'Expected Salary is required.',
                'availability_to_join.required' => 'Availability to Join is required.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'errors' => $validator->errors()->toArray(),
                    'message' => 'Validation failed. Please correct the errors below.'
                ], 422);
            }

            if ($request->hasFile('resume')) {
                $path = $request->file('resume')->store('resumes', 'public');
                $profile->resume_path = $path;
            }

            if ($request->hasFile('profile_photo')) {
                $path = $request->file('profile_photo')->store('profile_photos', 'public');
                $profile->profile_photo_path = $path;
            }

            if ($request->hasFile('salary_slip')) {
                $path = $request->file('salary_slip')->store('salary_slips', 'public');
                $profile->salary_slip_path = $path;
            }

            if ($request->hasFile('offer_letter')) {
                $path = $request->file('offer_letter')->store('offer_letters', 'public');
                $profile->offer_letter_path = $path;
            }

            $isFirstTime = !$profile->is_profile_complete;

            $otherQualsArray = is_array($request->other_qualifications) ? $request->other_qualifications : ($request->other_qualifications ? explode(',', $request->other_qualifications) : []);
            if ($request->filled('custom_qualification')) {
                $otherQualsArray[] = trim($request->custom_qualification);
            }
            $otherQualsStr = implode(', ', array_unique(array_filter(array_map('trim', $otherQualsArray))));

            $profile->update([
                'date_of_birth' => $request->date_of_birth,
                'gender' => $request->gender,
                'address' => $request->address,
                'category_id' => $request->category_id,
                'subject_id' => $request->subject_id,
                'highest_qualification_id' => $request->highest_qualification_id,
                'other_qualifications' => $otherQualsStr,
                'preferred_state_id' => $request->preferred_state_id,
                'preferred_city_id' => $request->preferred_city_id,
                'experience_years' => $request->experience_years,
                'current_salary' => $request->current_salary,
                'expected_salary' => $request->expected_salary,
                'current_school' => $request->current_school ?: ($profile->current_school ?: 'Fresher'),
                'english_fluency' => $request->english_fluency,
                'residential_preference' => $request->residential_preference,
                'availability_to_join' => $request->availability_to_join,
                'is_profile_complete' => true,
            ]);

            // Advance Referral Funnel Stage to profile_completed
            \App\Services\ReferralService::advanceStage($user, 'profile_completed');

            if ($isFirstTime) {
                $adminUser = \App\Models\User::where('role', 'admin')->first();
                if ($adminUser) {
                    \Illuminate\Support\Facades\DB::table('notifications')->insert([
                        'id' => \Illuminate\Support\Str::uuid(),
                        'type' => 'App\Notifications\NewRegistrationStep1',
                        'notifiable_type' => 'App\Models\User',
                        'notifiable_id' => $adminUser->id,
                        'data' => json_encode([
                            'title' => 'Candidate Completed Form 1',
                            'message' => auth()->user()->name . ' has just filled the first registration form.',
                            'candidate_id' => auth()->id()
                        ]),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $freshProfile = $profile->fresh();
            $hasSigned = (bool) ($freshProfile && (
                $freshProfile->is_agreement_signed
                || ! empty($freshProfile->signature_data)
                || ! empty($freshProfile->agreement_signed_at)
                || ! empty($freshProfile->agreement_pdf_path)
                || $freshProfile->is_manual_agreement
            ));
            $hasPaid = (bool) ($freshProfile && $freshProfile->has_paid_plan);

            if ($freshProfile && $hasSigned && $hasPaid && empty($freshProfile->registration_completed_at)) {
                $freshProfile->update(['registration_completed_at' => now()]);
            }

            if ($freshProfile && ! $hasSigned) {
                app(\App\Services\KrayaService::class)->syncStage($user, 'Agreement Pending', 'Candidate Profile Completed');
            } elseif ($freshProfile && ! $hasPaid) {
                app(\App\Services\KrayaService::class)->syncStage($user, 'Registration Plan Payment Pending', 'Candidate Profile Completed');
            }

            return response()->json([
                'success' => true,
                'is_registration_complete' => ($hasSigned && $hasPaid),
                'redirect_url' => route('candidate.dashboard'),
            ]);

        } catch (\Exception $e) {
            \Log::error('Wizard Step 1 Error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function saveStep2(Request $request)
    {
        $user = auth()->user();
        $profile = $user->profile ?: $user->profile()->firstOrCreate([]);

        $request->validate([
            'agreed' => 'required|boolean|accepted',
        ]);

        $profile->update([
            'is_terms_agreed' => true,
        ]);

        return response()->json(['success' => true]);
    }

    public function saveStep3(Request $request)
    {
        $user = auth()->user();
        $profile = $user->profile ?: $user->profile()->firstOrCreate([]);

        if (! $profile->is_terms_agreed) {
            return response()->json([
                'message' => 'Please accept the terms and conditions first.'
            ], 422);
        }

        $request->validate([
            'signature_type' => 'required|in:draw,upload,type',
            'signature_data' => 'required|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'live_photo' => 'required|string', // Base64 expected
        ]);

        $signatureData = $request->signature_data;

        if ($request->signature_type === 'upload' && $request->hasFile('signature_file')) {
            $path = $request->file('signature_file')->store('signatures', 'public');
            $signatureData = $path;
        }

        $livePhotoPath = null;
        if ($request->live_photo) {
            $image_parts = explode(";base64,", $request->live_photo);
            if (count($image_parts) == 2) {
                $image_base64 = base64_decode($image_parts[1]);
                $fileName = 'live_photo_' . $user->id . '_' . time() . '.jpg';
                $filePath = 'live_photos/' . $fileName;
                \Illuminate\Support\Facades\Storage::disk('public')->put($filePath, $image_base64);
                $livePhotoPath = $filePath;
            }
        }

        $profile->update([
            'is_agreement_signed' => true,
            'signature_type' => $request->signature_type,
            'signature_data' => $signatureData,
            'signature_date_time' => now(),
            'signature_device_info' => $request->header('User-Agent'),
            'signature_ip_address' => $request->ip(),
            'live_photo_path' => $livePhotoPath,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
        ]);

        // Automatically generate agreement PDF immediately upon signing
        try {
            \App\Http\Controllers\Candidate\AgreementController::ensureAgreementPdfExists($profile, true);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Step 3 agreement PDF generation warning: " . $e->getMessage());
        }

        if (! ($profile->initial_fee_paid || $profile->is_fee_paid)) {
            app(\App\Services\KrayaService::class)->syncStage($user, 'Registration Plan Payment Pending', 'Candidate Agreement Signed');
        }

        // If candidate has already paid the fee, send the registration success & agreement email immediately
        if ($profile->initial_fee_paid || $profile->is_fee_paid) {
            try {
                \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\RegistrationSuccessMail($user));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("Step 3 RegistrationSuccessMail error: " . $e->getMessage());
            }
        }

        return response()->json(['success' => true]);
    }

    public function initiatePayment(Request $request)
    {
        $user = auth()->user();
        $profile = $user->profile ?: $user->profile()->firstOrCreate([]);

        $hasSigned = $profile->is_agreement_signed
            || ! empty($profile->signature_data)
            || ! empty($profile->agreement_signed_at)
            || ! empty($profile->agreement_pdf_path)
            || $profile->is_manual_agreement;

        if (! $hasSigned) {
            return response()->json([
                'success' => false,
                'message' => 'Please complete and sign the placement agreement before proceeding to payment.'
            ], 422);
        }

        $request->validate([
            'plan_type' => 'required|in:standard,premium'
        ]);

        if ($profile->initial_fee_paid || $profile->is_fee_paid) {
            return response()->json(['success' => false, 'message' => 'You have already paid the registration fee.']);
        }

        $planType = $request->plan_type;
        $amount = $planType === 'standard' ? 500 : 1000;
        $transactionId = 'TXN_' . $user->id . '_' . time();

        // Pre-create transaction record in database so intent and plan choice are never lost
        \App\Models\PaymentTransaction::create([
            'candidate_id' => $user->id,
            'amount' => $amount,
            'transaction_id' => $transactionId,
            'type' => 'registration_fee',
            'status' => 'pending',
            'gateway_response' => [
                'plan_type' => $planType,
                'initiated_at' => now()->toIso8601String(),
                'ip' => $request->ip()
            ]
        ]);

        // Store plan choice in session for callback
        session([
            'last_txn_id' => $transactionId,
            'pending_plan_type' => $planType
        ]);

        $redirectUrl = route('candidate.wizard.callback');

        // Initiate payment via PhonePe V2
        $result = $this->phonePe->initiatePay($transactionId, $amount, $redirectUrl);

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'redirect_url' => $result['redirect_url']
            ]);
        }

        // Mark as failed if PhonePe initiation failed
        \App\Models\PaymentTransaction::where('transaction_id', $transactionId)->update([
            'status' => 'failed',
            'gateway_response' => ['init_error' => $result['error']]
        ]);

        \Illuminate\Support\Facades\Log::error('PhonePe Wizard Pay Initiation Failed', [
            'error' => $result['error'],
            'raw' => $result['raw'],
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to initiate payment: ' . $result['error']
        ], 400);
    }

    public function callback(Request $request)
    {
        $transactionId = $request->merchantOrderId 
            ?? $request->merchantTransactionId 
            ?? $request->orderId 
            ?? (str_starts_with($request->transactionId ?? '', 'TXN_') ? $request->transactionId : null)
            ?? session('last_txn_id');

        // Fallback: If session was lost on mobile and no ID in request, recover active user's pending transaction
        if (!$transactionId && auth()->check()) {
            $latestPending = \App\Models\PaymentTransaction::where('candidate_id', auth()->id())
                ->where('status', 'pending')
                ->where('created_at', '>=', now()->subHours(2))
                ->latest()
                ->first();
            $transactionId = $latestPending?->transaction_id;
        }

        $pendingPlanType = session('pending_plan_type');

        if (!$transactionId) {
            return redirect()->route('candidate.dashboard')->with('error', 'Payment session expired. Please check your dashboard or try again.');
        }

        // Auto-login user if session was lost on cross-site redirect
        if (!auth()->check()) {
            $candidateId = \App\Services\PaymentFulfillmentService::extractCandidateId($transactionId);
            if ($candidateId) {
                $u = \App\Models\User::find($candidateId);
                if ($u) auth()->login($u);
            }
        }

        // Verify status with PhonePe V2
        $statusResult = $this->phonePe->checkStatus($transactionId);
        
        \Illuminate\Support\Facades\Log::info('PhonePe V2 Wizard Callback', [
            'result' => $statusResult, 
            'txn' => $transactionId, 
            'plan' => $pendingPlanType
        ]);

        $isSuccess = $statusResult['success'] ?? false;
        $isPending = $statusResult['is_pending'] ?? false;
        $amountPaid = ($statusResult['amount'] ?? 0) / 100; // Convert paise to rupees

        $fulfillment = \App\Services\PaymentFulfillmentService::fulfill(
            $transactionId,
            $isSuccess,
            $amountPaid,
            $statusResult['raw'] ?? ['is_pending' => $isPending],
            $statusResult['transactionId'] ?? null,
            $pendingPlanType
        );

        // Clear session
        $request->session()->forget(['registration_plan', 'payment_txn_id', 'pending_plan_type', 'last_txn_id']);

        if ($isPending) {
            return redirect()->route('candidate.dashboard')->with('warning', 'Payment is being processed by your bank. Your registration plan will be active shortly.');
        }

        if (!$isSuccess) {
            return redirect()->route('candidate.dashboard')->with('error', 'Payment failed or was cancelled. Please try again.');
        }

        $freshProfile = $fulfillment['user']?->fresh()?->profile ?? (auth()->user()?->fresh()?->profile);
        if ($freshProfile && ! $freshProfile->hasCompletedProfileDetails()) {
            return redirect()->route('candidate.wizard', ['step' => 4])
                ->with('success', 'Payment successful! Please complete your profile details (100%) to apply for jobs.');
        }

        return redirect()->route('candidate.dashboard')->with('success', 'Payment successful! Registration complete.');
    }
}
