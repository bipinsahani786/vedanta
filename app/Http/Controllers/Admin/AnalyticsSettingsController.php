<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class AnalyticsSettingsController extends Controller
{
    public function edit()
    {
        $analyticsEnabled = SiteSetting::getValue('analytics_enabled', '1') === '1';
        $gtmContainerId = (string) SiteSetting::getValue('gtm_container_id', '');
        $ga4MeasurementId = (string) SiteSetting::getValue('ga4_measurement_id', '');
        $googleSiteVerification = (string) SiteSetting::getValue('google_site_verification', '');

        return view('admin.analytics.edit', compact(
            'analyticsEnabled',
            'gtmContainerId',
            'ga4MeasurementId',
            'googleSiteVerification'
        ));
    }

    public function update(Request $request)
    {
        $analyticsEnabled = $request->boolean('analytics_enabled');

        $validated = $request->validate([
            'gtm_container_id' => [
                'nullable',
                'string',
                'max:32',
                function ($attribute, $value, $fail) {
                    $trimmed = strtoupper(trim((string) $value));
                    if ($trimmed !== '' && ! SiteSetting::isValidGtmId($trimmed)) {
                        $fail('GTM Container ID must be in the format GTM-XXXXXXX (letters and numbers only).');
                    }
                },
            ],
            'ga4_measurement_id' => [
                'nullable',
                'string',
                'max:32',
                function ($attribute, $value, $fail) {
                    $trimmed = strtoupper(trim((string) $value));
                    if ($trimmed !== '' && ! SiteSetting::isValidGa4Id($trimmed)) {
                        $fail('GA4 Measurement ID must be in the format G-XXXXXXXXXX (letters and numbers only).');
                    }
                },
            ],
            'google_site_verification' => [
                'nullable',
                'string',
                'max:500',
            ],
        ]);

        $gtmId = strtoupper(trim((string) ($validated['gtm_container_id'] ?? '')));
        $ga4Id = strtoupper(trim((string) ($validated['ga4_measurement_id'] ?? '')));
        $verification = trim((string) ($validated['google_site_verification'] ?? ''));

        // Allow pasting full <meta name="google-site-verification" content="..."> tag
        if ($verification !== '' && preg_match('/content=["\']([^"\']+)["\']/i', $verification, $m)) {
            $verification = trim($m[1]);
        }

        SiteSetting::setValue('analytics_enabled', $analyticsEnabled ? '1' : '0');
        SiteSetting::setValue('gtm_container_id', $gtmId !== '' ? $gtmId : null);
        SiteSetting::setValue('ga4_measurement_id', $ga4Id !== '' ? $ga4Id : null);
        SiteSetting::setValue('google_site_verification', $verification !== '' ? $verification : null);

        return back()->with('success', 'Google Analytics & GTM settings saved and applied to the website.');
    }
}
