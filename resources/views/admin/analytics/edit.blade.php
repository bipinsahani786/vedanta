@extends('layouts.admin')

@section('title', 'Google Analytics & Tag Manager')
@section('subtitle', 'Add your GTM Container ID or GA4 Measurement ID to automatically apply tracking across public pages.')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium flex items-center gap-2">
            <i class="fas fa-check-circle text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm">
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $hasValidGtm = \App\Models\SiteSetting::isValidGtmId($gtmContainerId);
        $hasValidGa4 = \App\Models\SiteSetting::isValidGa4Id($ga4MeasurementId);
        $isActive = $analyticsEnabled && ($hasValidGtm || $hasValidGa4);
    @endphp

    <div class="bg-card-bg rounded-2xl border border-card-border shadow-xl overflow-hidden">
        <div class="px-6 py-5 border-b border-card-border flex items-center justify-between gap-4 bg-secondary-bg/40">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-sky-500/15 text-sky-400 flex items-center justify-center text-xl">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div>
                    <h3 class="font-bold text-text-main text-base">Google Analytics &amp; GTM Settings</h3>
                    <p class="text-xs text-text-dark/70">Injects GTM and/or GA4 tags automatically into the website &lt;head&gt; and &lt;body&gt;.</p>
                </div>
            </div>
            @if($isActive)
                <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-extrabold uppercase tracking-wider">Active</span>
            @else
                <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-extrabold uppercase tracking-wider">Inactive</span>
            @endif
        </div>

        <form action="{{ route('admin.analytics-settings.update') }}" method="POST" class="p-6 space-y-6">
            @csrf
            @method('PUT')

            <div class="flex items-center justify-between p-4 rounded-xl bg-secondary-bg/60 border border-card-border">
                <div>
                    <div class="text-sm font-bold text-text-main">Enable Tracking on Website</div>
                    <p class="text-xs text-text-dark/70 mt-0.5">Turn this OFF anytime to pause GTM and GA4 scripts without deleting your IDs.</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                    <input type="checkbox" name="analytics_enabled" value="1" class="sr-only peer" {{ old('analytics_enabled', $analyticsEnabled) ? 'checked' : '' }}>
                    <div class="w-12 h-6 bg-slate-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                </label>
            </div>

            <div>
                <label for="gtm_container_id" class="block text-xs font-bold text-text-dark uppercase tracking-wider mb-2">
                    Google Tag Manager (GTM) Container ID
                </label>
                <input type="text"
                       id="gtm_container_id"
                       name="gtm_container_id"
                       value="{{ old('gtm_container_id', $gtmContainerId) }}"
                       placeholder="GTM-XXXXXXX"
                       class="w-full bg-secondary-bg border border-card-border rounded-xl px-4 py-3 text-sm text-text-main font-mono uppercase focus:outline-none focus:ring-2 focus:ring-accent-blue/40 focus:border-accent-blue transition-all">
                <p class="text-xs text-text-dark/70 mt-2 leading-relaxed">
                    <i class="fas fa-info-circle text-accent-blue mr-1"></i>
                    Recommended if you manage GA4, Google Ads, or Meta Pixel inside Tag Manager. Automatically adds both the <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 font-semibold">&lt;head&gt;</code> script and <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 font-semibold">&lt;body&gt;</code> noscript tag.
                </p>
            </div>

            <div>
                <label for="ga4_measurement_id" class="block text-xs font-bold text-text-dark uppercase tracking-wider mb-2">
                    Google Analytics 4 (GA4) Measurement ID
                </label>
                <input type="text"
                       id="ga4_measurement_id"
                       name="ga4_measurement_id"
                       value="{{ old('ga4_measurement_id', $ga4MeasurementId) }}"
                       placeholder="G-XXXXXXXXXX"
                       class="w-full bg-secondary-bg border border-card-border rounded-xl px-4 py-3 text-sm text-text-main font-mono uppercase focus:outline-none focus:ring-2 focus:ring-accent-blue/40 focus:border-accent-blue transition-all">
                <p class="text-xs text-text-dark/70 mt-2 leading-relaxed">
                    <i class="fas fa-lightbulb text-amber-400 mr-1"></i>
                    Note: If your GA4 tag is already firing inside GTM above, leave this blank to avoid double-counting pageviews.
                </p>
            </div>

            <div>
                <label for="google_site_verification" class="block text-xs font-bold text-text-dark uppercase tracking-wider mb-2">
                    Google Search Console Verification (Optional)
                </label>
                <input type="text"
                       id="google_site_verification"
                       name="google_site_verification"
                       value="{{ old('google_site_verification', $googleSiteVerification) }}"
                       placeholder="Verification code or full <meta name='google-site-verification' ...> tag"
                       class="w-full bg-secondary-bg border border-card-border rounded-xl px-4 py-3 text-sm text-text-main font-mono focus:outline-none focus:ring-2 focus:ring-accent-blue/40 focus:border-accent-blue transition-all">
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <button type="submit"
                        class="px-6 py-3 rounded-xl bg-accent-blue hover:bg-blue-600 text-white font-bold text-sm shadow-lg shadow-blue-500/20 transition-all flex items-center gap-2">
                    <i class="fas fa-save"></i> Save &amp; Apply Settings
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
