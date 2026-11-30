<!-- WhatsApp Quick Lead Capture Modal (Syncs to Contact CRM & Kraya AI before opening WhatsApp) -->
<div id="waLeadModal"
     class="fixed inset-0 hidden items-center justify-center p-3 sm:p-4 bg-slate-950/75 backdrop-blur-sm opacity-0 transition-opacity duration-300"
     style="z-index: 100000;"
     role="dialog"
     aria-modal="true"
     aria-labelledby="waLeadModalTitle">
    <div id="waLeadDialog"
         class="bg-white rounded-2xl shadow-2xl shadow-slate-950/50 w-full max-w-[440px] max-h-[92vh] overflow-y-auto relative transform scale-95 transition-transform duration-300 border border-slate-200/80 text-left">

        <!-- Close Button -->
        <button type="button"
                id="closeWaLeadModal"
                aria-label="Close WhatsApp Chat modal"
                class="absolute top-3 right-3 w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition-colors z-20 cursor-pointer">
            <i class="fas fa-times text-xs"></i>
        </button>

        <!-- Branded Header -->
        <div class="bg-gradient-to-br from-[#031b4e] via-[#062d7a] to-[#041935] px-5 pt-5 pb-4 text-white relative overflow-hidden">
            <div class="absolute -right-8 -top-8 w-36 h-36 rounded-full bg-[#25D366]/20 blur-2xl pointer-events-none"></div>
            <div class="relative z-10 flex items-center gap-3 pr-8">
                <div class="w-11 h-11 rounded-2xl bg-[#25D366] text-white flex items-center justify-center text-2xl shadow-lg shadow-emerald-950/30 shrink-0">
                    <i class="fab fa-whatsapp"></i>
                </div>
                <div>
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-amber-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#25D366] animate-pulse"></span>
                        Vedanta Placement Agency&reg;
                    </span>
                    <h3 id="waLeadModalTitle" class="text-base sm:text-lg font-extrabold text-white leading-tight m-0">
                        Chat with Us on WhatsApp
                    </h3>
                    <p class="text-[11px] text-blue-100/85 m-0 mt-0.5">
                        Enter your details once so our team can assist you faster.
                    </p>
                </div>
            </div>
        </div>

        <!-- Form View -->
        <div id="waLeadFormWrap" class="p-5 space-y-3.5 bg-white">
            <div id="waLeadErrorBox"
                 class="hidden p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium"></div>

            <form id="waLeadForm" action="{{ route('whatsapp.lead.store') }}" method="POST" class="space-y-3">
                @csrf

                <!-- Inquiry Type -->
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        I am connecting as
                    </label>
                    <div class="grid grid-cols-3 gap-1.5">
                        <label class="cursor-pointer">
                            <input type="radio" name="inquiry_type" value="Candidate / Teacher" checked class="peer sr-only">
                            <span class="block text-center py-2 px-1.5 rounded-xl border border-slate-200 bg-slate-50 text-[11px] font-bold text-slate-600 peer-checked:bg-[#031b4e] peer-checked:text-white peer-checked:border-[#031b4e] transition-all">
                                Teacher
                            </span>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="inquiry_type" value="School / Employer" class="peer sr-only">
                            <span class="block text-center py-2 px-1.5 rounded-xl border border-slate-200 bg-slate-50 text-[11px] font-bold text-slate-600 peer-checked:bg-[#031b4e] peer-checked:text-white peer-checked:border-[#031b4e] transition-all">
                                School
                            </span>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="inquiry_type" value="General Enquiry" class="peer sr-only">
                            <span class="block text-center py-2 px-1.5 rounded-xl border border-slate-200 bg-slate-50 text-[11px] font-bold text-slate-600 peer-checked:bg-[#031b4e] peer-checked:text-white peer-checked:border-[#031b4e] transition-all">
                                Other
                            </span>
                        </label>
                    </div>
                </div>

                <!-- Full Name -->
                <div>
                    <label for="wa_lead_name" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">
                        Full Name <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                            <i class="fas fa-user text-xs"></i>
                        </span>
                        <input type="text"
                               id="wa_lead_name"
                               name="name"
                               required
                               maxlength="255"
                               value="{{ auth()->check() ? auth()->user()->name : '' }}"
                               placeholder="Enter your full name"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-3 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#129aef] focus:ring-2 focus:ring-[#129aef]/20 transition-all">
                    </div>
                </div>

                <!-- WhatsApp Number -->
                <div>
                    <label for="wa_lead_phone" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">
                        WhatsApp Mobile Number <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative flex">
                        <span class="inline-flex items-center px-3 rounded-l-xl border border-r-0 border-slate-200 bg-slate-100 text-slate-700 text-xs font-extrabold select-none">
                            +91
                        </span>
                        <input type="tel"
                               id="wa_lead_phone"
                               name="phone"
                               required
                               maxlength="20"
                               value="{{ auth()->check() ? preg_replace('/^\+?91/', '', (string) auth()->user()->phone) : '' }}"
                               placeholder="10-digit WhatsApp number"
                               class="w-full bg-slate-50 border border-slate-200 rounded-r-xl px-3 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#129aef] focus:ring-2 focus:ring-[#129aef]/20 transition-all">
                    </div>
                </div>

                <!-- Optional Email -->
                <div>
                    <label for="wa_lead_email" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">
                        Email Address <span class="text-slate-400 font-normal normal-case">(Optional)</span>
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                            <i class="fas fa-envelope text-xs"></i>
                        </span>
                        <input type="email"
                               id="wa_lead_email"
                               name="email"
                               maxlength="255"
                               value="{{ auth()->check() ? auth()->user()->email : '' }}"
                               placeholder="you@example.com"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#129aef] focus:ring-2 focus:ring-[#129aef]/20 transition-all">
                    </div>
                </div>

                <!-- Optional Requirement Note -->
                <div>
                    <label for="wa_lead_message" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">
                        How can we help? <span class="text-slate-400 font-normal normal-case">(Optional)</span>
                    </label>
                    <textarea id="wa_lead_message"
                              name="message"
                              rows="2"
                              maxlength="1000"
                              placeholder="E.g., Looking for PGT/TGT job, school hiring, or fee query..."
                              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#129aef] focus:ring-2 focus:ring-[#129aef]/20 transition-all resize-none"></textarea>
                </div>

                <!-- Submit Button -->
                <button type="submit"
                        id="waLeadSubmitBtn"
                        class="w-full py-3 px-4 rounded-xl bg-[#25D366] hover:bg-[#1fb857] text-white font-extrabold text-sm shadow-lg shadow-emerald-600/25 flex items-center justify-center gap-2 transition-all cursor-pointer">
                    <i class="fab fa-whatsapp text-base"></i>
                    <span>Continue to WhatsApp</span>
                    <i class="fas fa-arrow-right text-xs"></i>
                </button>
            </form>

            <div class="pt-1 text-center">
                <a href="https://wa.me/917070938975"
                   target="_blank"
                   rel="noopener noreferrer"
                   data-wa-direct="1"
                   onclick="window.closeWaLeadModal && window.closeWaLeadModal()"
                   class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-500 hover:text-[#031b4e] transition-colors">
                    <span>Skip &amp; open WhatsApp directly</span>
                    <i class="fas fa-external-link-alt text-[9px]"></i>
                </a>
            </div>
        </div>

        <!-- Ready / Confirmation View (Shown immediately after saving lead, guarantees WhatsApp works even if popup-blocked) -->
        <div id="waLeadSuccessWrap" class="hidden p-6 text-center space-y-4 bg-white">
            <div class="w-14 h-14 rounded-2xl bg-emerald-50 border border-emerald-200 text-[#16a34a] flex items-center justify-center text-2xl mx-auto">
                <i class="fas fa-check-circle"></i>
            </div>
            <div>
                <h4 class="text-base font-extrabold text-slate-900 m-0">Details Saved!</h4>
                <p class="text-xs text-slate-600 mt-1 mb-0">
                    Your contact request is registered. Click below if WhatsApp did not open automatically.
                </p>
            </div>
            <a id="waLeadDirectAction"
               href="https://wa.me/917070938975"
               target="_blank"
               rel="noopener noreferrer"
               data-wa-direct="1"
               class="w-full py-3 px-4 rounded-xl bg-[#25D366] hover:bg-[#1fb857] text-white font-extrabold text-sm shadow-lg shadow-emerald-600/25 inline-flex items-center justify-center gap-2 no-underline transition-all">
                <i class="fab fa-whatsapp text-base"></i>
                <span>Open WhatsApp Chat Now</span>
            </a>
            <button type="button"
                    onclick="window.closeWaLeadModal && window.closeWaLeadModal()"
                    class="text-xs font-semibold text-slate-500 hover:text-slate-800 cursor-pointer">
                Close Window
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('waLeadModal');
    const dialog = document.getElementById('waLeadDialog');
    const closeBtn = document.getElementById('closeWaLeadModal');
    const form = document.getElementById('waLeadForm');
    const formWrap = document.getElementById('waLeadFormWrap');
    const successWrap = document.getElementById('waLeadSuccessWrap');
    const errorBox = document.getElementById('waLeadErrorBox');
    const submitBtn = document.getElementById('waLeadSubmitBtn');
    const directAction = document.getElementById('waLeadDirectAction');
    const nameInput = document.getElementById('wa_lead_name');

    if (!modal || !form) return;

    function openWaLeadModal() {
        formWrap.classList.remove('hidden');
        successWrap.classList.add('hidden');
        errorBox.classList.add('hidden');
        errorBox.textContent = '';

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        requestAnimationFrame(() => {
            modal.classList.remove('opacity-0');
            if (dialog) {
                dialog.classList.remove('scale-95');
                dialog.classList.add('scale-100');
            }
        });

        setTimeout(() => {
            if (nameInput && !nameInput.value) {
                nameInput.focus();
            }
        }, 120);
    }

    function closeWaLeadModal() {
        modal.classList.add('opacity-0');
        if (dialog) {
            dialog.classList.remove('scale-100');
            dialog.classList.add('scale-95');
        }
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }, 250);
    }

    window.openWaLeadModal = openWaLeadModal;
    window.closeWaLeadModal = closeWaLeadModal;

    if (closeBtn) {
        closeBtn.addEventListener('click', closeWaLeadModal);
    }

    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            closeWaLeadModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeWaLeadModal();
        }
    });

    // Intercept normal left clicks on direct wa.me chat links to capture lead cleanly before WhatsApp opens
    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
            return;
        }
        const anchor = e.target.closest('a[href*="wa.me/917070938975"]');
        if (!anchor || anchor.dataset.waDirect === '1') {
            return;
        }
        e.preventDefault();
        openWaLeadModal();
    });

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        errorBox.classList.add('hidden');
        errorBox.textContent = '';

        const originalHtml = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Connecting to WhatsApp...</span>';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            const data = await response.json().catch(() => ({}));

            if (response.ok && data && data.whatsapp_url) {
                if (directAction) {
                    directAction.href = data.whatsapp_url;
                }
                formWrap.classList.add('hidden');
                successWrap.classList.remove('hidden');

                const opened = window.open(data.whatsapp_url, '_blank', 'noopener,noreferrer');
                if (opened) {
                    setTimeout(closeWaLeadModal, 1200);
                }
            } else {
                let errMsg = (data && data.message) ? data.message : 'Please check your name and valid 10-digit WhatsApp number.';
                if (data && data.errors) {
                    const firstKey = Object.keys(data.errors)[0];
                    if (firstKey && Array.isArray(data.errors[firstKey]) && data.errors[firstKey][0]) {
                        errMsg = data.errors[firstKey][0];
                    }
                }
                errorBox.textContent = errMsg;
                errorBox.classList.remove('hidden');
            }
        } catch (err) {
            errorBox.textContent = 'Connection error. Please try again or use direct WhatsApp below.';
            errorBox.classList.remove('hidden');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalHtml;
        }
    });
})();
</script>
