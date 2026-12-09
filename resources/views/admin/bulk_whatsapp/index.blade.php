@extends('layouts.admin')

@section('title', 'Bulk WhatsApp')
@section('subtitle', 'Send approved WhatsApp Cloud API templates or 24h session messages to candidates and schools in batches')

@section('actions')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.whatsapp-settings.index') }}" class="px-4 py-2 bg-white border border-gray-200 hover:bg-gray-50 text-gray-800 text-xs font-bold rounded-xl shadow-xs flex items-center gap-1.5">
            <i class="fas fa-sliders-h text-emerald-600"></i> WhatsApp API & Logs
        </a>
        <a href="{{ route('admin.bulk-email.index') }}" class="px-4 py-2 bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-bold rounded-xl flex items-center gap-1.5">
            <i class="fas fa-paper-plane"></i> Bulk Emailer
        </a>
    </div>
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="p-8">
        @if(! $masterEnabled)
            <div class="bg-amber-50 text-amber-800 p-4 rounded-xl text-sm font-medium border border-amber-200 mb-6 flex items-center justify-between gap-3">
                <div>
                    <i class="fas fa-pause-circle mr-1.5"></i>
                    <strong>Global WhatsApp API switch is currently OFF.</strong> Enable it before sending.
                </div>
                <a href="{{ route('admin.whatsapp-settings.index') }}" class="px-3 py-1.5 bg-amber-600 text-white rounded-lg text-xs font-bold whitespace-nowrap">Enable in Settings</a>
            </div>
        @endif

        <form action="{{ route('admin.bulk-whatsapp.send') }}" method="POST" id="bulk-whatsapp-form" class="space-y-8">
            @csrf

            <!-- Section 1: Message Mode & Template -->
            <div class="bg-gray-50/50 p-6 rounded-xl border border-gray-100 space-y-5">
                <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <span class="bg-emerald-100 text-emerald-700 w-6 h-6 rounded-full flex items-center justify-center text-xs">1</span>
                    Choose WhatsApp Template or Session Message
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <label class="relative flex items-start p-4 rounded-xl border border-gray-200 bg-white cursor-pointer hover:border-emerald-300">
                        <input type="radio" name="send_mode" value="template" checked onchange="toggleBulkWaMode('template')" class="mt-1 mr-3 text-emerald-600 focus:ring-emerald-500">
                        <div>
                            <span class="block text-sm font-bold text-gray-900">Approved WhatsApp Template (Recommended)</span>
                            <span class="block text-xs text-gray-500 mt-0.5">Works anytime for any valid phone number without needing a 24h chat window.</span>
                        </div>
                    </label>
                    <label class="relative flex items-start p-4 rounded-xl border border-gray-200 bg-white cursor-pointer hover:border-blue-300">
                        <input type="radio" name="send_mode" value="session" onchange="toggleBulkWaMode('session')" class="mt-1 mr-3 text-blue-600 focus:ring-blue-500">
                        <div>
                            <span class="block text-sm font-bold text-gray-900">24h Session Free-Form Text</span>
                            <span class="block text-xs text-gray-500 mt-0.5">Only delivers to users who messaged your WhatsApp number in the last 24 hours.</span>
                        </div>
                    </label>
                </div>

                <div id="bulkWaTemplateSection" class="space-y-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Approved Template</label>
                        <select id="bulk_wa_template" name="template_name" required onchange="onBulkWaTemplateChange()"
                                class="w-full rounded-xl border-gray-300 shadow-sm text-sm py-3 px-4 focus:ring-emerald-500 focus:border-emerald-500 bg-white">
                            <option value="">-- Select Approved Template ({{ count($templates) }}) --</option>
                            @foreach($templates as $tmpl)
                                <option value="{{ $tmpl['display_name'] }}" data-body="{{ $tmpl['body_text'] }}" data-params="{{ $tmpl['param_count'] }}">
                                    {{ $tmpl['display_name'] }} — {{ $tmpl['param_count'] }} variable(s) · {{ $tmpl['category'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="bulkWaTemplatePreview" class="hidden p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-gray-800 whitespace-pre-line"></div>

                    <div id="bulkWaParamsContainer" class="hidden space-y-3">
                        <div class="text-xs text-gray-600 font-semibold">
                            Template Variables (supported placeholders: <code class="bg-gray-200 px-1 rounded">{first_name}</code>, <code class="bg-gray-200 px-1 rounded">{name}</code>, <code class="bg-gray-200 px-1 rounded">{phone}</code>, <code class="bg-gray-200 px-1 rounded">{candidate_id}</code>)
                        </div>
                        <div id="bulkWaParamInputs" class="grid grid-cols-1 md:grid-cols-2 gap-3"></div>
                    </div>
                </div>

                <div id="bulkWaSessionSection" class="hidden space-y-2">
                    <label class="block text-sm font-bold text-gray-700">Session Text Message</label>
                    <textarea name="session_message" id="bulk_wa_session_message" rows="4"
                              placeholder="Hi {first_name}, quick update from Vedanta Placement Agency..."
                              class="w-full rounded-xl border-gray-300 shadow-sm text-sm py-2.5 px-4 focus:ring-emerald-500 focus:border-emerald-500"></textarea>
                    <p class="text-xs text-gray-500">Supports placeholders: <code>{first_name}</code>, <code>{name}</code>, <code>{email}</code>, <code>{phone}</code></p>
                </div>
            </div>

            <!-- Section 2: Recipients -->
            <div class="bg-gray-50/50 p-6 rounded-xl border border-gray-100">
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <span class="bg-emerald-100 text-emerald-700 w-6 h-6 rounded-full flex items-center justify-center text-xs">2</span>
                    Select Recipients (With Valid Phone)
                </h3>

                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                        <label class="relative flex items-start p-4 rounded-xl border border-gray-200 bg-white cursor-pointer hover:border-emerald-300">
                            <input type="radio" name="target_type" value="selected" checked class="mt-1 mr-3 text-emerald-600 focus:ring-emerald-500 target-radio">
                            <div>
                                <span class="block text-sm font-bold text-gray-900">Specific Users</span>
                                <span class="block text-xs text-gray-500">Search & pick manually</span>
                            </div>
                        </label>
                        <label class="relative flex items-start p-4 rounded-xl border border-gray-200 bg-white cursor-pointer hover:border-emerald-300">
                            <input type="radio" name="target_type" value="all" class="mt-1 mr-3 text-emerald-600 focus:ring-emerald-500 target-radio">
                            <div>
                                <span class="block text-sm font-bold text-gray-900">All Users</span>
                                <span class="block text-xs text-gray-500">{{ number_format($counts['all']) }} with phone</span>
                            </div>
                        </label>
                        <label class="relative flex items-start p-4 rounded-xl border border-gray-200 bg-white cursor-pointer hover:border-emerald-300">
                            <input type="radio" name="target_type" value="candidate" class="mt-1 mr-3 text-emerald-600 focus:ring-emerald-500 target-radio">
                            <div>
                                <span class="block text-sm font-bold text-gray-900">All Candidates</span>
                                <span class="block text-xs text-gray-500">{{ number_format($counts['candidate']) }} candidates</span>
                            </div>
                        </label>
                        <label class="relative flex items-start p-4 rounded-xl border border-gray-200 bg-white cursor-pointer hover:border-emerald-300">
                            <input type="radio" name="target_type" value="employer" class="mt-1 mr-3 text-emerald-600 focus:ring-emerald-500 target-radio">
                            <div>
                                <span class="block text-sm font-bold text-gray-900">All Schools</span>
                                <span class="block text-xs text-gray-500">{{ number_format($counts['employer']) }} schools</span>
                            </div>
                        </label>
                    </div>

                    <div id="wa-user-selector-box" class="bg-white p-5 rounded-xl border border-gray-200">
                        <div class="flex flex-col sm:flex-row gap-3 mb-4">
                            <div class="w-full sm:w-44">
                                <select id="wa_user_role_filter" class="w-full rounded-xl border-gray-300 text-sm py-2 px-3">
                                    <option value="all">All Roles</option>
                                    <option value="candidate">Candidates</option>
                                    <option value="employer">Schools / Employers</option>
                                </select>
                            </div>
                            <div class="flex-1 flex gap-2">
                                <input type="text" id="wa_user_search_input" placeholder="Search name, email, phone, candidate ID..."
                                       class="w-full rounded-xl border-gray-300 text-sm py-2 px-3">
                                <button type="button" id="wa_search_btn" class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white rounded-xl text-xs font-bold cursor-pointer">
                                    Search
                                </button>
                            </div>
                        </div>

                        <div class="mb-3 flex justify-between items-center text-xs text-gray-500">
                            <span>Selected: <strong id="wa-selected-count" class="text-emerald-600">0</strong> user(s)</span>
                            <div class="space-x-2">
                                <button type="button" id="wa-select-all-visible" class="text-blue-600 hover:underline font-medium cursor-pointer">Select All Visible</button>
                                <span>|</span>
                                <button type="button" id="wa-clear-selection" class="text-rose-600 hover:underline font-medium cursor-pointer">Clear Selection</button>
                            </div>
                        </div>

                        <div id="wa-users-list" class="max-h-72 overflow-y-auto border border-gray-100 rounded-lg divide-y divide-gray-100 p-2">
                            <div class="text-center py-8 text-gray-400 text-xs">Loading recipients...</div>
                        </div>
                        <div id="wa-hidden-user-ids"></div>
                    </div>
                </div>
            </div>

            <!-- Section 3: Dispatch -->
            <div class="flex justify-end items-center gap-4 pt-4 border-t border-gray-100">
                <a href="{{ route('admin.whatsapp-settings.index') }}" class="text-sm font-medium text-gray-500 hover:text-gray-800">Cancel</a>
                <button type="submit" id="wa-submit-btn"
                        class="px-8 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-lg transition flex items-center gap-2 cursor-pointer">
                    <i class="fab fa-whatsapp"></i> Queue Bulk WhatsApp
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function toggleBulkWaMode(mode) {
        const tmplSec = document.getElementById('bulkWaTemplateSection');
        const sessSec = document.getElementById('bulkWaSessionSection');
        const tmplSel = document.getElementById('bulk_wa_template');
        const sessInput = document.getElementById('bulk_wa_session_message');
        if (mode === 'session') {
            tmplSec.classList.add('hidden');
            sessSec.classList.remove('hidden');
            tmplSel.required = false;
            sessInput.required = true;
        } else {
            tmplSec.classList.remove('hidden');
            sessSec.classList.add('hidden');
            tmplSel.required = true;
            sessInput.required = false;
        }
    }

    function onBulkWaTemplateChange() {
        const sel = document.getElementById('bulk_wa_template');
        const preview = document.getElementById('bulkWaTemplatePreview');
        const paramsWrap = document.getElementById('bulkWaParamsContainer');
        const paramInputs = document.getElementById('bulkWaParamInputs');
        const opt = sel.options[sel.selectedIndex];
        const body = opt ? (opt.getAttribute('data-body') || '') : '';
        const count = parseInt(opt ? (opt.getAttribute('data-params') || '0') : '0', 10);

        if (body) {
            preview.textContent = body;
            preview.classList.remove('hidden');
        } else {
            preview.classList.add('hidden');
        }

        paramInputs.innerHTML = '';
        if (count > 0) {
            paramsWrap.classList.remove('hidden');
            for (let i = 1; i <= count; i++) {
                const div = document.createElement('div');
                const defaultVal = i === 1 ? '{first_name}' : '';
                div.innerHTML = `<label class="block text-xs font-bold text-gray-600 mb-1">Variable {{ '{' }}{${i}}{{ '}' }}</label>
                    <input type="text" name="params[]" value="${defaultVal}" placeholder="Value or {first_name}" required
                           class="w-full rounded-xl border-gray-300 text-sm py-2 px-3 bg-white">`;
                paramInputs.appendChild(div);
            }
        } else {
            paramsWrap.classList.add('hidden');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const selectedUserIds = new Set();
        const usersList = document.getElementById('wa-users-list');
        const roleFilter = document.getElementById('wa_user_role_filter');
        const searchInput = document.getElementById('wa_user_search_input');
        const selectedCount = document.getElementById('wa-selected-count');
        const hiddenContainer = document.getElementById('wa-hidden-user-ids');
        const selectorBox = document.getElementById('wa-user-selector-box');

        document.querySelectorAll('.target-radio').forEach(r => {
            r.addEventListener('change', function () {
                selectorBox.classList.toggle('hidden', this.value !== 'selected');
            });
        });

        function syncHiddenInputs() {
            hiddenContainer.innerHTML = '';
            selectedUserIds.forEach(id => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'user_ids[]';
                inp.value = id;
                hiddenContainer.appendChild(inp);
            });
            selectedCount.textContent = selectedUserIds.size;
        }

        function fetchUsers() {
            const q = encodeURIComponent(searchInput.value.trim());
            const role = encodeURIComponent(roleFilter.value);
            usersList.innerHTML = '<div class="text-center py-8 text-gray-400 text-xs">Loading recipients...</div>';

            fetch(`{{ route('admin.bulk-whatsapp.search-users') }}?q=${q}&role=${role}`)
                .then(res => res.json())
                .then(users => {
                    if (!users.length) {
                        usersList.innerHTML = '<div class="text-center py-8 text-gray-400 text-xs">No users with phone numbers found.</div>';
                        return;
                    }
                    usersList.innerHTML = users.map(u => {
                        const checked = selectedUserIds.has(String(u.id)) ? 'checked' : '';
                        const roleBadge = u.role === 'candidate'
                            ? '<span class="px-2 py-0.5 bg-blue-50 text-blue-600 rounded text-[10px] font-bold">Candidate</span>'
                            : '<span class="px-2 py-0.5 bg-purple-50 text-purple-600 rounded text-[10px] font-bold">' + u.role + '</span>';
                        return `<label class="flex items-center justify-between p-2.5 hover:bg-gray-50 rounded-lg cursor-pointer">
                            <div class="flex items-center gap-3">
                                <input type="checkbox" class="wa-user-cb rounded border-gray-300 text-emerald-600" value="${u.id}" ${checked}>
                                <div>
                                    <div class="text-sm font-bold text-gray-900">${u.name || 'User'} ${roleBadge}</div>
                                    <div class="text-xs text-gray-500 font-mono">${u.phone} · ${u.email || ''}</div>
                                </div>
                            </div>
                        </label>`;
                    }).join('');

                    document.querySelectorAll('.wa-user-cb').forEach(cb => {
                        cb.addEventListener('change', function () {
                            if (this.checked) selectedUserIds.add(String(this.value));
                            else selectedUserIds.delete(String(this.value));
                            syncHiddenInputs();
                        });
                    });
                });
        }

        document.getElementById('wa_search_btn').addEventListener('click', fetchUsers);
        roleFilter.addEventListener('change', fetchUsers);
        searchInput.addEventListener('keydown', e => {
            if (e.key === 'Enter') { e.preventDefault(); fetchUsers(); }
        });

        document.getElementById('wa-select-all-visible').addEventListener('click', () => {
            document.querySelectorAll('.wa-user-cb').forEach(cb => {
                cb.checked = true;
                selectedUserIds.add(String(cb.value));
            });
            syncHiddenInputs();
        });

        document.getElementById('wa-clear-selection').addEventListener('click', () => {
            document.querySelectorAll('.wa-user-cb').forEach(cb => { cb.checked = false; });
            selectedUserIds.clear();
            syncHiddenInputs();
        });

        fetchUsers();
    });
</script>
@endpush
@endsection
