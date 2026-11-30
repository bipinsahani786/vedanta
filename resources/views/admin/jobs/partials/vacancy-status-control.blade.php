@php
    $mode = $mode ?? 'card';
    $meta = $job->vacancyStatusMeta();
    $options = \App\Models\JobPost::adminVacancyDropdownOptions();
    $endpoint = route('admin.jobs.vacancy-status', $job->id);
    $widgetId = 'vacancy-ctrl-' . $mode . '-' . $job->id;
@endphp

@if($mode === 'card')
<div id="{{ $widgetId }}"
     class="bg-white rounded-2xl shadow-sm border border-blue-200/80 overflow-visible"
     data-vacancy-widget
     data-job-id="{{ $job->id }}"
     data-mode="card"
     data-endpoint="{{ $endpoint }}"
     data-current="{{ $meta['key'] }}"
     data-moderation-status="{{ $job->status }}">
    {{-- Header matching Manage Vacancies & Status design --}}
    <div class="bg-gradient-to-r from-[#0d4ea6] to-[#1273de] text-white px-5 py-3.5 rounded-t-2xl flex items-center gap-3">
        <div class="w-9 h-9 rounded-lg bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
            <i class="fas fa-desktop text-white text-sm"></i>
        </div>
        <div>
            <h3 class="text-sm font-bold leading-tight text-white">Manage Vacancies &amp; Status</h3>
            <p class="text-[11px] text-blue-100 leading-tight mt-0.5">Live pipeline tracking &amp; portal visibility</p>
        </div>
    </div>

    <div class="p-5">
        <div class="flex items-center gap-2 text-xs font-bold text-slate-800 mb-3">
            <i class="fas fa-layer-group text-[#1273de]"></i>
            <span>Change Vacancy Status</span>
        </div>

        {{-- Custom colored-dot dropdown --}}
        <div class="relative">
            <button type="button"
                    data-vacancy-trigger
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    style="border-color: {{ $meta['dot_hex'] }}66;"
                    class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 bg-white border-2 rounded-xl text-sm font-bold text-slate-900 shadow-xs hover:bg-slate-50 focus:outline-none transition-all cursor-pointer">
                <span class="flex items-center gap-2.5 min-w-0">
                    <span data-vacancy-dot class="w-3 h-3 rounded-full shrink-0" style="background-color: {{ $meta['dot_hex'] }};"></span>
                    <span data-vacancy-label class="truncate">{{ $meta['label'] }}</span>
                </span>
                <i data-vacancy-chevron class="fas fa-chevron-down text-xs text-slate-500 transition-transform duration-150"></i>
            </button>

            <div data-vacancy-menu
                 role="listbox"
                 class="hidden absolute left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-xl py-1.5 z-40">
                @foreach($options as $opt)
                    @php
                        $isSelected = $meta['key'] === $opt['value'];
                        $isReopen = $opt['value'] === \App\Models\JobPost::VACANCY_ACTION_REOPEN;
                    @endphp
                    @if($isReopen)
                        <div class="my-1 border-t border-slate-100"></div>
                    @endif
                    <button type="button"
                            role="option"
                            aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                            data-vacancy-option="{{ $opt['value'] }}"
                            data-label="{{ $opt['label'] }}"
                            data-dot-hex="{{ $opt['dot_hex'] }}"
                            class="w-full flex items-center justify-between gap-2.5 px-3.5 py-2 text-left text-sm font-semibold transition-colors cursor-pointer {{ $isSelected ? 'bg-emerald-50 text-slate-900' : 'text-slate-700 hover:bg-slate-50' }}">
                        <span class="flex items-center gap-2.5">
                            <span class="w-3 h-3 rounded-full shrink-0" style="background-color: {{ $opt['dot_hex'] }};"></span>
                            <span>{{ $opt['label'] }}</span>
                        </span>
                        <i data-vacancy-check class="fas fa-check text-xs text-emerald-600 {{ $isSelected ? '' : 'hidden' }}"></i>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Auto Update on Website live sync status --}}
        <div data-vacancy-sync-box class="mt-4 pt-3.5 border-t border-slate-100 flex items-start gap-2.5">
            <span class="w-7 h-7 rounded-full {{ $meta['accepts_applications'] ? 'bg-blue-50 text-[#1273de]' : 'bg-amber-50 text-amber-600' }} flex items-center justify-center shrink-0 mt-0.5">
                <i class="fas fa-sync-alt text-xs"></i>
            </span>
            <div class="text-xs leading-snug min-w-0 flex-1">
                <div class="font-bold text-slate-800 flex items-center justify-between gap-2">
                    <span>Auto Update on Website</span>
                    <span data-vacancy-feedback class="hidden text-[10px] font-bold text-emerald-600">Saved</span>
                </div>
                <p data-vacancy-sync-note class="text-slate-500 mt-0.5">
                    @if($job->status !== 'approved')
                        Job is currently <strong>{{ ucfirst($job->status) }}</strong>. Choosing <strong>Reopen Vacancy</strong> will approve &amp; publish it as Live / Active.
                    @elseif($meta['accepts_applications'])
                        Public listing shows <strong>{{ $meta['label'] }}</strong> &amp; candidates can apply.
                    @else
                        Public listing shows <strong>{{ $meta['label'] }}</strong> &amp; new applications are paused.
                    @endif
                </p>
                @if($job->status === 'approved')
                    <a href="{{ route('jobs.show', $job->id) }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-bold text-[#1273de] hover:underline mt-1.5">
                        View Public Listing <i class="fas fa-external-link-alt text-[9px]"></i>
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@else
{{-- Compact inline dropdown for Admin Jobs table rows --}}
<div id="{{ $widgetId }}"
     class="inline-block text-left"
     data-vacancy-widget
     data-job-id="{{ $job->id }}"
     data-mode="inline"
     data-endpoint="{{ $endpoint }}"
     data-current="{{ $meta['key'] }}"
     data-moderation-status="{{ $job->status }}">
    <button type="button"
            data-vacancy-trigger
            aria-haspopup="listbox"
            aria-expanded="false"
            title="Change Vacancy Status"
            style="border-color: {{ $meta['dot_hex'] }}55; background-color: {{ $meta['dot_hex'] }}14;"
            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-bold text-text-main hover:brightness-95 transition-all cursor-pointer whitespace-nowrap">
        <span data-vacancy-dot class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $meta['dot_hex'] }};"></span>
        <span data-vacancy-label>{{ $meta['label'] }}</span>
        <i class="fas fa-chevron-down text-[9px] opacity-60 ml-0.5"></i>
    </button>
