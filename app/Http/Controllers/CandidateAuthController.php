<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\Registered;

class CandidateAuthController extends Controller
{
    public function showRegistrationForm()
    {
        return view('auth.register_candidate');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'phone' => 'required|string|max:15',
            'category_id' => 'nullable|exists:categories,id',
            'subject_id' => 'nullable|exists:subjects,id',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Clean up unverified accounts with same email or phone so candidate can retry registration
        $unverifiedUsers = User::where(function($query) use ($request) {
            $query->where('email', $request->email)
                  ->orWhere('phone', $request->phone);
        })->whereNull('email_verified_at')->get();

        foreach ($unverifiedUsers as $unverified) {
            $unverified->profile()?->delete();
            $unverified->delete();
        }

        // Check if an existing verified user already exists with this email or phone
        $existingEmailUser = User::where('email', $request->email)->first();
        if ($existingEmailUser) {
            return back()->withInput()->withErrors([
                'email' => 'This email is already registered. Please login instead.'
            ]);
        }

        $existingPhoneUser = User::where('phone', $request->phone)->first();
        if ($existingPhoneUser) {
            return back()->withInput()->withErrors([
                'phone' => 'This mobile number is already registered. Please login instead.'
            ]);
        }

        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'role' => 'candidate',
                'password' => Hash::make($request->password),
            ]);

            $profileData = [];
            if ($request->filled('category_id')) $profileData['category_id'] = $request->category_id;
            if ($request->filled('subject_id')) $profileData['subject_id'] = $request->subject_id;

            $user->profile()->firstOrCreate($profileData);

            try {
                app(\App\Services\KrayaService::class)->syncUserLead(
                    $user->load(['profile.category', 'profile.subject']),
                    'Candidate Registration'
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Kraya sync failed on candidate registration: ' . $e->getMessage());
            }

            // Process Referral — Priority: form input > session > cookie
            $referralCode = $request->input('referral_code')
                ?: session('referral_code')
                ?: $request->cookie('vpa_referral_code');

            if ($referralCode) {
                $referralSource = $request->input('referral_source')
                    ?: session('referral_source', 'other');
                \App\Services\ReferralService::recordReferral($user, $referralCode, $referralSource);
                // Clear session referral data after consumption
                session()->forget(['referral_code', 'referral_source']);
            }

            event(new Registered($user));
            Auth::login($user);
            session()->flash('candidate_just_logged_in', true);
            session(['candidate_pending_incomplete_modal' => true]);

            return redirect()->route('candidate.wizard');
        } catch (\Illuminate\Database\UniqueConstraintViolationException | \Illuminate\Database\QueryException $e) {
            // In case of rapid double-clicks from mobile, if user was just created, auto-login or return friendly message
            $existingUser = User::where('email', $request->email)->first();
            if ($existingUser && Hash::check($request->password, $existingUser->password)) {
                Auth::login($existingUser);
                return redirect()->route('candidate.wizard');
            }

            return back()->withInput()->withErrors([
                'email' => 'This email or phone is already registered. Please login to continue.'
            ]);
        }
    }
}
