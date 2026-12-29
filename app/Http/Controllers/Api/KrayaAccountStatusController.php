<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KrayaAccountStatusController extends Controller
{
    /**
     * Read-only account status lookup for Kraya WhatsApp assistant.
     * Returns HTTP 200 even when no matching account is found, and never exposes PII.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $configuredKey = (string) config('services.kraya.account_status_api_key', '');
        $providedKey = (string) $request->header('X-Api-Key', '');

        if ($configuredKey === '' || $providedKey === '' || ! hash_equals($configuredKey, $providedKey)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $digits = preg_replace('/\D+/', '', (string) $request->input('phone', '')) ?? '';
        if ($digits === '' || strlen($digits) < 10) {
            return response()->json(['found' => false], 200);
        }

        $user = $this->findAccountByPhoneDigits($digits);
        if (! $user) {
            return response()->json(['found' => false], 200);
        }

        if ($user->isCandidate()) {
            $profile = $user->profile;
            $isProfileComplete = $profile ? $profile->hasCompletedProfileDetails() : false;
            $isAgreementSigned = $profile && (
                $profile->is_agreement_signed ||
                ! empty($profile->agreement_signed_at) ||
                ! empty($profile->agreement_pdf_path) ||
                $profile->is_manual_agreement
            );

            return response()->json([
                'found' => true,
                'account_type' => 'candidate',
                'profile_status' => $isProfileComplete ? 'complete' : 'incomplete',
                'agreement_status' => $isAgreementSigned ? 'signed' : 'pending',
            ], 200);
        }

        if ($user->isEmployer()) {
            $employerProfile = $user->employerProfile;
            $isAgreementSigned = $employerProfile && $employerProfile->agreement_status === 'approved';

            return response()->json([
                'found' => true,
                'account_type' => 'school',
                'agreement_status' => $isAgreementSigned ? 'signed' : 'pending',
            ], 200);
        }

        return response()->json(['found' => false], 200);
    }

    /**
     * Find a candidate or employer account matching the incoming digits-only phone number.
     */
    private function findAccountByPhoneDigits(string $digits): ?User
    {
        $variants = $this->buildPhoneVariants($digits);

        $user = User::query()
            ->with(['profile', 'employerProfile'])
            ->whereIn('role', ['candidate', 'employer'])
            ->whereIn('phone', $variants)
            ->first();

        if ($user) {
            return $user;
        }

        $normalizedTargets = array_values(array_unique(array_filter([
            $digits,
            strlen($digits) >= 10 ? substr($digits, -10) : null,
            strlen($digits) === 10 ? '91' . $digits : null,
        ])));

        if (empty($normalizedTargets)) {
            return null;
        }

        $expr = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(phone, ''), ' ', ''), '-', ''), '+', ''), '(', ''), ')', '')";
        $placeholders = implode(', ', array_fill(0, count($normalizedTargets), '?'));

        return User::query()
            ->with(['profile', 'employerProfile'])
            ->whereIn('role', ['candidate', 'employer'])
            ->whereRaw("{$expr} IN ({$placeholders})", $normalizedTargets)
            ->first();
    }

    /**
     * Build common Indian & international phone string formats for indexed lookup.
     *
     * @return array<int, string>
     */
    private function buildPhoneVariants(string $digits): array
    {
        $variants = [$digits, '+' . $digits];

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $local = substr($digits, 2);
            $variants[] = $local;
            $variants[] = '+91' . $local;
            $variants[] = '+91 ' . $local;
            $variants[] = '0' . $local;
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $local = substr($digits, 1);
            $variants[] = $local;
            $variants[] = '91' . $local;
            $variants[] = '+91' . $local;
        } elseif (strlen($digits) === 10) {
            $variants[] = '91' . $digits;
            $variants[] = '+91' . $digits;
            $variants[] = '0' . $digits;
        }

        return array_values(array_unique($variants));
    }
}
