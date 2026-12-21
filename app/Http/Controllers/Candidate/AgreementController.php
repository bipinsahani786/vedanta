<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationSuccessMail;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AgreementController extends Controller
{
    public function show(Request $request)
    {
        $user = auth()->user();
        $profile = $user->profile ?: $user->profile()->firstOrCreate([]);

        if (! $profile->is_agreement_signed) {
            $step = $profile->is_terms_agreed ? 2 : 1;
            return redirect()->route('candidate.wizard', ['step' => $step])->with('info', 'Please complete your live camera photo and agreement signature.');
        }

        $forceSignForm = $request->boolean('sign');

        return view('candidate.agreement.show', compact('user', 'profile', 'forceSignForm'));
    }

    public function preview(Request $request)
    {
        $user = auth()->user();
        $profile = $user ? $user->profile : null;

        if (! $profile) {
            return redirect()->route('candidate.dashboard')->with('error', 'Candidate profile not found.');
        }

        return self::renderAgreementStream($user, $profile);
    }

    public function sign(Request $request)
    {
        $user = auth()->user();
        $profile = $user->profile ?: $user->profile()->firstOrCreate([]);

        $request->validate([
            'signature' => 'required|string',
            'terms_accepted' => 'required|accepted',
            'live_photo' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $sigData = $request->signature;
        $sigType = 'draw';

        $updates = [
            'is_agreement_signed' => true,
            'signature_type' => $sigType,
            'signature_data' => $sigData,
            'signature_date_time' => now(),
            'agreement_signed_at' => now(),
            'signature_ip_address' => $request->ip(),
            'signature_device_info' => $request->header('User-Agent'),
        ];

        if ($request->filled('live_photo') && preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/s', (string) $request->live_photo, $m)) {
            $binary = base64_decode($m[2], true);
            if ($binary !== false && strlen($binary) > 200 && strlen($binary) <= 5_000_000) {
                $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
                $livePhotoPath = 'live_photos/live_photo_' . $user->id . '_' . time() . '.' . $ext;
                Storage::disk('public')->put($livePhotoPath, $binary);
                $updates['live_photo_path'] = $livePhotoPath;
            }
        }

        if ($request->filled('latitude') && $request->filled('longitude')) {
            $updates['latitude'] = round((float) $request->latitude, 7);
            $updates['longitude'] = round((float) $request->longitude, 7);
        }

        // Update profile
        $profile->update($updates);
        $profile->refresh();

        $fileName = self::generateDomPdfAgreement($user, $profile);
        $profile->update(['agreement_pdf_path' => $fileName]);

        // Send signed agreement email
        try {
            Mail::to($user->email)->send(new RegistrationSuccessMail($user));
        } catch (\Throwable $e) {
            Log::error('Failed to send RegistrationSuccessMail on agreement sign: '.$e->getMessage());
        }

        return redirect()->route('candidate.dashboard')->with('success', 'Agreement digitally signed successfully.');
    }

    public function download(Request $request)
    {
        try {
            $user = auth()->user();
            $profile = $user ? $user->profile : null;

            if (! $profile || (! $profile->is_agreement_signed && ! $profile->signature_data && ! $profile->agreement_pdf_path)) {
                return redirect()->route('candidate.dashboard')->with('error', 'Agreement not signed yet.');
            }

            // If a manual agreement was uploaded by admin, download it directly (same as preview)
            if ($profile->agreement_pdf_path && Storage::disk('public')->exists($profile->agreement_pdf_path) && $profile->is_manual_agreement) {
                $fullFilePath = Storage::disk('public')->path($profile->agreement_pdf_path);
                $cleanName = preg_replace('/[^A-Za-z0-9_]/', '_', $user->name ?? 'Candidate');

                return response()->download($fullFilePath, 'Candidate_Agreement_'.$cleanName.'.pdf', [
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                ]);
            }

            // Always generate a fresh PDF (same as what the agreement preview section shows)
            // This ensures the downloaded PDF matches exactly what is displayed in the agreement section
            $cleanName = preg_replace('/[^A-Za-z0-9_]/', '_', $user->name ?? 'Candidate');

            $sigInfo = self::getSignatureDataForPdf($user, $profile);

            $date = $profile->signature_date_time
                ? \Carbon\Carbon::parse($profile->signature_date_time)->format('d M Y')
                : \Carbon\Carbon::now()->format('d M Y');

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.candidate-agreement', [
                'user'           => $user,
                'profile'        => $profile,
                'date'           => $date,
                'signature'      => $sigInfo['signature'],
                'signature_type' => $sigInfo['type'],
            ]);

            $pdf->setPaper('a4', 'portrait');
            $pdf->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled'      => true,
                'defaultFont'          => 'DejaVu Sans',
            ]);

            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="Candidate_Agreement_'.$cleanName.'.pdf"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
            ]);
        } catch (\Throwable $e) {
            \Log::error('Agreement download failed: '.$e->getMessage());

            return redirect()->route('candidate.dashboard')->with('error', 'Could not generate or download agreement PDF: '.$e->getMessage());
        }
    }

    public static function ensureAgreementPdfExists($profile, $forceRegenerate = false)
    {
        if (! $profile) {
            return null;
        }

        $hasSigned = (bool) (
            $profile->is_agreement_signed
            || ! empty($profile->signature_data)
            || ! empty($profile->signature_date_time)
            || ! empty($profile->agreement_signed_at)
            || $profile->is_manual_agreement
        );

        // Never auto-generate or mark an unsigned candidate as signed unless explicitly forced (e.g. after signing)
        if (! $forceRegenerate && ! $hasSigned) {
            return null;
        }

        $profile->ensureIdsAssigned();
        $user = $profile->user;
        if (! $user) {
            return null;
        }

        // Only skip regeneration for an existing PDF when NOT explicitly force-regenerating (e.g. re-signing)
        if (! $forceRegenerate && $profile->agreement_pdf_path && Storage::disk('public')->exists($profile->agreement_pdf_path)) {
            return $profile->agreement_pdf_path;
        }

        $fileName = self::generateDomPdfAgreement($user, $profile);
        $updates = ['agreement_pdf_path' => $fileName];
        if ($hasSigned || $forceRegenerate) {
            $updates['is_agreement_signed'] = true;
        }
        $profile->update($updates);

        return $fileName;
    }

    public static function renderAgreementStream($user, $profile)
    {
        if ($profile) {
            $profile->ensureIdsAssigned();
        }

        // If a manual agreement was uploaded by admin, stream the exact uploaded PDF file directly
        if ($profile && $profile->agreement_pdf_path && Storage::disk('public')->exists($profile->agreement_pdf_path)) {
            if ($profile->is_manual_agreement && ! request()->has('regenerate')) {
                $fullPath = Storage::disk('public')->path($profile->agreement_pdf_path);
                $cleanName = preg_replace('/[^A-Za-z0-9_]/', '_', $user->name ?? 'Candidate');

                return response()->file($fullPath, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="Candidate_Agreement_'.$cleanName.'.pdf"',
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                ]);
            }
        }

        $sigInfo = self::getSignatureDataForPdf($user, $profile);

        $date = $profile->signature_date_time
            ? Carbon::parse($profile->signature_date_time)->format('d M Y')
            : Carbon::now()->format('d M Y');

        $pdf = Pdf::loadView('pdf.candidate-agreement', [
            'user' => $user,
            'profile' => $profile,
            'date' => $date,
            'signature' => $sigInfo['signature'],
            'signature_type' => $sigInfo['type'],
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOptions([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'DejaVu Sans',
        ]);

        $cleanName = preg_replace('/[^A-Za-z0-9_]/', '_', $user->name ?? 'Candidate');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Candidate_Agreement_'.$cleanName.'.pdf"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public static function generateDomPdfAgreement($user, $profile)
    {
        $sigInfo = self::getSignatureDataForPdf($user, $profile);

        $date = $profile->signature_date_time
            ? Carbon::parse($profile->signature_date_time)->format('d M Y')
            : Carbon::now()->format('d M Y');

        $pdf = Pdf::loadView('pdf.candidate-agreement', [
            'user' => $user,
            'profile' => $profile,
            'date' => $date,
            'signature' => $sigInfo['signature'],
            'signature_type' => $sigInfo['type'],
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOptions([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'DejaVu Sans',
        ]);

        $fileName = 'agreements/agreement_'.$user->id.'_'.time().'.pdf';
        Storage::disk('public')->put($fileName, $pdf->output());

        return $fileName;
    }

    public static function generateStampedPdf($user, $profile, $signatureData = null, $sigType = 'draw')
    {
        return self::generateDomPdfAgreement($user, $profile);
    }

    public static function getSignatureDataForPdf($user, $profile)
    {
        $signatureDataRaw = $profile->signature_data;
        $signatureType = $profile->signature_type ?: 'type';

        if (! $signatureDataRaw) {
            return [
                'signature' => $user->name ?? 'Candidate',
                'type' => 'type',
            ];
        }

        if ($signatureType === 'type') {
            return [
                'signature' => $signatureDataRaw,
                'type' => 'type',
            ];
        }

        if (Str::startsWith($signatureDataRaw, 'data:image')) {
            return [
                'signature' => $signatureDataRaw,
                'type' => 'draw',
            ];
        }

        if ($signatureType === 'upload' || Storage::disk('public')->exists($signatureDataRaw)) {
            $path = Storage::disk('public')->path($signatureDataRaw);
            if (file_exists($path)) {
                $ext = pathinfo($path, PATHINFO_EXTENSION);

                return [
                    'signature' => 'data:image/'.$ext.';base64,'.base64_encode(file_get_contents($path)),
                    'type' => 'upload',
                ];
            }
        }

        // Try raw base64 string
        $decoded = @base64_decode($signatureDataRaw, true);
        if ($decoded !== false && strlen($decoded) > 50) {
            return [
                'signature' => 'data:image/png;base64,'.base64_encode($decoded),
                'type' => 'draw',
            ];
        }

        return [
            'signature' => $signatureDataRaw ?: ($user->name ?? 'Candidate'),
            'type' => 'type',
        ];
    }
}
