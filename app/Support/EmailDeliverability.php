<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\URL;

class EmailDeliverability
{
    public static function logoUrl(): string
    {
        $explicit = trim((string) env('MAIL_LOGO_URL', ''));
        if ($explicit !== '' && filter_var($explicit, FILTER_VALIDATE_URL)) {
            return $explicit;
        }

        $appUrl = rtrim((string) config('app.url', ''), '/');
        $host = strtolower((string) parse_url($appUrl, PHP_URL_HOST));
        $isLocal = $host === ''
            || $host === 'localhost'
            || $host === '127.0.0.1'
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.local');

        if (! $isLocal) {
            return $appUrl . '/images/logo.png';
        }

        return 'https://vedantaplacementagency.in/images/logo.png';
    }

    public static function replyToAddress(): ?Address
    {
        $address = trim((string) (env('MAIL_REPLY_TO_ADDRESS') ?: config('mail.from.address')));
        if (! filter_var($address, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $name = (string) (env('MAIL_REPLY_TO_NAME') ?: config('mail.from.name', config('app.name', 'Vedanta')));

        return new Address($address, $name);
    }

    public static function buildHeaders(?string $unsubscribeUrl = null): Headers
    {
        $text = [];

        if (! empty($unsubscribeUrl)) {
            $replyTo = trim((string) (env('MAIL_REPLY_TO_ADDRESS') ?: config('mail.from.address')));
            $listUnsubscribe = filter_var($replyTo, FILTER_VALIDATE_EMAIL)
                ? "<{$unsubscribeUrl}>, <mailto:{$replyTo}?subject=Unsubscribe>"
                : "<{$unsubscribeUrl}>";

            $text['List-Unsubscribe'] = $listUnsubscribe;
            $text['List-Unsubscribe-Post'] = 'List-Unsubscribe=One-Click';
            $text['Precedence'] = 'bulk';
        }

        return new Headers(text: $text);
    }

    public static function signedUnsubscribeUrl(User $user): string
    {
        return URL::signedRoute('email.unsubscribe', ['user' => $user->id]);
    }

    public static function appendUnsubscribeFooterHtml(string $html, ?string $unsubscribeUrl): string
    {
        if (empty($unsubscribeUrl) || str_contains($html, $unsubscribeUrl)) {
            return $html;
        }

        $escapedUrl = e($unsubscribeUrl);
        $footer = '<div style="margin-top:24px;padding-top:14px;border-top:1px solid #e5e7eb;font-family:Arial,sans-serif;font-size:12px;line-height:1.5;color:#6b7280;text-align:center;">'
            . 'You are receiving this email from Vedanta Placement Agency.<br>'
            . 'If you no longer want bulk updates, <a href="' . $escapedUrl . '" style="color:#2563eb;text-decoration:underline;">unsubscribe here</a>.'
            . '</div>';

        if (stripos($html, '</body>') !== false) {
            return preg_replace('/<\/body>/i', $footer . '</body>', $html, 1) ?: ($html . $footer);
        }

        return $html . $footer;
    }

    public static function htmlToPlainText(string $html, ?string $unsubscribeUrl = null): string
    {
        $clean = preg_replace('/<(style|script)\b[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
        $clean = preg_replace('/<br\s*\/?>/i', "\n", $clean) ?? $clean;
        $clean = preg_replace('/<\/(p|div|h[1-6]|li|tr)>/i', "\n", $clean) ?? $clean;
        $clean = preg_replace('/<a[^>]+href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', '$2 ($1)', $clean) ?? $clean;
        $clean = strip_tags($clean);
        $clean = html_entity_decode($clean, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $clean = preg_replace("/[ \t]+\n/", "\n", $clean) ?? $clean;
        $clean = preg_replace("/\n{3,}/", "\n\n", $clean) ?? $clean;
        $plain = trim($clean);

        if (! empty($unsubscribeUrl) && ! str_contains($plain, $unsubscribeUrl)) {
            $plain .= "\n\n---\nUnsubscribe from bulk emails: {$unsubscribeUrl}";
        }

        return $plain;
    }
}
