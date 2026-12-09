@php
    $bulkScope = $scope ?? 'items';
    $bulkActionUrl = $actionUrl ?? '#';
    $bulkItemLabel = $itemLabel ?? 'Items';
    $bulkButtons = $buttons ?? [];
    $bulkTotalMatching = (int) ($totalMatching ?? 0);
    $bulkPageCount = (int) ($pageCount ?? 0);
    $bulkStatusOptions = $statusOptions ?? [];
    $bulkExtraFilters = $extraFilters ?? [];
@endphp

@if($bulkTotalMatching > $bulkPageCount && $bulkPageCount > 0)
    <div id="bulkSelectBanner_{{ $bulkScope }}" class="hidden">
        <div class="px-4 py-2.5 bg-blue-50 border-x border-b border-blue-200 text-xs text-slate-800 flex flex-wrap items-center justify-between gap-2">
            <span id="bulkSelectBannerText_{{ $bulkScope }}" class="font-medium"></span>
            <button type="button"
                    id="bulkSelectBannerBtn_{{ $bulkScope }}"
                    onclick="AdminBulk.toggleSelectAllMatching('{{ $bulkScope }}')"
                    class="font-bold text-blue-700 hover:text-blue-900 hover:underline cursor-pointer"></button>
        </div>
    </div>
@endif

<form id="bulkForm_{{ $bulkScope }}" action="{{ $bulkActionUrl }}" method="POST" class="contents">
    @csrf
    <input type="hidden" name="action" id="bulkActionInput_{{ $bulkScope }}" value="">
    @if($bulkTotalMatching > $bulkPageCount)
        <input type="hidden" name="select_all_matching" id="bulkAllMatchingInput_{{ $bulkScope }}" value="0">
        <input type="hidden" name="excluded_ids" id="bulkExcludedInput_{{ $bulkScope }}" value="">
        @foreach($bulkExtraFilters as $fk => $fv)
            @if(!is_null($fv) && $fv !== '')
                <input type="hidden" name="{{ $fk }}" value="{{ $fv }}">
            @endif
        @endforeach
    @endif
    <div id="bulkIdsContainer_{{ $bulkScope }}"></div>

    <div id="bulkBar_{{ $bulkScope }}"
         data-bulk-bar="{{ $bulkScope }}"
         data-total-matching="{{ $bulkTotalMatching }}"
         data-page-count="{{ $bulkPageCount }}"
         data-item-label="{{ $bulkItemLabel }}"
         class="fixed bottom-5 left-1/2 -translate-x-1/2 z-[60] hidden max-w-[95vw]">
        <div class="bg-slate-900/95 backdrop-blur-md text-white border border-slate-700/80 rounded-2xl shadow-2xl px-4 py-3 flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-2 text-xs sm:text-sm font-bold pr-1">
            <span id="bulkCountBadge_{{ $bulkScope }}"
                  class="min-w-[26px] h-6 px-1.5 rounded-full bg-blue-500 text-white flex items-center justify-center text-xs font-extrabold">0</span>
            <span id="bulkCountLabel_{{ $bulkScope }}">{{ $bulkItemLabel }} Selected</span>
        </div>

        <div class="h-5 w-px bg-slate-700 hidden sm:block"></div>

        @if(!empty($bulkStatusOptions))
            <div class="flex items-center gap-2">
                <select id="bulkStatusSelect_{{ $bulkScope }}"
                        class="rounded-xl border border-slate-600 bg-slate-800 text-white text-xs font-semibold px-2.5 py-1.5 focus:outline-none focus:border-blue-400">
                    @foreach($bulkStatusOptions as $optVal => $optLabel)
                        <option value="{{ $optVal }}">{{ $optLabel }}</option>
                    @endforeach
                </select>
                <button type="button"
                        onclick="AdminBulk.submitSelect('{{ $bulkScope }}', 'bulkStatusSelect_{{ $bulkScope }}')"
                        class="px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1.5 cursor-pointer shadow-xs whitespace-nowrap">
                    <i class="fas fa-check text-[11px]"></i>
                    <span>Apply Status</span>
                </button>
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-2">
            @foreach($bulkButtons as $btn)
                <button type="button"
                        @if(!empty($btn['onclick']))
                            onclick="{{ $btn['onclick'] }}"
                        @else
                            onclick='AdminBulk.submit(@json($bulkScope), @json($btn["action"]), @json($btn["confirm"] ?? null))'
                        @endif
                        class="px-3.5 py-1.5 {{ $btn['class'] ?? 'bg-blue-600 hover:bg-blue-700 text-white' }} text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1.5 cursor-pointer shadow-xs whitespace-nowrap">
                    @if(!empty($btn['icon']))
                        <i class="{{ str_contains($btn['icon'], ' ') ? $btn['icon'] : 'fas ' . $btn['icon'] }} text-[11px]"></i>
                    @endif
                    <span>{{ $btn['label'] }}</span>
                </button>
            @endforeach
        </div>

        <button type="button"
                onclick="AdminBulk.clear('{{ $bulkScope }}')"
                class="text-xs text-slate-300 hover:text-white font-semibold px-2 py-1 rounded-lg hover:bg-slate-800 transition-colors cursor-pointer">
            Cancel
        </button>
        </div>
    </div>
