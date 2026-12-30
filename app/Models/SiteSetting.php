<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SiteSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, $default = null)
    {
        try {
            if (! Schema::hasTable('site_settings')) {
                return $default;
            }

            $record = static::where('key', $key)->first();

            return $record ? $record->value : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public static function setValue(string $key, $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    /**
     * Validate and return the active WhatsApp Channel URL if enabled and properly formatted.
     */
    public static function getActiveWhatsAppChannelUrl(): ?string
    {
        $enabled = static::getValue('whatsapp_channel_enabled', '0');
        if ($enabled !== '1') {
            return null;
        }

        $url = trim((string) static::getValue('whatsapp_channel_url', ''));

        return static::isValidWhatsAppChannelUrl($url) ? $url : null;
    }

    public static function isValidWhatsAppChannelUrl(?string $url): bool
    {
        if (empty($url)) {
            return false;
        }

        $trimmed = trim($url);

        return (bool) preg_match('/^https:\/\/(www\.)?whatsapp\.com\/channel\/[A-Za-z0-9_-]+(\/.*|\?.*)?$/i', $trimmed);
    }

    public static function isValidGtmId(?string $id): bool
    {
        if (empty($id)) {
            return false;
        }

        return (bool) preg_match('/^GTM-[A-Z0-9]{4,16}$/i', trim($id));
    }

    public static function isValidGa4Id(?string $id): bool
    {
        if (empty($id)) {
            return false;
        }

        return (bool) preg_match('/^G-[A-Z0-9]{4,16}$/i', trim($id));
    }

    /**
     * Return validated Google Tag Manager, GA4, and Search Console settings.
     *
     * @return array{enabled: bool, gtm_id: ?string, ga4_id: ?string, site_verification: ?string}
     */
    public static function getTrackingSettings(): array
    {
        $defaults = [
            'enabled' => false,
            'gtm_id' => null,
            'ga4_id' => null,
            'site_verification' => null,
        ];

        try {
            if (! Schema::hasTable('site_settings')) {
                return $defaults;
            }

            $rows = static::whereIn('key', [
                'analytics_enabled',
                'gtm_container_id',
                'ga4_measurement_id',
                'google_site_verification',
            ])->pluck('value', 'key');

            $enabled = ($rows->get('analytics_enabled', '1') ?? '1') === '1';
            $rawGtm = strtoupper(trim((string) ($rows->get('gtm_container_id') ?? '')));
            $rawGa4 = strtoupper(trim((string) ($rows->get('ga4_measurement_id') ?? '')));
            $rawVerify = trim((string) ($rows->get('google_site_verification') ?? ''));

            return [
                'enabled' => $enabled,
                'gtm_id' => static::isValidGtmId($rawGtm) ? $rawGtm : null,
                'ga4_id' => static::isValidGa4Id($rawGa4) ? $rawGa4 : null,
                'site_verification' => $rawVerify !== '' ? $rawVerify : null,
            ];
        } catch (\Throwable $e) {
            return $defaults;
        }
    }
}
