<?php

namespace App\Http\Controllers;

use App\Mail\StandaloneAgreementMail;
use App\Models\StandaloneAgreement;
use App\Models\User;
use App\Notifications\StandaloneAgreementSigned;
use App\Services\StandaloneAgreementPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class StandaloneAgreementSignController extends Controller
{
    public function __construct(private readonly StandaloneAgreementPdfService $pdfService)
    {
    }

    public function show(string $token)
    {
        $agreement = StandaloneAgreement::where('token', $token)->firstOrFail();

        return view('standalone_agreement.sign', [
            'agreement' => $agreement,
            'isSigned' => $agreement->isSigned(),
            'isExpired' => $agreement->isExpired(),
            'sentDateIst' => StandaloneAgreement::formatIst($agreement->sent_at),
            'expiresDateIst' => StandaloneAgreement::formatIst($agreement->expires_at),
            'signedDateIst' => StandaloneAgreement::formatIst($agreement->signed_at),
        ]);
    }

    public function submit(Request $request, string $token)
    {
        $agreement = StandaloneAgreement::where('token', $token)->firstOrFail();

        if ($agreement->isSigned()) {
            return redirect()
                ->route('standalone-agreement.show', ['token' => $agreement->token])
                ->with('success', 'This agreement has already been digitally signed and submitted.');
        }

        if ($agreement->isExpired()) {
            return redirect()
                ->route('standalone-agreement.show', ['token' => $agreement->token])
                ->with('error', 'This agreement link has expired. Please contact Vedanta Placement Agency for a fresh link.');
        }

        $validated = $request->validate([
            'signer_name' => 'required|string|min:2|max:255',
            'recipient_phone' => 'nullable|string|max:30',
            'signature_type' => 'required|in:draw,type,upload',
            'drawn_signature' => 'required_if:signature_type,draw|nullable|string',
            'typed_signature' => 'required_if:signature_type,type|nullable|string|min:2|max:255',
            'signature_file' => 'required_if:signature_type,upload|nullable|image|mimes:png,jpg,jpeg|max:2048',
            'live_photo' => 'required|string',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'terms_accepted' => 'accepted',
        ], [
            'signer_name.required' => 'Please enter your full legal name.',
            'drawn_signature.required_if' => 'Please draw your signature in the signature box.',
            'typed_signature.required_if' => 'Please type your signature name.',
            'signature_file.required_if' => 'Please upload your signature image.',
            'live_photo.required' => 'Please capture your live camera photo before submitting.',
            'latitude.required' => 'Please share your live location before submitting.',
            'longitude.required' => 'Please share your live location before submitting.',
            'terms_accepted.accepted' => 'Please confirm that you have read and accept the agreement terms.',
        ]);

        if ($validated['signature_type'] === 'draw') {
            $drawn = (string) $validated['drawn_signature'];
            if (!str_starts_with($drawn, 'data:image/png;base64,') || strlen($drawn) < 200) {
                return back()
                    ->withInput()
                    ->withErrors(['drawn_signature' => 'Please draw a clear signature before submitting.']);
            }
            if (strlen($drawn) > 2_000_000) {
                return back()
                    ->withInput()
                    ->withErrors(['drawn_signature' => 'The signature image is too large. Please clear and draw again.']);
            }
        }

        $livePhotoRaw = (string) $validated['live_photo'];
        if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/s', $livePhotoRaw, $photoMatch)) {
            return back()
                ->withInput()
                ->withErrors(['live_photo' => 'Invalid live camera photo. Please capture your photo again.']);
        }

        $livePhotoBinary = base64_decode($photoMatch[2], true);
        if ($livePhotoBinary === false || strlen($livePhotoBinary) < 500 || strlen($livePhotoBinary) > 5_000_000) {
            return back()
                ->withInput()
                ->withErrors(['live_photo' => 'Invalid or oversized live camera photo. Please capture again.']);
        }

        $photoExt = $photoMatch[1] === 'jpeg' ? 'jpg' : $photoMatch[1];
        $livePhotoPath = 'live_photos/standalone_' . $agreement->id . '_' . time() . '.' . $photoExt;
        Storage::disk('public')->put($livePhotoPath, $livePhotoBinary);

        $uploadedSignaturePath = null;
        if ($validated['signature_type'] === 'upload' && $request->hasFile('signature_file')) {
            $uploadedSignaturePath = $request->file('signature_file')->store('signatures', 'public');
        }

        $completedNow = DB::transaction(function () use ($agreement, $validated, $request, $livePhotoPath, $uploadedSignaturePath) {
            $locked = StandaloneAgreement::whereKey($agreement->id)->lockForUpdate()->firstOrFail();
            if ($locked->isSigned()) {
                return false;
            }

            $signerName = trim($validated['signer_name']);
            $signatureData = match ($validated['signature_type']) {
                'draw' => (string) $validated['drawn_signature'],
                'upload' => (string) $uploadedSignaturePath,
                default => trim((string) $validated['typed_signature']),
            };

            $locked->update([
                'status' => 'signed',
                'signer_name' => $signerName,
                'recipient_name' => $locked->recipient_name ?: $signerName,
                'recipient_phone' => !empty($validated['recipient_phone'])
                    ? trim((string) $validated['recipient_phone'])
                    : $locked->recipient_phone,
                'signature_type' => $validated['signature_type'],
                'signature_data' => $signatureData,
                'live_photo_path' => $livePhotoPath,
                'terms_accepted' => true,
                'signed_at' => now(),
                'signer_ip' => $request->ip(),
                'signer_user_agent' => (string) $request->userAgent(),
                'latitude' => round((float) $validated['latitude'], 7),
                'longitude' => round((float) $validated['longitude'], 7),
            ]);

            return true;
        });

        $agreement->refresh();

        if (!$completedNow) {
            Storage::disk('public')->delete($livePhotoPath);
            if ($uploadedSignaturePath) {
                Storage::disk('public')->delete($uploadedSignaturePath);
            }

            return redirect()
                ->route('standalone-agreement.show', ['token' => $agreement->token])
                ->with('success', 'This agreement has already been digitally signed and submitted.');
        }

        $this->pdfService->generateAndStore($agreement);

        // Sync updated photo, signature & verification data to matching candidate profile if one exists
        try {
            $matchingCandidate = User::where('role', 'candidate')
                ->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $agreement->recipient_email))])
                ->with('profile')
                ->first();

            if ($matchingCandidate && $matchingCandidate->profile) {
                $candProfile = $matchingCandidate->profile;
                $candProfile->update([
                    'is_agreement_signed' => true,
                    'signature_type' => $agreement->signature_type,
                    'signature_data' => $agreement->signature_data,
                    'signature_date_time' => $agreement->signed_at ?: now(),
                    'agreement_signed_at' => $agreement->signed_at ?: now(),
                    'signature_ip_address' => $agreement->signer_ip,
                    'signature_device_info' => $agreement->signer_user_agent,
                    'live_photo_path' => $agreement->live_photo_path,
                    'latitude' => $agreement->latitude,
                    'longitude' => $agreement->longitude,
                ]);
                $candProfile->refresh();
                \App\Http\Controllers\Candidate\AgreementController::ensureAgreementPdfExists($candProfile, true);
            }
        } catch (\Throwable $e) {
            Log::warning('Failed syncing standalone agreement to candidate profile: ' . $e->getMessage());
        }

        try {
            Mail::to($agreement->recipient_email)->send(new StandaloneAgreementMail($agreement->fresh(), 'signed_copy'));
        } catch (\Throwable $e) {
            Log::warning('Standalone signed copy email failed', [
                'agreement_id' => $agreement->id,
                'error' => $e->getMessage(),
            ]);
        }

        try {
            User::where('role', 'admin')->get()->each(function (User $admin) use ($agreement) {
                $admin->notify(new StandaloneAgreementSigned($agreement));
            });
        } catch (\Throwable $e) {
            Log::warning('Standalone agreement admin notification failed', [
                'agreement_id' => $agreement->id,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('standalone-agreement.show', ['token' => $agreement->token])
            ->with('success', 'Agreement signed and submitted successfully. You can now download your signed PDF copy.');
    }

    public function download(string $token)
    {
        $agreement = StandaloneAgreement::where('token', $token)->firstOrFail();

        if (!$agreement->isSigned()) {
            abort(404, 'Signed agreement copy is not available yet.');
        }

        return $this->pdfService->buildPdfResponse($agreement, 'attachment');
    }
}
