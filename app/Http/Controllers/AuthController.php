<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Models\User;

class AuthController extends Controller
{
    public function showLoginForm(Request $request)
    {
        $role = $request->query('role', 'candidate');
        if (!in_array($role, ['candidate', 'employer'])) {
            $role = 'candidate';
        }
        return view('auth.login', compact('role'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if (Auth::attempt($credentials, $request->has('remember'))) {
            $request->session()->regenerate();
            $request->session()->forget(['admin_id', 'impersonate_admin_id']);
            $user = Auth::user();
            $this->markPortalLoginPopupFlags($user);

            $mustChangePassword = $user->isCandidate() && $user->requiresPasswordChange();

            if ($request->wantsJson() || $request->ajax()) {
                $isRegistered = $user->isCandidate()
                    ? $user->hasEligibleActiveRegistration()
                    : $user->canViewJobProtectedDetails();
                return response()->json([
                    'success' => true,
                    'is_registered' => $isRegistered,
                    'must_change_password' => $mustChangePassword,
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'role' => $user->role,
                    ],
                    'redirect' => $mustChangePassword
                        ? route('candidate.force-password.show')
                        : $request->input('return_to', $user->role === 'candidate' ? '/candidate/dashboard' : '/admin/dashboard'),
                ]);
            }

            if ($mustChangePassword) {
                return redirect()
                    ->route('candidate.force-password.show')
                    ->with('warning', 'You logged in with a temporary password. Please set a new private password to continue.');
            }

            if ($request->filled('return_to')) {
                return redirect($request->input('return_to'));
            }

            return $this->redirectAuthenticatedUser($user);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => 'The provided credentials do not match our records.'
            ], 422);
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function showOtpForm()
    {
        return view('auth.otp');
    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email'
        ]);

        $user = User::where('email', $request->email)->first();
        $otp = rand(100000, 999999);
        
        $user->otp = $otp;
        $user->otp_expires_at = now()->addMinutes(10);
        $user->save();

        // Send OTP email (using basic raw mail for simplicity)
        try {
            Mail::raw("Your Vedanta Placement Agency login OTP is: $otp. It is valid for 10 minutes.", function ($message) use ($user) {
                $message->to($user->email)
                        ->subject('Login OTP - Vedanta Placement Agency');
            });
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('OTP Email Failed: ' . $e->getMessage());
        }

        // Store email in session to verify OTP
        session(['otp_email' => $user->email]);

        return redirect()->route('login.otp')->with('success', 'OTP has been sent to your email.');
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|string|size:6'
        ]);

        $email = session('otp_email');
        if (!$email) {
            return redirect()->route('login')->withErrors(['email' => 'Session expired. Please try again.']);
        }

        $user = User::where('email', $email)
            ->where('otp', $request->otp)
            ->where('otp_expires_at', '>', now())
            ->first();

        if ($user) {
            // Clear OTP
            $user->otp = null;
            $user->otp_expires_at = null;
            $user->save();

            session()->forget('otp_email');

            Auth::login($user, true); // login and remember
            $request->session()->regenerate();
            $request->session()->forget(['admin_id', 'impersonate_admin_id']);

            return $this->redirectAuthenticatedUser($user);
        }

        return back()->withErrors(['otp' => 'Invalid or expired OTP.']);
    }

    protected function markPortalLoginPopupFlags(User $user): void
    {
        if ($user->role === 'employer') {
            session()->flash('employer_just_logged_in', true);
        } elseif ($user->role === 'candidate') {
            session()->flash('candidate_just_logged_in', true);
            session([
                'candidate_pending_incomplete_modal' => true,
                'candidate_pending_upgrade_modal' => true,
            ]);
        }
    }

    protected function redirectAuthenticatedUser(User $user)
    {
        if ($user->role === 'admin') {
            return redirect()->intended('/admin/dashboard');
        }

        if ($user->role === 'employer') {
            $this->markPortalLoginPopupFlags($user);
            return redirect()->intended('/employer/dashboard');
        }

        if ($user->requiresPasswordChange()) {
            return redirect()
                ->route('candidate.force-password.show')
                ->with('warning', 'You signed in with a temporary password. Please set a new private password to continue.');
        }

        $this->markPortalLoginPopupFlags($user);

        return redirect()->intended('/candidate/dashboard');
    }
}
