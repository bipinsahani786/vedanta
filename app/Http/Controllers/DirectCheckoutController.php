<?php

namespace App\Http\Controllers;

use App\Models\CandidateProfile;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\KrayaService;
use App\Services\PhonePeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DirectCheckoutController extends Controller
{
    /**
     * Shareable direct payment link landing (/pay/standard or /pay/premium).
     */
    public function landing(string $plan)
    {
        $normalized = strtolower(trim($plan));
        abort_unless(in_array($normalized, ['standard', 'premium'], true), 404);

        return view('pricing', ['autoOpenPlan' => $normalized]);
    }

    /**
     * Initiate direct PhonePe checkout from the public Plan & Pricing page
     * without requiring prior login or multi-step registration.
     */
    public function initiate(Request $request, PhonePeService $phonePe)
    {
        $validated = $request->validate([
            'plan_type' => 'required|in:standard,premium',
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
        ]);

        $planType = $validated['plan_type'];
        $amount = $planType === 'premium' ? 1000 : 500;

        $user = null;

        if (Auth::check() && Auth::user()->role === 'candidate') {
            $user = Auth::user();
        } else {
            if (empty(trim((string) ($validated['name'] ?? '')))
                || empty(trim((string) ($validated['email'] ?? '')))
                || empty(trim((string) ($validated['phone'] ?? '')))) {
                return back()
                    ->withInput()
                    ->withErrors(['checkout' => 'Please enter your full name, email address, and mobile number to proceed to payment.']);
            }

            $cleanName = trim((string) $validated['name']);
            $cleanEmail = strtolower(trim((string) $validated['email']));
            $digits = preg_replace('/\D+/', '', (string) $validated['phone']);
            $cleanPhone = strlen($digits) > 10 ? substr($digits, -10) : $digits;

            if (strlen($cleanPhone) < 10) {
                return back()
                    ->withInput()
                    ->withErrors(['phone' => 'Please enter a valid 10-digit mobile number.']);
            }

            $existing = User::where('email', $cleanEmail)
                ->orWhere('phone', $cleanPhone)
                ->orWhere('phone', '91' . $cleanPhone)
                ->first();

            if ($existing) {
                if ($existing->role !== 'candidate') {
                    return back()
                        ->withInput()
                        ->withErrors(['email' => 'This email or phone is already registered as a non-candidate account. Please use a different email/phone.']);
                }

                $existingProfile = $existing->profile;
                if ($existingProfile && ! $existingProfile->is_plan_expired && ($existingProfile->is_fee_paid || ($existingProfile->initial_fee_paid && $planType === 'standard'))) {
                    return redirect()->route('login')
                        ->with('info', 'An account with this email/phone already has an active paid plan. Please login to view your dashboard.');
                }

                if (empty($existing->email_verified_at)) {
                    $existing->forceFill(['email_verified_at' => now()])->save();
                }

                $user = $existing;
            } else {
                $user = User::create([
                    'name' => $cleanName,
                    'email' => $cleanEmail,
                    'phone' => $cleanPhone,
                    'role' => 'candidate',
                    'password' => Hash::make(Str::random(16)),
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();

                CandidateProfile::create([
                    'user_id' => $user->id,
                ]);

                try {
                    app(KrayaService::class)->upsertLead(
                        $cleanName,
                        $cleanPhone,
                        $cleanEmail,
                        'Direct Plan Checkout (' . ucfirst($planType) . ' ₹' . $amount . ')',
                        ['source' => 'Pricing Direct Checkout', 'plan_type' => $planType, 'stage' => 'Registration Plan Payment Pending']
                    );
                } catch (\Throwable $e) {
                    Log::warning('Kraya lead sync warning during direct checkout: ' . $e->getMessage());
                }
            }

            Auth::login($user);
        }

        $profile = $user->profile ?: $user->profile()->firstOrCreate([]);

        if ($profile->is_fee_paid && ! $profile->is_plan_expired) {
            return redirect()->route('candidate.payment.show')
                ->with('info', 'Your Premium plan is already active.');
        }

        if ($profile->initial_fee_paid && ! $profile->is_plan_expired && $planType === 'standard') {
            return redirect()->route('candidate.payment.show')
                ->with('info', 'Your Standard plan is already active. You can upgrade to Premium from your dashboard.');
        }

        $transactionId = 'TXN_' . $user->id . '_' . time();

        PaymentTransaction::create([
            'candidate_id' => $user->id,
            'amount' => $amount,
            'transaction_id' => $transactionId,
            'type' => 'registration_fee',
            'status' => 'pending',
            'gateway_response' => [
                'plan_type' => $planType,
                'source' => 'direct_pricing_checkout',
            ],
        ]);

        session([
            'last_txn_id' => $transactionId,
            'pending_plan_type' => $planType,
        ]);

        $redirectUrl = route('candidate.payment.callback');
        $result = $phonePe->initiatePay($transactionId, $amount, $redirectUrl);

        if (! empty($result['success']) && ! empty($result['redirect_url'])) {
            return redirect()->away($result['redirect_url']);
        }

        PaymentTransaction::where('transaction_id', $transactionId)->update([
            'status' => 'failed',
            'gateway_response' => [
                'plan_type' => $planType,
                'source' => 'direct_pricing_checkout',
                'init_error' => $result['error'] ?? 'PhonePe initiation failed',
            ],
        ]);

        return back()
            ->withInput()
            ->with('error', 'Unable to connect to payment gateway: ' . ($result['error'] ?? 'Please try again.'));
    }
}
