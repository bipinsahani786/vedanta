{{-- Candidate Plan Renewal Popup Modal (shown on date expiry OR application quota exhaustion) --}}
@php
    $rnUser = auth()->user();
    $rnProfile = $profile ?? ($rnUser ? ($rnUser->profile ?: null) : null);
    $rnPlacedCount = (int) ($placedCount ?? 0);

    $rnHasPaidPlan = (bool) ($rnProfile && $rnProfile->has_paid_plan);
    $rnIsQuotaExhausted = (bool) ($rnProfile && $rnProfile->is_quota_exhausted);
    $rnIsPlanExpired = (bool) ($rnProfile && $rnProfile->is_plan_expired);
    $rnAgreementSigned = (bool) ($rnProfile && (
        $rnProfile->is_agreement_signed
        || ! empty($rnProfile->signature_date_time)
        || ! empty($rnProfile->agreement_signed_at)
        || ! empty($rnProfile->agreement_pdf_path)
        || $rnProfile->is_manual_agreement
    ));
    $rnProfileDone = (bool) ($rnProfile && $rnProfile->hasCompletedProfileDetails());
    $rnRegistrationDone = (bool) ($rnProfile && $rnProfile->isRegistrationCompleted() && $rnAgreementSigned && $rnProfileDone);

    $showRenewPlanModal = $rnRegistrationDone && $rnHasPaidPlan && $rnIsPlanExpired && $rnPlacedCount === 0;
    $rnUsedApps = (int) ($rnProfile->used_applications ?? 0);
    $rnAllowedApps = (int) ($rnProfile->total_allowed_applications ?? 0);
    $rnPlanName = ucfirst((string) ($rnProfile->plan_type ?? 'Current')) . ' Plan';
    $rnCycleKey = ($rnProfile->plan_started_at ? $rnProfile->plan_started_at->timestamp : 0) . '_' . $rnUsedApps;

    $rnJustLoggedIn = (bool) ($showRenewPlanModal && (
        session('candidate_just_logged_in', false)
        || session()->pull('candidate_pending_renew_modal', false)
    ));
@endphp

@if($showRenewPlanModal)
<div x-data="{
        showModal: false,
        storageKey: 'vpa_renew_popup_dismissed_{{ $rnUser->id ?? 0 }}_{{ $rnCycleKey }}',
        justLoggedIn: {{ $rnJustLoggedIn ? 'true' : 'false' }},
        init() {
            if (this.justLoggedIn) {
                try {
                    sessionStorage.removeItem(this.storageKey);
                } catch (e) {}
            }

            let isDismissed = false;
            try {
                isDismissed = sessionStorage.getItem(this.storageKey) === '1';
            } catch (e) {}

            if (!this.justLoggedIn && isDismissed) {
                return;
            }

            const openWhenReady = () => {
                setTimeout(() => {
                    const wtDialog = document.querySelector('#platform-walkthrough-root [role=dialog]');
                    const isTourOpen = wtDialog && window.getComputedStyle(wtDialog).display !== 'none';
                    if (isTourOpen) {
                        window.addEventListener('platform-walkthrough-closed', () => {
                            setTimeout(() => { this.showModal = true; }, 180);
                        }, { once: true });
                    } else {
                        this.showModal = true;
                    }
                }, 420);
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', openWhenReady, { once: true });
            } else {
                openWhenReady();
            }
        },
        close() {
            this.showModal = false;
            try {
                sessionStorage.setItem(this.storageKey, '1');
            } catch (e) {}
        }
    }"
    x-show="showModal"
    x-cloak
    @keydown.escape.window="close()"
    class="fixed inset-0 z-[999] flex items-center justify-center p-4 sm:p-6 overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-labelledby="renew-plan-modal-title">

    <div x-show="showModal"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="close()"
         class="fixed inset-0 bg-slate-950/80 backdrop-blur-md transition-opacity"></div>

    <div x-show="showModal"
         x-transition:enter="transition cubic-bezier(0.16, 1, 0.3, 1) duration-300 transform"
         x-transition:enter-start="opacity-0 scale-90 translate-y-4"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 translate-y-4"
         class="relative w-full max-w-md rounded-3xl bg-gradient-to-b from-[#0b2357] to-[#061435] border border-rose-500/40 shadow-2xl p-6 sm:p-7 text-white z-10">

        <button type="button" @click="close()"
                class="absolute top-4 right-4 w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-slate-300 hover:text-white transition-colors cursor-pointer"
                aria-label="Close">
            <i class="fas fa-times text-xs"></i>
        </button>

        <div class="w-14 h-14 rounded-2xl bg-rose-500/20 border border-rose-400/35 text-rose-300 flex items-center justify-center text-2xl mb-4 shadow-md">
            <i class="fas fa-redo-alt"></i>
        </div>

        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-500/20 border border-rose-400/35 text-rose-200 text-[10px] font-black uppercase tracking-wider mb-2">
            <i class="fas fa-exclamation-circle"></i>
            {{ $rnIsQuotaExhausted ? 'Application Limit Reached' : 'Membership Expired' }}
        </span>

        <h3 id="renew-plan-modal-title" class="text-xl font-black text-white tracking-tight mb-2">
            {{ $rnIsQuotaExhausted ? 'All Plan Applications Used — Renew Now' : 'Your ' . $rnPlanName . ' Has Expired' }}
        </h3>

        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed mb-5">
            @if($rnIsQuotaExhausted)
                You have used all <strong class="text-white">{{ $rnUsedApps }}/{{ $rnAllowedApps }}</strong> applications included in your <strong class="text-white">{{ $rnPlanName }}</strong>. Renew your plan to reset your quota and continue applying to new school vacancies.
            @else
                Your <strong class="text-white">{{ $rnPlanName }}</strong> validity period has ended. Renew your plan today to reactivate job applications and interview support.
            @endif
        </p>

        <div class="rounded-2xl bg-white/[0.05] border border-white/[0.08] p-3.5 mb-5 flex items-center justify-between text-xs">
            <div>
                <span class="block text-[10px] uppercase font-bold text-slate-400">Current Plan</span>
                <span class="font-extrabold text-white">{{ $rnPlanName }}</span>
            </div>
            <div class="text-right">
                <span class="block text-[10px] uppercase font-bold text-slate-400">Applications Used</span>
                <span class="font-extrabold text-rose-300">{{ $rnUsedApps }} / {{ $rnAllowedApps }} Used</span>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-2.5">
            <a href="{{ route('candidate.payment.show', ['type' => 'renewal']) }}"
               class="flex-1 py-3 px-5 rounded-xl bg-gradient-to-r from-rose-500 to-amber-500 hover:from-rose-400 hover:to-amber-400 text-white font-black text-xs sm:text-sm text-center shadow-lg shadow-rose-500/25 flex items-center justify-center gap-2 transition-all">
                <i class="fas fa-redo-alt"></i>
                <span>Renew Plan Now</span>
            </a>
            <button type="button" @click="close()"
                    class="py-3 px-4 rounded-xl bg-white/10 hover:bg-white/15 border border-white/10 text-slate-200 font-bold text-xs cursor-pointer transition-all">
                Later
            </button>
        </div>
    </div>
</div>
@endif
