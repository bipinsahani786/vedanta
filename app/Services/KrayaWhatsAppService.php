<?php

namespace App\Services;

use App\Models\SiteSetting;
use App\Models\User;
use App\Models\WhatsAppMessageLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class KrayaWhatsAppService
{
    public const CACHE_TEMPLATES_KEY = 'kraya_wa_approved_templates_v2';
    public const SETTING_MASTER_KEY = 'wa_api_master_enabled';
    public const SETTING_DEFAULT_FROM_KEY = 'wa_api_from_number';
    public const COOLDOWN_MINUTES = 10;

    /**
     * Catalog of application modules/events with Option 1 hybrid defaults.
     * Sequence-overlap reminders default OFF so Kraya sequences do not duplicate them.
     */
    public function eventCatalog(): array
    {
        return [
            'payment_confirmed' => [
                'label' => 'Candidate Plan / Upgrade / Renewal Payment Confirmed',
                'module' => 'Payments & Fulfillment',
                'group' => 'transactional',
                'default_enabled' => true,
                'default_template' => 'vpa_payment_confirmed',
                'description' => 'Sent immediately after PhonePe / Razorpay / Manual plan activation succeeds.',
                'param_hint' => 'Auto-sends Lead First Name if template expects 1 variable.',
            ],
            'service_charge_received' => [
                'label' => 'Placement Service Charge Invoice Settled',
                'module' => 'Service Charge & Billing',
                'group' => 'transactional',
                'default_enabled' => true,
                'default_template' => 'vpa_service_charge_received',
                'description' => 'Sent when a candidate pays their placement service charge online or via Admin CRM.',
                'param_hint' => 'Variable 1: Candidate First Name',
            ],
            'application_shortlisted' => [
                'label' => 'Profile Shortlisted / Forwarded to School',
                'module' => 'Job Applications',
                'group' => 'transactional',
                'default_enabled' => true,
                'default_template' => 'vpa_profile_forwarded',
                'description' => 'Sent when an application status changes to Shortlisted.',
                'param_hint' => 'Variable 1: Candidate First Name',
            ],
            'interview_scheduled' => [
                'label' => 'Interview Scheduled / Rescheduled',
                'module' => 'Job Applications',
                'group' => 'transactional',
                'default_enabled' => true,
                'default_template' => 'vpa_interview_preparation',
                'description' => 'Sent when an interview is scheduled or updated in Candidate CRM / Applications.',
                'param_hint' => 'Variable 1: Candidate First Name',
            ],
            'application_hold' => [
                'label' => 'Application Kept on Hold',
                'module' => 'Job Applications',
                'group' => 'transactional',
                'default_enabled' => true,
                'default_template' => 'vpa_application_on_hold',
                'description' => 'Sent when an application status is updated to Hold.',
                'param_hint' => 'Variable 1: Candidate First Name',
            ],
            'application_selected' => [
                'label' => 'Candidate Selected / Hired',
                'module' => 'Job Applications',
                'group' => 'transactional',
                'default_enabled' => true,
                'default_template' => 'vpa_selected',
                'description' => 'Sent when an application status is updated to Selected / Hired.',
                'param_hint' => 'Variable 1: Candidate First Name',
            ],
            'application_rejected' => [
                'label' => 'Application Rejected / Not Selected',
                'module' => 'Job Applications',
                'group' => 'transactional',
                'default_enabled' => true,
                'default_template' => 'vpa_not_selected',
                'description' => 'Sent when an application status is updated to Rejected.',
                'param_hint' => 'Auto-sends Lead First Name if template expects 1 variable.',
            ],
            'school_sharing_shared' => [
                'label' => 'Candidate Profiles Shared with School',
                'module' => 'Schools & Shared Files',
                'group' => 'transactional',
                'default_enabled' => true,
                'default_template' => 'vpa_school_profiles_followup',
                'description' => 'Sent to the school contact when a Shared File / candidate list email is dispatched.',
                'param_hint' => 'Variable 1: School / Contact First Name',
            ],
            'standalone_agreement_sent' => [
                'label' => 'Standalone Agreement Link Sent / Resent',
                'module' => 'Send Agreement',
                'group' => 'transactional',
                'default_enabled' => true,
                'default_template' => 'vpa_agreement_reminder',
                'description' => 'Sent when Admin creates or resends a Standalone Agreement with a recipient phone number.',
                'param_hint' => 'Variable 1: Recipient First Name',
            ],
            'school_proposal_followup' => [
                'label' => 'School Proposal / Empanelment Follow-up',
                'module' => 'Schools CRM',
                'group' => 'sequence_overlap',
                'default_enabled' => false,
                'default_template' => 'vpa_school_proposal_followup',
                'description' => 'Optional follow-up trigger for Schools CRM.',
                'param_hint' => 'Variable 1: School Name',
            ],
            'school_payment_received' => [
                'label' => 'School Payment / Settlement Confirmed',
                'module' => 'Schools CRM',
                'group' => 'transactional',
                'default_enabled' => true,
                'default_template' => 'vpa_school_payment_received',
                'description' => 'Sent when a school settlement/payment action is confirmed.',
                'param_hint' => 'Variable 1: School Name',
            ],
            'onboarding_profile_reminder' => [
                'label' => 'Onboarding Reminder: Incomplete Profile',
                'module' => 'Candidate CRM Reminders (Kraya Sequence Overlap)',
                'group' => 'sequence_overlap',
                'default_enabled' => false,
                'default_template' => 'vpa_profile_reminder_1',
                'description' => 'Default OFF because Kraya runs automated drip sequences on New Leads. Turn ON to also trigger from manual CRM reminders.',
                'param_hint' => 'Variable 1: Candidate First Name',
            ],
            'onboarding_agreement_reminder' => [
                'label' => 'Onboarding Reminder: Pending Agreement',
                'module' => 'Candidate CRM Reminders (Kraya Sequence Overlap)',
                'group' => 'sequence_overlap',
                'default_enabled' => false,
                'default_template' => 'vpa_agreement_reminder',
                'description' => 'Default OFF to prevent duplicate reminders with Kraya sequence vpa_agreement_reminder.',
                'param_hint' => 'Variable 1: Candidate First Name',
            ],
            'onboarding_plan_reminder' => [
                'label' => 'Onboarding Reminder: Pending Plan Fee',
                'module' => 'Candidate CRM Reminders (Kraya Sequence Overlap)',
                'group' => 'sequence_overlap',
                'default_enabled' => false,
                'default_template' => 'vpa_plan_reminder',
                'description' => 'Default OFF to prevent duplicate reminders with Kraya sequence vpa_plan_reminder.',
                'param_hint' => 'Variable 1: Candidate First Name',
            ],
            'website_lead_welcome' => [
                'label' => 'Website Contact / Popup Lead Instant Welcome',
                'module' => 'Public Lead Forms (Kraya Sequence Overlap)',
                'group' => 'sequence_overlap',
                'default_enabled' => false,
                'default_template' => 'Welcome Message',
                'description' => 'Default OFF because Leads API already enters contacts into Kraya welcome/drip sequences.',
                'param_hint' => '0 variables',
            ],
        ];
    }

    public function isConfigured(): bool
    {
        return (bool) config('services.kraya.whatsapp_enabled', false)
            && ! empty(config('services.kraya.whatsapp_token'))
            && ! empty($this->getFromNumber());
    }

    public function isMasterEnabled(): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        return $this->readBooleanSetting(self::SETTING_MASTER_KEY, true);
    }

    public function isEventEnabled(string $eventKey): bool
    {
        if (! $this->isMasterEnabled()) {
            return false;
        }

        $catalog = $this->eventCatalog();
        $default = $catalog[$eventKey]['default_enabled'] ?? false;

        return $this->readBooleanSetting("wa_event_{$eventKey}_enabled", $default);
    }

    public function getEventTemplate(string $eventKey): string
    {
        $catalog = $this->eventCatalog();
        $default = $catalog[$eventKey]['default_template'] ?? '';

        if (! $this->hasSettingsTable()) {
            return $default;
        }

        $saved = SiteSetting::getValue("wa_event_{$eventKey}_template", $default);

        return is_string($saved) && trim($saved) !== '' ? trim($saved) : $default;
    }

    public function getFromNumber(): string
    {
        $fallback = preg_replace('/\D+/', '', (string) config('services.kraya.whatsapp_from', ''));
        if (! $this->hasSettingsTable()) {
            return $fallback;
        }

        $saved = SiteSetting::getValue(self::SETTING_DEFAULT_FROM_KEY, $fallback);
        $cleaned = preg_replace('/\D+/', '', (string) $saved);

        return $cleaned !== '' ? $cleaned : $fallback;
    }

    /**
     * Format phone numbers to WhatsApp-compatible digits (e.g. 919876543210).
     */
    public function formatWhatsAppNumber(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if (empty($digits)) {
            return null;
        }

        $digits = ltrim($digits, '0');
        $defaultCountry = preg_replace('/\D+/', '', (string) config('services.kraya.default_country_code', '91')) ?: '91';

        if (strlen($digits) === 10) {
            return $defaultCountry . $digits;
        }

        if (strlen($digits) < 10) {
            return null;
        }

        return $digits;
    }

    public function firstName(?string $fullName, string $fallback = 'there'): string
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', (string) $fullName));
        if ($clean === '') {
            return $fallback;
        }

        return explode(' ', $clean)[0] ?: $fallback;
    }

    /**
     * Fetch approved WhatsApp templates from Kraya API (cached for 30 minutes).
     */
    public function listTemplates(bool $forceRefresh = false): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        if ($forceRefresh) {
            Cache::forget(self::CACHE_TEMPLATES_KEY);
        }

        return Cache::remember(self::CACHE_TEMPLATES_KEY, 1800, function () {
            $templates = [];
            $page = 1;
            $maxPages = 5;

            do {
                try {
                    $response = $this->httpClient()
                        ->get($this->endpoint('/whatsapp/templates'), [
                            'status' => ['APPROVED'],
                            'count' => 50,
                            'page' => $page,
                        ]);

                    if (! $response->successful()) {
                        Log::warning('Kraya WhatsApp templates fetch failed', [
                            'status' => $response->status(),
                            'body' => $response->body(),
                        ]);
                        break;
                    }

                    $json = $response->json();
                    $items = is_array($json['data'] ?? null) ? $json['data'] : [];
                    foreach ($items as $item) {
                        if (! is_array($item)) {
                            continue;
                        }
                        $parsed = $this->normalizeTemplateItem($item);
                        $templates[] = $parsed;
                    }

                    $hasMore = count($items) >= 50;
                    $page++;
                } catch (\Throwable $e) {
                    Log::warning('Kraya WhatsApp templates request exception: ' . $e->getMessage());
                    break;
                }
            } while ($hasMore && $page <= $maxPages);

            // Deduplicate templates with same display_name (preferring the primary VPA account)
            $primaryAccountId = null;
            foreach ($templates as $t) {
                if (str_starts_with($t['display_name'], 'vpa_') && ! empty($t['whatsapp_account_id'])) {
                    $primaryAccountId = $t['whatsapp_account_id'];
                    break;
                }
            }

            $byName = [];
            foreach ($templates as $t) {
                $nameKey = strtolower($t['display_name']);
                if (! isset($byName[$nameKey])) {
                    $byName[$nameKey] = $t;
                } elseif ($primaryAccountId !== null && ($t['whatsapp_account_id'] ?? null) === $primaryAccountId) {
                    $byName[$nameKey] = $t;
                }
            }

            return array_values($byName);
        });
    }

    public function findTemplateMetadata(string $templateName): ?array
    {
        foreach ($this->listTemplates() as $template) {
            if (strcasecmp((string) ($template['display_name'] ?? ''), $templateName) === 0) {
                return $template;
            }
        }

        return null;
    }

    /**
     * Send an event-mapped WhatsApp template safely with Master Switch, Per-Event Toggle,
     * and duplicate cooldown guard.
     */
    public function sendEventTemplate(
        string $eventKey,
        ?string $phone,
        ?string $recipientName = null,
        array $candidateParams = [],
        ?int $userId = null,
        ?int $sentBy = null,
        bool $allowDuplicate = false
    ): array {
        if (! $this->isMasterEnabled()) {
            return ['success' => false, 'skipped' => true, 'reason' => 'master_disabled'];
        }

        if (! $this->isEventEnabled($eventKey)) {
            return ['success' => false, 'skipped' => true, 'reason' => 'event_disabled'];
        }

        $templateName = $this->getEventTemplate($eventKey);
        if ($templateName === '') {
            return ['success' => false, 'skipped' => true, 'reason' => 'missing_template'];
        }

        $formattedPhone = $this->formatWhatsAppNumber($phone);
        if (! $formattedPhone) {
            return ['success' => false, 'skipped' => true, 'reason' => 'invalid_phone'];
        }

        if (! $allowDuplicate && $this->hasRecentLog($formattedPhone, $eventKey, $templateName)) {
            $this->recordLog([
                'user_id' => $userId,
                'sent_by' => $sentBy,
                'recipient_name' => $recipientName,
                'recipient_phone' => $formattedPhone,
                'message_type' => 'template',
                'event_key' => $eventKey,
                'template_name' => $templateName,
                'params_json' => $candidateParams,
                'status' => 'skipped',
                'error_message' => 'Skipped due to ' . self::COOLDOWN_MINUTES . '-minute duplicate cooldown.',
            ]);

            return ['success' => false, 'skipped' => true, 'reason' => 'duplicate_cooldown'];
        }

        $params = $this->fitParamsForTemplate($templateName, $candidateParams, $recipientName);

        return $this->sendTemplateMessage(
            to: $formattedPhone,
            templateName: $templateName,
            params: $params,
            leadName: $recipientName,
            context: [
                'user_id' => $userId,
                'sent_by' => $sentBy,
                'event_key' => $eventKey,
            ]
        );
    }

    /**
     * Send an approved WhatsApp template via Kraya /api/whatsapp/template-message.
     */
    public function sendTemplateMessage(
        string $to,
        string $templateName,
        array $params = [],
        ?string $leadName = null,
        array $context = [],
        bool $ignoreMasterSwitch = false
    ): array {
        if (! $this->isConfigured()) {
            return ['success' => false, 'message' => 'Kraya WhatsApp API credentials are not configured.'];
        }

        if (! $ignoreMasterSwitch && ! $this->isMasterEnabled()) {
            return ['success' => false, 'message' => 'Global WhatsApp API switch is currently OFF in Settings.'];
        }

        $formattedTo = $this->formatWhatsAppNumber($to);
        if (! $formattedTo) {
            return ['success' => false, 'message' => 'Invalid recipient phone number.'];
        }

        $from = $this->getFromNumber();
        $cleanParams = array_values(array_map(static fn ($val) => (string) $val, $params));

        $meta = $this->findTemplateMetadata($templateName);
        $payload = [
            'from' => $from,
            'to' => $formattedTo,
        ];

        if ($meta && ! empty($meta['id'])) {
            $payload['template_id'] = (int) $meta['id'];
        } else {
            $payload['template_name'] = $templateName;
        }

        if (! empty($cleanParams)) {
            $payload['params'] = $cleanParams;
        }

        if (! empty($leadName)) {
            $payload['lead_name'] = trim($leadName);
        }

        $renderedBody = $this->renderTemplatePreview($templateName, $cleanParams);

        try {
            $response = $this->httpClient()->post($this->endpoint('/whatsapp/template-message'), $payload);
            $json = $response->json() ?? [];
            $ok = $response->successful() && (bool) ($json['success'] ?? false);

            $this->recordLog([
                'user_id' => $context['user_id'] ?? null,
                'sent_by' => $context['sent_by'] ?? null,
                'recipient_name' => $leadName,
                'recipient_phone' => $formattedTo,
                'message_type' => 'template',
                'event_key' => $context['event_key'] ?? 'manual_template',
                'template_name' => $templateName,
                'params_json' => $cleanParams,
                'message_body' => $renderedBody,
                'status' => $ok ? 'sent' : 'failed',
                'provider_message_id' => $json['message_id'] ?? null,
                'http_status' => $response->status(),
                'error_message' => $ok ? null : ($json['message'] ?? $response->body()),
                'response_json' => is_array($json) ? $json : null,
            ]);

            if (! $ok) {
                Log::warning('Kraya WhatsApp template send failed', [
                    'template_name' => $templateName,
                    'to' => $formattedTo,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }

            return [
                'success' => $ok,
                'http_status' => $response->status(),
                'message_id' => $json['message_id'] ?? null,
                'message' => $json['message'] ?? ($ok ? 'Template message queued' : 'Failed to send template message'),
            ];
        } catch (\Throwable $e) {
            $this->recordLog([
                'user_id' => $context['user_id'] ?? null,
                'sent_by' => $context['sent_by'] ?? null,
                'recipient_name' => $leadName,
                'recipient_phone' => $formattedTo,
                'message_type' => 'template',
                'event_key' => $context['event_key'] ?? 'manual_template',
                'template_name' => $templateName,
                'params_json' => $cleanParams,
                'message_body' => $renderedBody,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            Log::error('Kraya WhatsApp template exception: ' . $e->getMessage(), [
                'template_name' => $templateName,
                'to' => $formattedTo,
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send a free-form 24-hour customer service window session message via /api/whatsapp/session-message.
     */
    public function sendSessionMessage(
        string $to,
        string $message,
        string $type = 'text',
        ?string $mediaUrl = null,
        ?string $fileName = null,
        array $context = [],
        bool $ignoreMasterSwitch = false
    ): array {
        if (! $this->isConfigured()) {
            return ['success' => false, 'message' => 'Kraya WhatsApp API credentials are not configured.'];
        }

        if (! $ignoreMasterSwitch && ! $this->isMasterEnabled()) {
            return ['success' => false, 'message' => 'Global WhatsApp API switch is currently OFF in Settings.'];
        }

        $formattedTo = $this->formatWhatsAppNumber($to);
        if (! $formattedTo) {
            return ['success' => false, 'message' => 'Invalid recipient phone number.'];
        }

        $payload = [
            'from' => $this->getFromNumber(),
            'to' => $formattedTo,
            'message' => $message,
            'type' => $type,
        ];

        if ($mediaUrl) {
            $payload['media_url'] = $mediaUrl;
        }
        if ($fileName) {
            $payload['file_name'] = $fileName;
        }

        try {
            $response = $this->httpClient()->post($this->endpoint('/whatsapp/session-message'), $payload);
            $json = $response->json() ?? [];
            $ok = $response->successful() && (bool) ($json['success'] ?? false);

            $this->recordLog([
                'user_id' => $context['user_id'] ?? null,
                'sent_by' => $context['sent_by'] ?? null,
                'recipient_name' => $context['recipient_name'] ?? null,
                'recipient_phone' => $formattedTo,
                'message_type' => 'session',
                'event_key' => $context['event_key'] ?? 'manual_session',
                'template_name' => null,
                'message_body' => $message,
                'status' => $ok ? 'sent' : 'failed',
                'provider_message_id' => $json['message_id'] ?? null,
                'http_status' => $response->status(),
                'error_message' => $ok ? null : ($json['message'] ?? $response->body()),
                'response_json' => is_array($json) ? $json : null,
            ]);

            return [
                'success' => $ok,
                'http_status' => $response->status(),
                'message_id' => $json['message_id'] ?? null,
                'message' => $json['message'] ?? ($ok ? 'Session message queued' : 'Failed to send session message'),
            ];
        } catch (\Throwable $e) {
            $this->recordLog([
                'user_id' => $context['user_id'] ?? null,
                'sent_by' => $context['sent_by'] ?? null,
                'recipient_name' => $context['recipient_name'] ?? null,
                'recipient_phone' => $formattedTo,
                'message_type' => 'session',
                'event_key' => $context['event_key'] ?? 'manual_session',
                'message_body' => $message,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Resolve an array of placeholders (`{name}`, `{first_name}`, `{phone}`, `{email}`)
     * for bulk manual templates.
     */
    public function resolveUserParams(User $user, array $rawParams): array
    {
        $firstName = $this->firstName($user->name, 'Candidate');
        $replacements = [
            '{name}' => trim((string) $user->name) ?: 'User',
            '{first_name}' => $firstName,
            '{email}' => (string) $user->email,
            '{phone}' => (string) $user->phone,
            '{candidate_id}' => (string) ($user->candidate_uid ?? ''),
            '{id}' => (string) $user->id,
        ];

        $resolved = [];
        foreach ($rawParams as $param) {
            $str = trim((string) $param);
            if ($str === '') {
                continue;
            }
            $resolved[] = str_replace(array_keys($replacements), array_values($replacements), $str);
        }

        return $resolved;
    }

    public function fitParamsForTemplate(string $templateName, array $candidateParams, ?string $recipientName = null): array
    {
        $meta = $this->findTemplateMetadata($templateName);
        if (! $meta) {
            return array_values(array_map(static fn ($v) => (string) $v, $candidateParams));
        }

        $expected = (int) ($meta['param_count'] ?? 0);
        if ($expected <= 0) {
            return [];
        }

        $values = array_values(array_map(static fn ($v) => (string) $v, $candidateParams));
        while (count($values) < $expected) {
            $values[] = count($values) === 0
                ? $this->firstName($recipientName, 'there')
                : 'Vedanta Placement Agency';
        }

        return array_slice($values, 0, $expected);
    }

    protected function normalizeTemplateItem(array $item): array
    {
        $components = is_array($item['components'] ?? null) ? $item['components'] : [];
        $bodyText = '';
        $headerText = '';
        $footerText = '';

        foreach ($components as $comp) {
            $type = strtoupper((string) ($comp['type'] ?? ''));
            if ($type === 'BODY') {
                $bodyText = (string) ($comp['text'] ?? '');
            } elseif ($type === 'HEADER' && strtoupper((string) ($comp['format'] ?? '')) === 'TEXT') {
                $headerText = (string) ($comp['text'] ?? '');
            } elseif ($type === 'FOOTER') {
                $footerText = (string) ($comp['text'] ?? '');
            }
        }

        preg_match_all('/\{\{([^}]+)\}\}/', $bodyText, $matches);
        $paramNames = $matches[1] ?? [];
        $numericMax = 0;
        foreach ($paramNames as $pName) {
            if (ctype_digit((string) $pName)) {
                $numericMax = max($numericMax, (int) $pName);
            }
        }
        $paramCount = max(count($paramNames), $numericMax);

        return [
            'id' => $item['id'] ?? null,
            'display_name' => (string) ($item['display_name'] ?? ''),
            'category' => (string) ($item['category'] ?? ''),
            'language' => (string) ($item['language'] ?? 'en'),
            'status' => (string) ($item['status'] ?? ''),
            'whatsapp_account_id' => $item['whatsapp_account_id'] ?? null,
            'whatsapp_account_name' => (string) ($item['whatsapp_account_name'] ?? ''),
            'affected_sequences_count' => (int) ($item['affected_sequences_count'] ?? 0),
            'header_text' => $headerText,
            'body_text' => $bodyText,
            'footer_text' => $footerText,
            'param_names' => $paramNames,
            'param_count' => $paramCount,
        ];
    }

    protected function renderTemplatePreview(string $templateName, array $params): ?string
    {
        $meta = $this->findTemplateMetadata($templateName);
        if (! $meta || empty($meta['body_text'])) {
            return null;
        }

        $text = $meta['body_text'];
        $paramNames = $meta['param_names'] ?? [];
        foreach ($params as $idx => $val) {
            $text = str_replace('{{' . ($idx + 1) . '}}', (string) $val, $text);
            if (isset($paramNames[$idx])) {
                $text = str_replace('{{' . $paramNames[$idx] . '}}', (string) $val, $text);
            }
        }

        return $text;
    }

    protected function hasRecentLog(string $phone, string $eventKey, string $templateName): bool
    {
        if (! $this->hasLogsTable()) {
            return false;
        }

        return WhatsAppMessageLog::where('recipient_phone', $phone)
            ->where('event_key', $eventKey)
            ->where('template_name', $templateName)
            ->where('status', 'sent')
            ->where('created_at', '>=', now()->subMinutes(self::COOLDOWN_MINUTES))
            ->exists();
    }

    protected function recordLog(array $data): void
    {
        if (! $this->hasLogsTable()) {
            return;
        }

        try {
            WhatsAppMessageLog::create($data);
        } catch (\Throwable $e) {
            Log::warning('Failed to save WhatsApp message log: ' . $e->getMessage());
        }
    }

    protected function readBooleanSetting(string $key, bool $default): bool
    {
        if (! $this->hasSettingsTable()) {
            return $default;
        }

        $raw = SiteSetting::getValue($key, $default ? '1' : '0');

        return in_array((string) $raw, ['1', 'true', 'yes', 'on'], true);
    }

    protected function hasSettingsTable(): bool
    {
        try {
            return Schema::hasTable('site_settings');
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function hasLogsTable(): bool
    {
        try {
            return Schema::hasTable('whatsapp_message_logs');
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function endpoint(string $path): string
    {
        return rtrim((string) config('services.kraya.whatsapp_base_url', 'https://api.kraya-ai.com/api'), '/') . $path;
    }

    protected function httpClient()
    {
        $verify = filter_var(config('services.kraya.whatsapp_verify_ssl', true), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        $verify = $verify ?? true;

        return Http::withToken((string) config('services.kraya.whatsapp_token'))
            ->acceptJson()
            ->connectTimeout((int) config('services.kraya.connect_timeout', 5))
            ->timeout((int) config('services.kraya.timeout', 10))
            ->withOptions(['verify' => $verify]);
    }
}
