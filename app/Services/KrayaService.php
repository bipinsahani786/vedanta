<?php

namespace App\Services;

use App\Models\ContactLead;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class KrayaService
{
    public function isConfigured(): bool
    {
        $enabled = (bool) config('services.kraya.enabled', false);
        $apiKey = trim((string) config('services.kraya.api_key', ''));
        $leadsUrl = trim((string) config('services.kraya.leads_url', ''));

        return $enabled && $apiKey !== '' && $leadsUrl !== '';
    }

    public function formatPhone(?string $rawPhone): ?string
    {
        $raw = trim((string) $rawPhone);
        if ($raw === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return null;
        }

        $countryCode = preg_replace('/\D+/', '', (string) config('services.kraya.default_country_code', '91')) ?: '91';

        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) === 10) {
            return '+' . $countryCode . $digits;
        }

        if (strlen($digits) >= 11 && strlen($digits) <= 15) {
            if (str_starts_with($raw, '+') || str_starts_with($digits, $countryCode)) {
                return '+' . $digits;
            }

            return '+' . $digits;
        }

        return null;
    }

    /**
     * Push or update a lead on Kraya Leads API safely (never breaks caller flow on network error).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function upsertLead(
        string $name,
        ?string $rawPhone,
        ?string $email = null,
        ?string $notes = null,
        array $attributes = []
    ): bool {
        if (! $this->isConfigured()) {
            return false;
        }

        $cleanName = trim($name);
        $formattedPhone = $this->formatPhone($rawPhone);

        if ($cleanName === '' || $formattedPhone === null) {
            return false;
        }

        $payload = [
            'name' => mb_substr($cleanName, 0, 255),
            'phone' => $formattedPhone,
        ];

        $cleanEmail = trim((string) $email);
        if ($cleanEmail !== '' && filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            $payload['email'] = strtolower($cleanEmail);
        }

        $cleanNotes = trim((string) $notes);
        if ($cleanNotes !== '') {
            $payload['notes'] = mb_substr($cleanNotes, 0, 4000);
        }

        $stage = trim((string) ($attributes['stage'] ?? config('services.kraya.default_stage', '')));
        if ($stage !== '') {
            $payload['stage'] = $stage;
        }

        $pipeline = trim((string) config('services.kraya.default_pipeline', ''));
        if ($pipeline !== '') {
            $payload['pipeline'] = $pipeline;
        }

        $sequence = trim((string) config('services.kraya.default_sequence', ''));
        if ($sequence !== '') {
            $payload['sequence'] = $sequence;
        }

        foreach ($attributes as $key => $value) {
            if (is_string($key) && $key !== '' && $value !== null && $value !== '' && ! array_key_exists($key, $payload)) {
                $payload[$key] = is_scalar($value) ? (string) $value : json_encode($value);
            }
        }

        try {
            $verify = filter_var(
                config('services.kraya.whatsapp_verify_ssl', true),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            ) ?? true;

            $response = Http::withHeaders([
                'X-KRAYA-API-KEY' => (string) config('services.kraya.api_key'),
                'Accept' => 'application/json',
            ])
                ->asJson()
                ->withOptions(['verify' => $verify])
                ->connectTimeout((int) config('services.kraya.connect_timeout', 3))
                ->timeout((int) config('services.kraya.timeout', 5))
                ->post((string) config('services.kraya.leads_url'), $payload);

            if (! $response->successful()) {
                Log::warning('Kraya Leads API returned unsuccessful response', [
                    'status' => $response->status(),
                    'source' => $payload['source'] ?? 'website',
                    'body' => mb_substr($response->body(), 0, 500),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('Kraya Leads API request failed safely', [
                'source' => $payload['source'] ?? 'website',
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function syncContactLead(ContactLead $lead): bool
    {
        return $this->upsertLead(
            (string) $lead->name,
            $lead->phone,
            $lead->email,
            $lead->message,
            [
                'source' => 'Website Contact Form',
                'contact_lead_id' => $lead->id,
                'stage' => 'New Lead',
            ]
        );
    }

    public function syncUserLead(User $user, string $source = 'Website Registration', array $extra = []): bool
    {
        $notesParts = [$source . ' (' . ucfirst((string) $user->role) . ')'];

        if ($user->role === 'candidate' && $user->relationLoaded('profile') && $user->profile) {
            $cat = $user->profile->category?->name;
            $sub = $user->profile->subject?->name;
            if ($cat || $sub) {
                $notesParts[] = 'Category/Subject: ' . trim(implode(' - ', array_filter([$cat, $sub])));
            }
        } elseif ($user->role === 'employer' && $user->relationLoaded('employerProfile') && $user->employerProfile) {
            if (! empty($user->employerProfile->school_name)) {
                $notesParts[] = 'School: ' . $user->employerProfile->school_name;
            }
        }

        $defaultStage = $user->role === 'employer' ? 'School Requirement Received' : 'New Lead';

        return $this->upsertLead(
            (string) $user->name,
            $user->phone,
            $user->email,
            implode(' | ', $notesParts),
            array_merge([
                'source' => $source,
                'role' => $user->role,
                'portal_user_id' => $user->id,
                'stage' => $defaultStage,
            ], $extra)
        );
    }

    /**
     * Move/update a portal user's lead stage on Kraya CRM safely.
     */
    public function syncStage(User $user, string $stage, string $source = 'Portal Stage Sync', array $extra = []): bool
    {
        return $this->syncUserLead($user, $source, array_merge([
            'stage' => $stage,
        ], $extra));
    }
}