</form>

@once
@push('scripts')
<script>
    if (!window.AdminBulk) {
        window.AdminBulk = {
            state: {},

            ensureState(scope) {
                if (!this.state[scope]) {
                    this.state[scope] = {
                        selectedIds: new Set(),
                        pageIds: new Set(),
                        selectAllMatching: false,
                        excludedIds: new Set(),
                    };
                }
                return this.state[scope];
            },

            collectPageIds(scope) {
                const s = this.ensureState(scope);
                s.pageIds = new Set();
                document.querySelectorAll('input[data-bulk-cb="' + scope + '"]').forEach(cb => {
                    s.pageIds.add(String(cb.value));
                });
                return s;
            },

            toggleAll(scope, master) {
                const s = this.collectPageIds(scope);
                const checked = Boolean(master.checked);

                if (checked) {
                    s.pageIds.forEach(id => s.selectedIds.add(id));
                    s.excludedIds.clear();
                } else {
                    s.selectedIds.clear();
                    s.excludedIds.clear();
                    s.selectAllMatching = false;
                }

                document.querySelectorAll('input[data-bulk-cb="' + scope + '"]').forEach(cb => {
                    cb.checked = checked;
                });
                document.querySelectorAll('input[data-bulk-master="' + scope + '"]').forEach(m => {
                    m.checked = checked;
                    m.indeterminate = false;
                });

                this.refreshUI(scope);
            },

            sync(scope, sourceCheckbox) {
                const s = this.collectPageIds(scope);
                const val = String(sourceCheckbox.value);
                const isChecked = Boolean(sourceCheckbox.checked);

                if (s.selectAllMatching) {
                    if (isChecked) {
                        s.excludedIds.delete(val);
                    } else {
                        s.excludedIds.add(val);
                    }
                }

                if (isChecked) {
                    s.selectedIds.add(val);
                } else {
                    s.selectedIds.delete(val);
                }

                // Sync paired checkboxes (e.g. Card + Table views on same page)
                document.querySelectorAll('input[data-bulk-cb="' + scope + '"]').forEach(cb => {
                    if (String(cb.value) === val) {
                        cb.checked = isChecked;
                    }
                });

                this.refreshUI(scope);
            },

            toggleSelectAllMatching(scope) {
                const s = this.collectPageIds(scope);
                s.selectAllMatching = !s.selectAllMatching;
                s.excludedIds.clear();

                if (s.selectAllMatching) {
                    s.pageIds.forEach(id => s.selectedIds.add(id));
                    document.querySelectorAll('input[data-bulk-cb="' + scope + '"]').forEach(cb => cb.checked = true);
                } else {
                    s.pageIds.forEach(id => s.selectedIds.add(id));
                    document.querySelectorAll('input[data-bulk-cb="' + scope + '"]').forEach(cb => cb.checked = true);
                }

                this.refreshUI(scope);
            },

            clear(scope) {
                const s = this.collectPageIds(scope);
                s.selectedIds.clear();
                s.excludedIds.clear();
                s.selectAllMatching = false;

                document.querySelectorAll('input[data-bulk-cb="' + scope + '"]').forEach(cb => cb.checked = false);
                document.querySelectorAll('input[data-bulk-master="' + scope + '"]').forEach(m => {
                    m.checked = false;
                    m.indeterminate = false;
                });

                this.refreshUI(scope);
            },

            refreshUI(scope) {
                const s = this.collectPageIds(scope);
                const bar = document.getElementById('bulkBar_' + scope);
                if (!bar) return;

                const totalMatching = parseInt(bar.dataset.totalMatching || '0', 10);
                const itemLabel = bar.dataset.itemLabel || 'Items';
                const effectiveCount = s.selectAllMatching
                    ? Math.max(0, totalMatching - s.excludedIds.size)
                    : s.selectedIds.size;

                const countBadge = document.getElementById('bulkCountBadge_' + scope);
                const countLabel = document.getElementById('bulkCountLabel_' + scope);
                if (countBadge) countBadge.textContent = effectiveCount.toLocaleString();
                if (countLabel) {
                    countLabel.textContent = s.selectAllMatching
                        ? (itemLabel + ' Selected (All Pages)')
                        : (itemLabel + ' Selected');
                }

                // Update master checkboxes state
                let pageCheckedCount = 0;
                s.pageIds.forEach(id => {
                    const isRowOn = s.selectAllMatching ? !s.excludedIds.has(id) : s.selectedIds.has(id);
                    if (isRowOn) pageCheckedCount++;
                });

                document.querySelectorAll('input[data-bulk-master="' + scope + '"]').forEach(master => {
                    if (s.pageIds.size === 0) {
                        master.checked = false;
                        master.indeterminate = false;
                    } else {
                        master.checked = (pageCheckedCount === s.pageIds.size);
                        master.indeterminate = (pageCheckedCount > 0 && pageCheckedCount < s.pageIds.size);
                    }
                });

                if (effectiveCount > 0) {
                    bar.classList.remove('hidden');
                } else {
                    bar.classList.add('hidden');
                    s.selectAllMatching = false;
                    s.excludedIds.clear();
                }

                // Cross-page select-all banner
                const banner = document.getElementById('bulkSelectBanner_' + scope);
                const bannerText = document.getElementById('bulkSelectBannerText_' + scope);
                const bannerBtn = document.getElementById('bulkSelectBannerBtn_' + scope);
                if (banner && bannerText && bannerBtn) {
                    if (s.selectAllMatching) {
                        banner.classList.remove('hidden');
                        bannerText.innerHTML = '<i class="fas fa-check-double text-blue-600 mr-1.5"></i> All <strong>' + effectiveCount.toLocaleString() + '</strong> matching ' + itemLabel.toLowerCase() + ' across all pages are selected.';
                        bannerBtn.textContent = 'Select only this page (' + s.pageIds.size + ')';
                    } else if (s.pageIds.size > 0 && pageCheckedCount === s.pageIds.size && totalMatching > s.pageIds.size) {
                        banner.classList.remove('hidden');
                        bannerText.innerHTML = 'All <strong>' + pageCheckedCount + '</strong> ' + itemLabel.toLowerCase() + ' on this page are selected.';
                        bannerBtn.textContent = 'Select all ' + totalMatching.toLocaleString() + ' matching ' + itemLabel.toLowerCase();
                    } else {
                        banner.classList.add('hidden');
                    }
                }
            },

            submitSelect(scope, selectId) {
                const select = document.getElementById(selectId);
                if (!select || !select.value) return;
                const label = select.options[select.selectedIndex]?.text || select.value;
                this.submit(scope, select.value, 'Apply "' + label + '" to all selected item(s)?');
            },

            submit(scope, action, confirmMessage = null) {
                const s = this.collectPageIds(scope);
                const bar = document.getElementById('bulkBar_' + scope);
                const totalMatching = bar ? parseInt(bar.dataset.totalMatching || '0', 10) : 0;
                const effectiveCount = s.selectAllMatching
                    ? Math.max(0, totalMatching - s.excludedIds.size)
                    : s.selectedIds.size;

                if (effectiveCount <= 0) {
                    alert('Please select at least one item first.');
                    return;
                }

                if (confirmMessage && !confirm(confirmMessage + ' (' + effectiveCount.toLocaleString() + ' selected)')) {
                    return;
                }

                const form = document.getElementById('bulkForm_' + scope);
                const actionInput = document.getElementById('bulkActionInput_' + scope);
                const idsContainer = document.getElementById('bulkIdsContainer_' + scope);
                const allMatchingInput = document.getElementById('bulkAllMatchingInput_' + scope);
                const excludedInput = document.getElementById('bulkExcludedInput_' + scope);

                if (!form || !actionInput || !idsContainer) return;

                actionInput.value = action;
                idsContainer.innerHTML = '';

                if (allMatchingInput && s.selectAllMatching) {
                    allMatchingInput.value = '1';
                    if (excludedInput) {
                        excludedInput.value = Array.from(s.excludedIds).join(',');
                    }
                } else {
                    if (allMatchingInput) allMatchingInput.value = '0';
                    if (excludedInput) excludedInput.value = '';
                    s.selectedIds.forEach(id => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'ids[]';
                        input.value = id;
                        idsContainer.appendChild(input);
                    });
                }

                form.submit();
            }
        };
    }
</script>
@endpush
@endonce
