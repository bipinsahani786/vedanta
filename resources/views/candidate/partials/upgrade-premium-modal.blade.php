{{-- Standard Plan -> Premium Upgrade Popup Modal --}}
@php
    $upgUser = auth()->user();
    $upgProfile = $profile ?? ($upgUser ? ($upgUser->profile ?: null) : null);

    $upgAgreementSigned = (bool) ($upgProfile && (
        $upgProfile->is_agreement_signed
        || !empty($upgProfile->signature_date_time)
        || !empty($upgProfile->agreement_signed_at)
        || !empty($upgProfile->agreement_pdf_path)
        || $upgProfile->is_manual_agreement
    ));
    $upgHasPaidPlan = (bool) ($upgProfile && $upgProfile->has_paid_plan);
    $upgIsPlanActive = (bool) ($upgProfile && $upgProfile->is_plan_active && !$upgProfile->is_plan_expired);
    $upgProfileDone = (bool) ($upgProfile && $upgProfile->hasCompletedProfileDetails());
    $upgRegistrationDone = (bool) (($upgProfile && $upgProfile->isRegistrationCompleted()) || ($upgAgreementSigned && $upgHasPaidPlan && $upgProfileDone));

    $upgIsStandardPlan = $upgProfile && strtolower((string) ($upgProfile->plan_type ?? 'standard')) === 'standard';
    $showStandardUpgradePopup = $upgRegistrationDone && $upgHasPaidPlan && $upgIsPlanActive && $upgIsStandardPlan;

    $upgJustLoggedIn = (bool) ($showStandardUpgradePopup && (
        session('candidate_just_logged_in', false)
        || session()->pull('candidate_pending_upgrade_modal', false)
    ));
@endphp

