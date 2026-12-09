@extends('layouts.admin')

@section('title', 'WhatsApp API & Logs')
@section('subtitle', 'Master switch, module-level triggers (Option 1 Hybrid), approved template mapping, and delivery audit logs.')

@section('actions')
    <div class="flex flex-wrap items-center gap-2">
        <form action="{{ route('admin.whatsapp-settings.refresh-templates') }}" method="POST">
            @csrf
            <button type="submit" class="px-4 py-2 bg-white border border-gray-200 hover:bg-gray-50 text-gray-800 text-xs font-bold rounded-xl shadow-xs cursor-pointer flex items-center gap-1.5">
                <i class="fas fa-sync-alt text-blue-600"></i> Sync Kraya Templates
            </button>
        </form>
        <a href="{{ route('admin.bulk-whatsapp.index') }}" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm flex items-center gap-1.5">
            <i class="fab fa-whatsapp"></i> Open Bulk WhatsApp
        </a>
    </div>
@endsection

@section('content')
<div class="space-y-6">
    @if(! $isConfigured)
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium flex items-center gap-3">
            <i class="fas fa-exclamation-triangle text-rose-600 text-lg"></i>
            <div>
                <span class="font-bold">API Credentials Missing:</span> Set <code>KRAYA_WHATSAPP_ENABLED=true</code>, <code>KRAYA_WHATSAPP_TOKEN</code>, and <code>KRAYA_WHATSAPP_FROM</code> in your <code>.env</code> file.
            </div>
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Global API Status</div>
                <div class="text-xl font-extrabold mt-1 {{ $masterEnabled ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ $masterEnabled ? 'ACTIVE (ON)' : 'PAUSED (OFF)' }}
                </div>
                <div class="text-[11px] text-gray-400 mt-0.5">Sender: {{ $fromNumber ?: 'Not set' }}</div>
            </div>
            <div class="w-11 h-11 rounded-2xl flex items-center justify-center {{ $masterEnabled ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }}">
                <i class="fab fa-whatsapp text-xl"></i>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Sent Today</div>
                <div class="text-2xl font-extrabold text-gray-900 mt-1">{{ $stats['sent_today'] }}</div>
                <div class="text-[11px] text-gray-400 mt-0.5">Total logged: {{ $stats['total_logs'] }}</div>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <i class="fas fa-check-double text-lg"></i>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Failed / Skipped Today</div>
                <div class="text-2xl font-extrabold text-gray-900 mt-1">{{ $stats['failed_today'] }} / {{ $stats['skipped_today'] }}</div>
                <div class="text-[11px] text-gray-400 mt-0.5">Includes cooldown dedup</div>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <i class="fas fa-shield-alt text-lg"></i>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Approved Templates</div>
                <div class="text-2xl font-extrabold text-gray-900 mt-1">{{ count($templates) }}</div>
                <div class="text-[11px] text-gray-400 mt-0.5">Synced from Kraya WABA</div>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center">
                <i class="fas fa-layer-group text-lg"></i>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <!-- Master + Module Switches -->
        <div class="xl:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <form action="{{ route('admin.whatsapp-settings.update') }}" method="POST">
                @csrf
                <div class="p-6 border-b border-gray-100 bg-gradient-to-r from-emerald-50/70 to-white flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h3 class="text-base font-extrabold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-toggle-on text-emerald-600"></i>
                            Global Master Switch & Module Controls
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">
                            Option 1 Hybrid Mode: Portal transactional alerts default ON; Kraya-sequence drip reminders default OFF to prevent duplicate WhatsApp messages.
                        </p>
                    </div>
                    <label class="inline-flex items-center gap-3 px-4 py-2.5 rounded-xl border cursor-pointer {{ $masterEnabled ? 'bg-emerald-600 text-white border-emerald-700' : 'bg-gray-100 text-gray-700 border-gray-300' }}">
                        <input type="checkbox" name="master_enabled" value="1" {{ $masterEnabled ? 'checked' : '' }} class="w-4 h-4 rounded text-emerald-600 focus:ring-0">
                        <span class="text-xs font-extrabold uppercase tracking-wider">Master WhatsApp API</span>
                    </label>
                </div>

                <div class="p-6 border-b border-gray-100 bg-gray-50/40 flex flex-wrap items-end justify-between gap-4">
                    <div class="w-full sm:w-72">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-600 mb-1">Sender WhatsApp Number (From)</label>
                        <input type="text" name="from_number" value="{{ $fromNumber }}" placeholder="916205222537"
                               class="w-full rounded-xl border-gray-300 text-sm py-2 px-3 focus:ring-emerald-500 focus:border-emerald-500 font-mono">
                    </div>
                    <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm cursor-pointer flex items-center gap-2">
                        <i class="fas fa-save"></i> Save All Switch Settings
                    </button>
                </div>

                <div class="divide-y divide-gray-100">
                    @foreach(['transactional' => 'Transactional & Portal Events (Option 1: Default ON)', 'sequence_overlap' => 'Drip / Sequence-Overlap Events (Option 1: Default OFF to avoid Kraya duplicates)'] as $groupKey => $groupTitle)
                        <div class="px-6 py-3 bg-slate-50 text-[11px] font-extrabold uppercase tracking-wider text-slate-600">
                            {{ $groupTitle }}
                        </div>
                        @foreach($events as $event)
                            @if(($event['group'] ?? 'transactional') === $groupKey)
                                <div class="p-4 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4 hover:bg-gray-50/60">
                                    <div class="flex items-start gap-3">
                                        <input type="checkbox"
                                               id="ev_{{ $event['key'] }}"
                                               name="events[{{ $event['key'] }}][enabled]"
                                               value="1"
                                               {{ $event['enabled'] ? 'checked' : '' }}
                                               class="mt-1 w-4 h-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                                        <label for="ev_{{ $event['key'] }}" class="cursor-pointer">
                                            <div class="text-sm font-bold text-gray-900">
                                                {{ $event['label'] }}
                                                <span class="ml-1.5 px-2 py-0.5 text-[10px] font-bold rounded-full bg-gray-100 text-gray-600">{{ $event['module'] }}</span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-0.5">{{ $event['description'] }}</p>
                                            <p class="text-[11px] text-indigo-600 font-medium mt-0.5">{{ $event['param_hint'] }}</p>
                                        </label>
                                    </div>

                                    <div class="w-full lg:w-72 shrink-0">
                                        @if(count($templates) > 0)
                                            <select name="events[{{ $event['key'] }}][template]"
                                                    class="w-full rounded-xl border-gray-300 text-xs font-semibold py-2 px-3 bg-white focus:ring-emerald-500 focus:border-emerald-500">
                                                @php $matched = false; @endphp
                                                @foreach($templates as $tmpl)
                                                    @php
                                                        $sel = $event['template'] === $tmpl['display_name'];
                                                        if ($sel) { $matched = true; }
                                                    @endphp
                                                    <option value="{{ $tmpl['display_name'] }}" {{ $sel ? 'selected' : '' }}>
                                                        {{ $tmpl['display_name'] }} ({{ $tmpl['param_count'] }}p · {{ $tmpl['category'] }})
                                                    </option>
                                                @endforeach
                                                @if(! $matched && ! empty($event['template']))
                                                    <option value="{{ $event['template'] }}" selected>{{ $event['template'] }} (Configured)</option>
                                                @endif
                                            </select>
                                        @else
                                            <input type="text" name="events[{{ $event['key'] }}][template]" value="{{ $event['template'] }}"
                                                   class="w-full rounded-xl border-gray-300 text-xs font-mono py-2 px-3">
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    @endforeach
                </div>

                <div class="p-4 sm:px-6 bg-gray-50 border-t border-gray-100 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm cursor-pointer flex items-center gap-2">
                        <i class="fas fa-save"></i> Save All Switch Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- Live API Test Panel -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-5 h-fit">
            <div>
                <h3 class="text-base font-extrabold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-vial text-emerald-600"></i>
                    Live API Test Send
                </h3>
                <p class="text-xs text-gray-500 mt-1">
                    Tests your Kraya WhatsApp connection directly (works even while Master Switch is OFF so you can verify safely).
                </p>
            </div>

            <form action="{{ route('admin.whatsapp-settings.send-test') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Recipient Phone *</label>
                    <input type="text" name="test_phone" required placeholder="e.g. 9876543210 or 919876543210"
                           class="w-full rounded-xl border-gray-300 text-sm py-2 px-3 focus:ring-emerald-500 focus:border-emerald-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Recipient Name</label>
                    <input type="text" name="test_lead_name" placeholder="e.g. Rahul"
                           class="w-full rounded-xl border-gray-300 text-sm py-2 px-3 focus:ring-emerald-500 focus:border-emerald-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Mode</label>
                    <select name="mode" id="waTestMode" onchange="toggleWaTestFields(this.value)"
                            class="w-full rounded-xl border-gray-300 text-sm py-2 px-3">
                        <option value="template">Approved Template</option>
                        <option value="session">24h Session Free Text</option>
                    </select>
                </div>

                <div id="waTestTemplateWrap" class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Approved Template</label>
                        @if(count($templates) > 0)
                            <select name="template_name" id="waTestTemplateSelect" onchange="updateWaTestPreview()"
                                    class="w-full rounded-xl border-gray-300 text-xs font-semibold py-2 px-3">
                                @foreach($templates as $tmpl)
                                    <option value="{{ $tmpl['display_name'] }}" data-body="{{ $tmpl['body_text'] }}" data-params="{{ $tmpl['param_count'] }}">
                                        {{ $tmpl['display_name'] }} ({{ $tmpl['param_count'] }} param)
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <input type="text" name="template_name" value="vpa_payment_confirmed"
                                   class="w-full rounded-xl border-gray-300 text-xs font-mono py-2 px-3">
                        @endif
                    </div>

                    <div id="waTestPreviewBox" class="hidden p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 text-xs text-gray-700 whitespace-pre-line"></div>

                    <div id="waTestDynamicParams" class="space-y-2"></div>
                </div>

                <div id="waTestSessionWrap" class="hidden">
                    <label class="block text-xs font-bold text-gray-700 mb-1">Session Message Text</label>
                    <textarea name="session_message" rows="3" placeholder="Hi! This is a test message from Vedanta Admin."
                              class="w-full rounded-xl border-gray-300 text-sm py-2 px-3"></textarea>
                    <p class="text-[11px] text-amber-600 mt-1">Note: Session messages only work if the user messaged your WhatsApp within the last 24 hours.</p>
                </div>

                <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm cursor-pointer">
                    <i class="fab fa-whatsapp mr-1.5"></i> Send Test WhatsApp
                </button>
            </form>
        </div>
    </div>

    <!-- Delivery Audit Logs -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-extrabold text-gray-900">WhatsApp Delivery Logs</h3>
                <p class="text-xs text-gray-500 mt-0.5">Every automated event, single CRM message, and bulk campaign send is recorded here.</p>
            </div>
            <form method="GET" action="{{ route('admin.whatsapp-settings.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Phone, name, template..."
                       class="rounded-xl border-gray-300 text-xs py-2 px-3">
                <select name="status" class="rounded-xl border-gray-300 text-xs py-2 px-3">
                    <option value="">All Statuses</option>
                    <option value="sent" {{ request('status') === 'sent' ? 'selected' : '' }}>Sent</option>
                    <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="skipped" {{ request('status') === 'skipped' ? 'selected' : '' }}>Skipped (Dedup)</option>
                </select>
                <select name="event_key" class="rounded-xl border-gray-300 text-xs py-2 px-3">
                    <option value="">All Events</option>
                    @foreach($eventKeys as $ek)
                        <option value="{{ $ek }}" {{ request('event_key') === $ek ? 'selected' : '' }}>{{ $ek }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3.5 py-2 bg-gray-900 text-white text-xs font-bold rounded-xl cursor-pointer">Filter</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 text-xs">
                <thead class="bg-gray-50 text-[10px] font-bold uppercase text-gray-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Time</th>
                        <th class="px-5 py-3 text-left">Recipient</th>
                        <th class="px-5 py-3 text-left">Event / Type</th>
                        <th class="px-5 py-3 text-left">Template / Message</th>
                        <th class="px-5 py-3 text-left">Status</th>
                        <th class="px-5 py-3 text-left">API Response</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-5 py-3 whitespace-nowrap text-gray-500">
                                {{ $log->created_at?->timezone('Asia/Kolkata')->format('d M, h:i A') }}
                            </td>
                            <td class="px-5 py-3">
                                <div class="font-bold text-gray-900">{{ $log->recipient_name ?: ($log->user?->name ?? 'Guest') }}</div>
                                <div class="text-[11px] font-mono text-gray-500">{{ $log->recipient_phone }}</div>
                            </td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">{{ $log->event_key ?? 'manual' }}</span>
                                <div class="text-[10px] text-gray-400 mt-0.5">{{ ucfirst($log->message_type) }}</div>
                            </td>
                            <td class="px-5 py-3 max-w-xs">
                                @if($log->template_name)
                                    <div class="font-bold text-indigo-700">{{ $log->template_name }}</div>
                                @endif
                                @if($log->message_body)
                                    <div class="text-gray-600 truncate" title="{{ $log->message_body }}">{{ Str::limit($log->message_body, 70) }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                @php
                                    $badge = match($log->status) {
                                        'sent' => 'bg-emerald-100 text-emerald-700',
                                        'skipped' => 'bg-amber-100 text-amber-700',
                                        default => 'bg-rose-100 text-rose-700',
                                    };
                                @endphp
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $badge }}">
                                    {{ $log->status }}
                                </span>
                            </td>
                            <td class="px-5 py-3 max-w-xs">
                                @if($log->provider_message_id)
                                    <div class="font-mono text-[11px] text-emerald-700">{{ $log->provider_message_id }}</div>
                                @endif
                                @if($log->error_message)
                                    <div class="text-rose-600 truncate" title="{{ $log->error_message }}">{{ Str::limit($log->error_message, 65) }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-gray-400 italic">No WhatsApp messages logged yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="p-4 border-t border-gray-100">{{ $logs->links() }}</div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    function toggleWaTestFields(mode) {
        document.getElementById('waTestTemplateWrap').classList.toggle('hidden', mode !== 'template');
        document.getElementById('waTestSessionWrap').classList.toggle('hidden', mode !== 'session');
    }

    function updateWaTestPreview() {
        const sel = document.getElementById('waTestTemplateSelect');
        const box = document.getElementById('waTestPreviewBox');
        const paramsWrap = document.getElementById('waTestDynamicParams');
        if (!sel || !box) return;
        const opt = sel.options[sel.selectedIndex];
        const body = opt ? (opt.getAttribute('data-body') || '') : '';
        const paramCount = parseInt(opt ? (opt.getAttribute('data-params') || '0') : '0', 10);

        if (body) {
            box.textContent = body;
            box.classList.remove('hidden');
        } else {
            box.classList.add('hidden');
        }

        if (paramsWrap) {
            paramsWrap.innerHTML = '';
            for (let i = 1; i <= paramCount; i++) {
                const defaultVal = i === 1 ? 'Rahul' : 'Vedanta Placement Agency';
                const div = document.createElement('div');
                div.innerHTML = `<label class="block text-xs font-bold text-gray-700 mb-1">Variable ${i}</label>
                    <input type="text" name="params[]" value="${defaultVal}" required
                           class="w-full rounded-xl border-gray-300 text-sm py-2 px-3">`;
                paramsWrap.appendChild(div);
            }
        }
    }

    document.addEventListener('DOMContentLoaded', updateWaTestPreview);
</script>
@endpush
@endsection