</div>
@endif

@once
@push('scripts')
<script>
(function () {
    if (window.VedantaVacancyControlInitialized) return;
    window.VedantaVacancyControlInitialized = true;

    const OPTIONS = @json(\App\Models\JobPost::adminVacancyDropdownOptions());
    const REOPEN_VALUE = @json(\App\Models\JobPost::VACANCY_ACTION_REOPEN);
    let activeFloatingMenu = null;
    let activeTriggerWidget = null;

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.content) return meta.content;
        const input = document.querySelector('input[name="_token"]');
        return input ? input.value : '';
    }

    function showToast(message, isError) {
        let toast = document.getElementById('vedantaVacancyToast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'vedantaVacancyToast';
            toast.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;padding:10px 16px;border-radius:12px;font-size:13px;font-weight:700;color:#fff;box-shadow:0 10px 25px rgba(15,23,42,0.22);display:flex;align-items:center;gap:8px;transition:opacity 0.2s ease;';
            document.body.appendChild(toast);
        }
        toast.style.backgroundColor = isError ? '#dc2626' : '#0f172a';
        toast.innerHTML = `<span style="width:8px;height:8px;border-radius:9999px;background:${isError ? '#fecaca' : '#22c55e'};display:inline-block;"></span><span></span>`;
        toast.querySelector('span:last-child').textContent = message;
        toast.style.opacity = '1';
        clearTimeout(toast._hideTimer);
        toast._hideTimer = setTimeout(() => { toast.style.opacity = '0'; }, 2800);
    }

    function closeAllMenus() {
        document.querySelectorAll('[data-vacancy-menu]').forEach(m => m.classList.add('hidden'));
        document.querySelectorAll('[data-vacancy-trigger]').forEach(b => b.setAttribute('aria-expanded', 'false'));
        document.querySelectorAll('[data-vacancy-chevron]').forEach(c => c.classList.remove('rotate-180'));
        if (activeFloatingMenu) {
            activeFloatingMenu.remove();
            activeFloatingMenu = null;
            activeTriggerWidget = null;
        }
    }

    function updateWidgetUI(widget, data) {
        const meta = data.meta || {};
        const key = data.vacancy_status || meta.key || 'live';
        widget.setAttribute('data-current', key);
        widget.setAttribute('data-moderation-status', data.status || 'approved');

        const dot = widget.querySelector('[data-vacancy-dot]');
        const label = widget.querySelector('[data-vacancy-label]');
        const trigger = widget.querySelector('[data-vacancy-trigger]');
        if (dot && meta.dot_hex) dot.style.backgroundColor = meta.dot_hex;
        if (label && meta.label) label.textContent = meta.label;
        if (trigger && meta.dot_hex) {
            trigger.style.borderColor = widget.dataset.mode === 'card' ? meta.dot_hex + '66' : meta.dot_hex + '55';
            if (widget.dataset.mode === 'inline') {
                trigger.style.backgroundColor = meta.dot_hex + '14';
            }
        }

        // Sync card dropdown active row & website preview note
        widget.querySelectorAll('[data-vacancy-option]').forEach(optBtn => {
            const match = optBtn.getAttribute('data-vacancy-option') === key;
            optBtn.setAttribute('aria-selected', match ? 'true' : 'false');
            optBtn.classList.toggle('bg-emerald-50', match);
            optBtn.classList.toggle('text-slate-900', match);
            optBtn.classList.toggle('text-slate-700', !match);
            const check = optBtn.querySelector('[data-vacancy-check]');
            if (check) check.classList.toggle('hidden', !match);
        });

        const note = widget.querySelector('[data-vacancy-sync-note]');
        if (note && meta.label) {
            if (meta.accepts_applications) {
                note.innerHTML = `Public listing shows <strong>${meta.label}</strong> &amp; candidates can apply.`;
            } else {
                note.innerHTML = `Public listing shows <strong>${meta.label}</strong> &amp; new applications are paused.`;
            }
        }

        const feedback = widget.querySelector('[data-vacancy-feedback]');
        if (feedback) {
            feedback.classList.remove('hidden');
            clearTimeout(feedback._timer);
            feedback._timer = setTimeout(() => feedback.classList.add('hidden'), 2500);
        }

        // Sync optional header pill on show page
        const headerBadge = document.getElementById('admin-job-vacancy-badge-' + widget.dataset.jobId);
        if (headerBadge && meta.label && meta.dot_hex) {
            const hDot = headerBadge.querySelector('[data-badge-dot]');
            const hLbl = headerBadge.querySelector('[data-badge-label]');
            if (hDot) hDot.style.backgroundColor = meta.dot_hex;
            if (hLbl) hLbl.textContent = meta.label;
            headerBadge.style.borderColor = meta.dot_hex + '55';
            headerBadge.style.backgroundColor = meta.dot_hex + '14';
            headerBadge.style.color = meta.dot_hex;
        }
    }

    async function submitStatusChange(widget, chosenValue) {
        const endpoint = widget.getAttribute('data-endpoint');
        const prevModStatus = widget.getAttribute('data-moderation-status');
        const trigger = widget.querySelector('[data-vacancy-trigger]');
        if (trigger) trigger.disabled = true;

        closeAllMenus();

        try {
            const resp = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ vacancy_status: chosenValue }),
            });

            if (!resp.ok) {
                throw new Error('HTTP ' + resp.status);
            }

            const data = await resp.json();
            if (!data.success) {
                throw new Error(data.message || 'Unable to update vacancy status.');
            }

            updateWidgetUI(widget, data);
            showToast(data.message || 'Vacancy status updated.', false);

            // If Reopen Vacancy moved a pending/rejected job to approved, reload so page actions/tabs stay in sync
            if (prevModStatus !== data.status) {
                setTimeout(() => window.location.reload(), 450);
            }
        } catch (err) {
            showToast('Failed to update vacancy status. Please try again.', true);
        } finally {
            if (trigger) trigger.disabled = false;
        }
    }

    function openFloatingInlineMenu(widget, trigger) {
        closeAllMenus();
        activeTriggerWidget = widget;

        const currentKey = widget.getAttribute('data-current');
        const menu = document.createElement('div');
        menu.style.cssText = 'position:fixed;z-index:9990;min-width:210px;';
        menu.className = 'bg-white border border-slate-200 rounded-xl shadow-2xl py-1.5';

        OPTIONS.forEach(opt => {
            if (opt.value === REOPEN_VALUE) {
                const sep = document.createElement('div');
                sep.className = 'my-1 border-t border-slate-100';
                menu.appendChild(sep);
            }
            const isSel = opt.value === currentKey;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'w-full flex items-center justify-between gap-2.5 px-3.5 py-2 text-left text-xs font-semibold transition-colors cursor-pointer ' +
                (isSel ? 'bg-emerald-50 text-slate-900' : 'text-slate-700 hover:bg-slate-50');
            btn.innerHTML = `
                <span class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color:${opt.dot_hex};"></span>
                    <span>${opt.label}</span>
                </span>
                ${isSel ? '<i class="fas fa-check text-[10px] text-emerald-600"></i>' : ''}
            `;
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                submitStatusChange(widget, opt.value);
            });
            menu.appendChild(btn);
        });

        document.body.appendChild(menu);
        activeFloatingMenu = menu;
        trigger.setAttribute('aria-expanded', 'true');

        const rect = trigger.getBoundingClientRect();
        const menuRect = menu.getBoundingClientRect();
        let top = rect.bottom + 6;
        if (top + menuRect.height > window.innerHeight - 12 && rect.top - menuRect.height - 6 > 12) {
            top = rect.top - menuRect.height - 6;
        }
        let left = rect.left;
        if (left + menuRect.width > window.innerWidth - 12) {
            left = Math.max(12, window.innerWidth - menuRect.width - 12);
        }
        menu.style.top = top + 'px';
        menu.style.left = left + 'px';
    }

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-vacancy-trigger]');
        if (trigger) {
            e.stopPropagation();
            const widget = trigger.closest('[data-vacancy-widget]');
            if (!widget) return;

            if (widget.dataset.mode === 'inline') {
                const alreadyOpen = activeTriggerWidget === widget && activeFloatingMenu;
                if (alreadyOpen) {
                    closeAllMenus();
                } else {
                    openFloatingInlineMenu(widget, trigger);
                }
                return;
            }

            const menu = widget.querySelector('[data-vacancy-menu]');
            const chevron = widget.querySelector('[data-vacancy-chevron]');
            const isOpen = menu && !menu.classList.contains('hidden');
            closeAllMenus();
            if (menu && !isOpen) {
                menu.classList.remove('hidden');
                trigger.setAttribute('aria-expanded', 'true');
                if (chevron) chevron.classList.add('rotate-180');
            }
            return;
        }

        const optBtn = e.target.closest('[data-vacancy-option]');
        if (optBtn) {
            e.stopPropagation();
            const widget = optBtn.closest('[data-vacancy-widget]');
            if (widget) {
                submitStatusChange(widget, optBtn.getAttribute('data-vacancy-option'));
            }
            return;
        }

        if (activeFloatingMenu && activeFloatingMenu.contains(e.target)) {
            return;
        }
        closeAllMenus();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeAllMenus();
    });
    window.addEventListener('scroll', function () {
        if (activeFloatingMenu) closeAllMenus();
    }, true);
})();
</script>
@endpush
@endonce