@if($showStandardUpgradePopup)
<div x-data="{
        showModal: false,
        storageKey: 'vpa_standard_upgrade_popup_dismissed_{{ $upgUser->id ?? 0 }}',
        justLoggedIn: {{ $upgJustLoggedIn ? 'true' : 'false' }},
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
                }, 480);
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
    @open-upgrade-modal.window="showModal = true"
    class="fixed inset-0 z-[999] flex items-center justify-center p-4 sm:p-6 overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-labelledby="standard-upgrade-modal-title">

    {{-- Backdrop --}}
    <div x-show="showModal"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="close()"
         class="fixed inset-0 bg-slate-950/80 backdrop-blur-md transition-opacity"></div>

    {{-- Modal Container --}}
    <div x-show="showModal"
         x-transition:enter="transition cubic-bezier(0.16, 1, 0.3, 1) duration-300 transform"
         x-transition:enter-start="opacity-0 scale-90 translate-y-4"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 translate-y-4"
         style="background: linear-gradient(155deg, #161447 0%, #091845 50%, #040e2d 100%); border: 1px solid rgba(251, 191, 36, 0.32); box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.85), 0 0 40px rgba(168, 85, 247, 0.16);"
         class="relative w-full max-w-xl rounded-3xl p-6 sm:p-7 overflow-hidden my-auto">

        {{-- Ambient Glow --}}
        <div class="absolute -top-20 -right-20 w-52 h-52 bg-amber-400/15 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-20 w-52 h-52 bg-purple-500/20 rounded-full blur-3xl pointer-events-none"></div>

        {{-- Close Button --}}
        <button type="button"
                @click="close()"
                class="absolute top-4 right-4 z-20 w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 text-slate-300 hover:text-white flex items-center justify-center transition-all duration-200 border border-white/15 cursor-pointer"
                aria-label="Close upgrade modal">
            <i class="fas fa-times text-sm"></i>
        </button>

        {{-- Header --}}
        <div class="relative z-10 text-center">
            <div class="w-16 h-16 mx-auto mb-3.5 relative">
                <div class="w-16 h-16 rounded-2xl bg-amber-400/15 border border-amber-400/35 text-amber-400 flex items-center justify-center text-2xl shadow-[0_0_25px_rgba(251,191,36,0.22)]">
                    <i class="fas fa-crown"></i>
                </div>
                <span class="absolute -top-1 -right-1 px-2 py-0.5 rounded-full bg-purple-600 text-white text-[9px] font-black uppercase tracking-wider border border-purple-300/40 shadow">
                    VIP
                </span>
            </div>

            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-500/15 border border-amber-400/35 text-amber-300 text-[10px] font-black uppercase tracking-widest mb-2.5">
                <i class="fas fa-bolt text-amber-400"></i>
                <span>Upgrade Available &bull; Standard Plan Active</span>
            </div>

            <h2 id="standard-upgrade-modal-title" class="text-xl sm:text-2xl font-black text-white tracking-tight leading-snug">
                Upgrade to Premium Plan
            </h2>

            <p class="text-xs sm:text-sm text-slate-300/90 mt-1.5 max-w-md mx-auto leading-relaxed">
                Hi <span class="font-bold text-white">{{ $upgUser->name ?? 'Candidate' }}</span>! Upgrade from <strong class="text-sky-300">Standard</strong> for just <strong class="text-amber-300">₹500</strong> and unlock priority shortlisting, extended validity, and direct school support.
            </p>
        </div>

        {{-- Standard vs Premium Highlight --}}
        <div class="relative z-10 mt-5 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
            <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-4 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-2 border-b border-white/10">
                        <span class="font-bold uppercase tracking-wider text-slate-400 text-[10px]">Current Plan</span>
                        <span class="px-2 py-0.5 rounded-full bg-sky-500/15 text-sky-300 border border-sky-400/30 text-[10px] font-bold">Standard</span>
                    </div>
                    <ul class="space-y-2 mt-3 text-slate-300 font-medium">
                        <li class="flex items-center gap-2">
                            <i class="fas fa-check text-slate-400 text-[10px] w-3.5 text-center"></i>
                            <span>3 Months Validity (Up to 2 Apps)</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <i class="fas fa-check text-slate-400 text-[10px] w-3.5 text-center"></i>
                            <span>Standard Processing</span>
                        </li>
                        <li class="flex items-center gap-2 text-slate-500">
                            <i class="fas fa-times-circle text-rose-400/80 text-[10px] w-3.5 text-center"></i>
                            <span>Relationship Manager</span>
                        </li>
                        <li class="flex items-center gap-2 text-slate-500">
                            <i class="fas fa-times-circle text-rose-400/80 text-[10px] w-3.5 text-center"></i>
                            <span>Priority Interview Calls</span>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="rounded-2xl border-2 border-amber-400/55 bg-gradient-to-b from-purple-900/35 to-indigo-950/60 p-4 relative shadow-[0_0_24px_rgba(168,85,247,0.2)]">
                <span class="absolute -top-2.5 right-3 px-2.5 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[9px] font-black uppercase tracking-wider shadow">
                    Only ₹500 Upgrade
                </span>
                <div class="flex items-center justify-between pb-2 border-b border-amber-400/20">
                    <span class="font-black uppercase tracking-wider text-amber-300 text-[10px] flex items-center gap-1">
                        <i class="fas fa-crown text-[10px]"></i> Premium Plan
                    </span>
                    <span class="text-sm font-black text-white">₹500</span>
                </div>
                <ul class="space-y-2 mt-3 text-white font-semibold">
                    <li class="flex items-center gap-2">
                        <i class="fas fa-check-circle text-emerald-400 text-[10px] w-3.5 text-center"></i>
                        <span>6 Months Validity (Up to 3 Apps)</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <i class="fas fa-check-circle text-emerald-400 text-[10px] w-3.5 text-center"></i>
                        <span>Same-day Verification &amp; Priority</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <i class="fas fa-check-circle text-emerald-400 text-[10px] w-3.5 text-center"></i>
                        <span>Dedicated Relationship Manager</span>
                    </li>
                    <li class="flex items-center gap-2 text-amber-200">
                        <i class="fas fa-star text-amber-400 text-[10px] w-3.5 text-center"></i>
                        <span>WhatsApp, Call &amp; Early Job Access</span>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Action CTAs --}}
        <div class="relative z-10 mt-5 flex flex-col gap-2.5">
            <form action="{{ route('candidate.payment.process') }}" method="POST" class="m-0">
                @csrf
                <input type="hidden" name="plan" value="upgrade">
                <button type="submit"
                        style="background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); color: #020617;"
                        class="w-full py-3.5 px-6 rounded-2xl bg-amber-400 hover:brightness-105 font-black text-sm text-center shadow-[0_8px_25px_rgba(245,158,11,0.38)] flex items-center justify-center gap-2 transition-all transform hover:scale-[1.01] active:scale-[0.99] cursor-pointer">
                    <i class="fas fa-crown text-xs"></i>
                    <span>Upgrade to Premium Now &bull; ₹500</span>
                    <i class="fas fa-arrow-right text-xs"></i>
                </button>
            </form>

            <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-1">
                <a href="{{ route('candidate.payment.show') }}"
                   class="text-xs font-bold text-sky-300 hover:text-white hover:underline inline-flex items-center gap-1.5 py-1">
                    <span>View Plan &amp; Payment Details</span>
                    <i class="fas fa-external-link-alt text-[9px]"></i>
                </a>

                <button type="button"
                        @click="close()"
                        class="text-xs text-slate-400 hover:text-white font-semibold py-1 px-2 rounded-lg hover:bg-white/5 transition-colors cursor-pointer">
                    Maybe Later &bull; Keep Standard Plan
                </button>
            </div>
        </div>
    </div>
</div>
@endif
