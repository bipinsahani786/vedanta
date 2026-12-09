<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\WhatsAppMessageLog;
use App\Services\KrayaWhatsAppService;
use Illuminate\Http\Request;

class WhatsAppSettingsController extends Controller
{
    public function index(Request $request, KrayaWhatsAppService $whatsapp)
    {
        $masterEnabled = $whatsapp->isMasterEnabled();
        $isConfigured = $whatsapp->isConfigured();
        $fromNumber = $whatsapp->getFromNumber();
        $templates = $whatsapp->listTemplates(false);

        $events = [];
        foreach ($whatsapp->eventCatalog() as $key => $meta) {
            $events[$key] = array_merge($meta, [
                'key' => $key,
                'enabled' => filter_var(
                    SiteSetting::getValue("wa_event_{$key}_enabled", $meta['default_enabled'] ? '1' : '0'),
                    FILTER_VALIDATE_BOOLEAN
                ),
                'template' => $whatsapp->getEventTemplate($key),
            ]);
        }

        $logsQuery = WhatsAppMessageLog::with(['user:id,name,email', 'sender:id,name'])
            ->orderByDesc('id');

        if ($request->filled('status') && in_array($request->status, ['sent', 'failed', 'skipped'], true)) {
            $logsQuery->where('status', $request->status);
        }

        if ($request->filled('event_key')) {
            $logsQuery->where('event_key', $request->event_key);
        }

        if ($request->filled('search')) {
            $term = '%' . trim((string) $request->search) . '%';
            $logsQuery->where(function ($q) use ($term) {
                $q->where('recipient_phone', 'like', $term)
                    ->orWhere('recipient_name', 'like', $term)
                    ->orWhere('template_name', 'like', $term)
                    ->orWhere('error_message', 'like', $term);
            });
        }

        $logs = $logsQuery->paginate(20)->withQueryString();

        $stats = [
            'sent_today' => WhatsAppMessageLog::where('status', 'sent')->whereDate('created_at', today())->count(),
            'failed_today' => WhatsAppMessageLog::where('status', 'failed')->whereDate('created_at', today())->count(),
            'skipped_today' => WhatsAppMessageLog::where('status', 'skipped')->whereDate('created_at', today())->count(),
            'total_logs' => WhatsAppMessageLog::count(),
        ];

        $eventKeys = WhatsAppMessageLog::select('event_key')
            ->whereNotNull('event_key')
            ->distinct()
            ->pluck('event_key')
            ->all();

        return view('admin.whatsapp.settings', compact(
            'masterEnabled',
            'isConfigured',
            'fromNumber',
            'templates',
            'events',
            'logs',
            'stats',
            'eventKeys'
        ));
    }

    public function update(Request $request, KrayaWhatsAppService $whatsapp)
    {
        $request->validate([
            'master_enabled' => 'nullable|boolean',
            'from_number' => 'nullable|string|max:30',
            'events' => 'nullable|array',
        ]);

        SiteSetting::setValue(
            KrayaWhatsAppService::SETTING_MASTER_KEY,
            $request->boolean('master_enabled') ? '1' : '0'
        );

        if ($request->filled('from_number')) {
            $digits = preg_replace('/\D+/', '', (string) $request->input('from_number'));
            if ($digits !== '') {
                SiteSetting::setValue(KrayaWhatsAppService::SETTING_DEFAULT_FROM_KEY, $digits);
            }
        }

        $inputEvents = (array) $request->input('events', []);
        foreach ($whatsapp->eventCatalog() as $key => $meta) {
            $row = is_array($inputEvents[$key] ?? null) ? $inputEvents[$key] : [];
            $enabled = ! empty($row['enabled']) ? '1' : '0';
            $template = trim((string) ($row['template'] ?? $meta['default_template']));
            if ($template === '') {
                $template = $meta['default_template'];
            }

            SiteSetting::setValue("wa_event_{$key}_enabled", $enabled);
            SiteSetting::setValue("wa_event_{$key}_template", $template);
        }

        return back()->with('success', 'WhatsApp API Master Switch & module settings saved successfully.');
    }

    public function refreshTemplates(KrayaWhatsAppService $whatsapp)
    {
        $templates = $whatsapp->listTemplates(true);

        return back()->with('success', 'Synced ' . count($templates) . ' approved WhatsApp template(s) from Kraya AI.');
    }

    public function sendTest(Request $request, KrayaWhatsAppService $whatsapp)
    {
        $request->validate([
            'test_phone' => 'required|string|max:30',
            'mode' => 'required|in:template,session',
            'template_name' => 'nullable|required_if:mode,template|string|max:120',
            'test_lead_name' => 'nullable|string|max:120',
            'params' => 'nullable|array',
            'session_message' => 'nullable|required_if:mode,session|string|max:2000',
        ]);

        if (! $whatsapp->isConfigured()) {
            return back()->with('error', 'Kraya WhatsApp API token or sender number is missing in configuration.');
        }

        $leadName = $request->input('test_lead_name') ?: 'Admin Test';

        if ($request->mode === 'session') {
            $res = $whatsapp->sendSessionMessage(
                to: (string) $request->test_phone,
                message: (string) $request->session_message,
                type: 'text',
                context: [
                    'sent_by' => auth()->id(),
                    'recipient_name' => $leadName,
                    'event_key' => 'admin_test_session',
                ],
                ignoreMasterSwitch: true
            );
        } else {
            $rawParams = array_values(array_filter(
                array_map(static fn ($v) => trim((string) $v), (array) $request->input('params', [])),
                static fn ($v) => $v !== ''
            ));
            $fitted = $whatsapp->fitParamsForTemplate((string) $request->template_name, $rawParams, $leadName);

            $res = $whatsapp->sendTemplateMessage(
                to: (string) $request->test_phone,
                templateName: (string) $request->template_name,
                params: $fitted,
                leadName: $leadName,
                context: [
                    'sent_by' => auth()->id(),
                    'event_key' => 'admin_test_template',
                ],
                ignoreMasterSwitch: true
            );
        }

        if (! empty($res['success'])) {
            return back()->with('success', 'Test WhatsApp message sent successfully! Message ID: ' . ($res['message_id'] ?? 'queued'));
        }

        return back()->with('error', 'WhatsApp test failed: ' . ($res['message'] ?? 'Unknown error'));
    }
}
