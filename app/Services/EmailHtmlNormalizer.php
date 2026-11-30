<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;

class EmailHtmlNormalizer
{
    /**
     * Strip transient editor-only attributes/elements before persisting to database.
     */
    public static function cleanForStorage(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        // Remove transient editor attributes without altering inline CSS or legacy structures.
        $html = preg_replace('/\s(?:contenteditable|data-email-selected|data-email-block|data-editor-temp|spellcheck|draggable)=["\'][^"\']*["\']/i', '', $html) ?? $html;

        // Remove editor-injected UI overlay elements if accidentally serialized.
        $html = preg_replace('/<([a-z0-9]+)\b[^>]*data-email-editor-ui=["\']1["\'][^>]*>.*?<\/\1>/is', '', $html) ?? $html;

        return trim($html);
    }

    /**
     * Normalize HTML for outbound email delivery and inbox-faithful preview.
     * Existing seeded full-container/full-HTML templates retain their exact structure.
     */
    public static function forDelivery(?string $html): string
    {
        $html = self::cleanForStorage($html);
        if ($html === '') {
            return '';
        }

        $html = self::absolutizeMediaUrls($html);
        $html = self::inlineEmailSemantics($html);

        if (self::isSelfContainedEmailDocument($html)) {
            return $html;
        }

        return self::wrapInEmailShell($html);
    }

    /**
     * Detect full HTML documents or self-contained card templates (such as seeded lifecycle templates)
     * so we never double-wrap existing production email layouts.
     */
    public static function isSelfContainedEmailDocument(string $html): bool
    {
        return (bool) preg_match('/(<!doctype\s+html\b|<html\b|<body\b|max-width\s*:\s*(?:5\d\d|6\d\d|7\d\d|8\d\d)px)/i', $html);
    }

    /**
     * Sample dynamic tag values used by Live Preview and Send Test Email.
     */
    public static function sampleReplacements(?string $testRecipientEmail = null): array
    {
        $email = $testRecipientEmail ?: 'rahul.sharma@example.com';

        return [
            '{name}' => 'Rahul Sharma',
            '[name]' => 'Rahul Sharma',
            '{candidate_name}' => 'Rahul Sharma',
            '[candidate_name]' => 'Rahul Sharma',
            '{email}' => $email,
            '[email]' => $email,
            '{phone}' => '+91 9876543210',
            '[phone]' => '+91 9876543210',
            '{category}' => 'PGT',
            '[category]' => 'PGT',
            '{subject}' => 'Mathematics',
            '[subject]' => 'Mathematics',
            '{plan_type}' => 'Premium',
            '[plan_type]' => 'Premium',
            '{invoice_number}' => 'INV-SC-00102',
            '[invoice_number]' => 'INV-SC-00102',
            '{payment_amount}' => '5,000.00',
            '[payment_amount]' => '5,000.00',
            '{amount}' => '5,000.00',
            '[amount]' => '5,000.00',
            '{invoice_amount}' => '5,000.00',
            '[invoice_amount]' => '5,000.00',
            '{service_charge}' => '5,000.00',
            '[service_charge]' => '5,000.00',
            '{service_charge_amount}' => '5,000.00',
            '[service_charge_amount]' => '5,000.00',
            '{pending_amount}' => '0.00',
            '[pending_amount]' => '0.00',
            '{due_date}' => now()->addDays(7)->format('M d, Y'),
            '[due_date]' => now()->addDays(7)->format('M d, Y'),
            '{status}' => 'Active',
            '[status]' => 'Active',
            '{company_name}' => 'Delhi Public School',
            '[company_name]' => 'Delhi Public School',
            '{school_name}' => 'Delhi Public School',
            '[school_name]' => 'Delhi Public School',
            '{job_title}' => 'PGT Mathematics Teacher',
            '[job_title]' => 'PGT Mathematics Teacher',
            '{interview_date}' => now()->addDays(2)->format('l, F j, Y \a\t 11:00 A'),
            '[interview_date]' => now()->addDays(2)->format('l, F j, Y \a\t 11:00 A'),
            '{interview_link}' => url('/candidate/applications'),
            '[interview_link]' => url('/candidate/applications'),
            '{remarks}' => 'Please join 10 minutes before your scheduled slot.',
            '[remarks]' => 'Please join 10 minutes before your scheduled slot.',
            '{action_url}' => url('/candidate/dashboard'),
            '[action_url]' => url('/candidate/dashboard'),
        ];
    }

    /**
     * Convert root-relative URLs (e.g. /storage/... or /images/...) into full public URLs
     * so images load inside external mail clients like Gmail and Outlook.
     */
    private static function absolutizeMediaUrls(string $html): string
    {
        return preg_replace_callback(
            '/\b(src|poster|background)=("|\')([^"\']+)\2/i',
            function (array $matches): string {
                $attr = $matches[1];
                $quote = $matches[2];
                $src = trim($matches[3]);

                if ($src === '' || str_starts_with($src, 'http://') || str_starts_with($src, 'https://') || str_starts_with($src, 'data:') || str_starts_with($src, 'cid:')) {
                    return "{$attr}={$quote}{$src}{$quote}";
                }

                if (str_starts_with($src, '//')) {
                    return "{$attr}={$quote}https:{$src}{$quote}";
                }

                if (str_starts_with($src, '/') || str_starts_with($src, 'storage/') || str_starts_with($src, 'images/')) {
                    $abs = url('/' . ltrim($src, '/'));
                    return "{$attr}={$quote}{$abs}{$quote}";
                }

                return "{$attr}={$quote}{$src}{$quote}";
            },
            $html
        ) ?? $html;
    }

    /**
     * Translate editor layout semantics & CKEditor helper classes into inline CSS & HTML attributes
     * supported reliably across Gmail, Outlook, and Apple Mail.
     */
    private static function inlineEmailSemantics(string $html): string
    {
        if (preg_match('/^\s*(?:<!doctype\s+html|<html\b)/i', $html)) {
            return $html;
        }

        // Fast path: only parse DOM when fragment might need inline image/table/quote normalization
        if (! preg_match('/<(img|figure|table|blockquote|hr)\b/i', $html)) {
            return $html;
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<div id="__email_norm_root__">' . $html . '</div>';
        $loaded = $dom->loadHTML(
            mb_encode_numericentity($wrapped, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8'),
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $loaded) {
            return $html;
        }

        $xpath = new DOMXPath($dom);

        // Convert legacy CKEditor <figure class="image ..."> into email-safe inline block/alignment
        $figures = $xpath->query('//figure[contains(@class, "image")]');
        if ($figures) {
            foreach ($figures as $fig) {
                if (! ($fig instanceof \DOMElement)) {
                    continue;
                }
                $cls = ' ' . $fig->getAttribute('class') . ' ';
                $style = trim($fig->getAttribute('style'));
                $img = null;
                foreach ($fig->getElementsByTagName('img') as $candidateImg) {
                    $img = $candidateImg;
                    break;
                }

                if (str_contains($cls, ' image-style-align-right ') || str_contains($cls, ' image-style-side ')) {
                    $style = self::mergeInlineCss($style, 'float: right; margin: 0 0 12px 16px; text-align: right;');
                } elseif (str_contains($cls, ' image-style-align-left ')) {
                    $style = self::mergeInlineCss($style, 'float: left; margin: 0 16px 12px 0; text-align: left;');
                } elseif (str_contains($cls, ' image-style-align-center ')) {
                    $style = self::mergeInlineCss($style, 'margin: 12px auto; text-align: center; display: block;');
                } else {
                    $style = self::mergeInlineCss($style, 'margin: 12px 0;');
                }

                $fig->setAttribute('style', $style);
                if ($img && preg_match('/width\s*:\s*([^;]+)/i', $style, $wm)) {
                    $wVal = trim($wm[1]);
                    $imgStyle = self::mergeInlineCss($img->getAttribute('style'), "width: {$wVal}; max-width: 100%; height: auto;");
                    $img->setAttribute('style', $imgStyle);
                    if (preg_match('/^(\d+)px$/i', $wVal, $pxM)) {
                        $img->setAttribute('width', $pxM[1]);
                    }
                }
            }
        }

        // Ensure every <img> carries max-width:100%, auto height fallback, and Outlook numeric width attribute
        $imgs = $xpath->query('//img');
        if ($imgs) {
            foreach ($imgs as $img) {
                if (! ($img instanceof \DOMElement)) {
                    continue;
                }
                $style = $img->getAttribute('style');
                $missingHeight = ! preg_match('/\bheight\s*:/i', $style);
                $missingMaxW = ! preg_match('/\bmax-width\s*:/i', $style);
                $extras = 'border: 0;';
                if ($missingMaxW) {
                    $extras .= ' max-width: 100%;';
                }
                if ($missingHeight) {
                    $extras .= ' height: auto;';
                }
                $img->setAttribute('style', self::mergeInlineCss($style, $extras));

                if (! $img->hasAttribute('width') && preg_match('/(?:^|;)\s*width\s*:\s*(\d+)px\b/i', $style, $wm)) {
                    $img->setAttribute('width', $wm[1]);
                }
                if (! $img->hasAttribute('height') && preg_match('/(?:^|;)\s*height\s*:\s*(\d+)px\b/i', $style, $hm)) {
                    $img->setAttribute('height', $hm[1]);
                }
            }
        }

        // Apply email-safe inline defaults to bare <blockquote> elements
        $quotes = $xpath->query('//blockquote');
        if ($quotes) {
            foreach ($quotes as $q) {
                if (! ($q instanceof \DOMElement)) {
                    continue;
                }
                $style = $q->getAttribute('style');
                if (! preg_match('/border-left/i', $style)) {
                    $q->setAttribute('style', self::mergeInlineCss(
                        $style,
                        'margin: 14px 0; padding: 12px 16px; border-left: 4px solid #2563eb; background-color: #f8fafc; color: #334155;'
                    ));
                }
            }
        }

        // Apply email-safe defaults to bare <hr> dividers
        $hrs = $xpath->query('//hr');
        if ($hrs) {
            foreach ($hrs as $hr) {
                if (! ($hr instanceof \DOMElement)) {
                    continue;
                }
                if (! $hr->hasAttribute('style')) {
                    $hr->setAttribute('style', 'border: 0; border-top: 1px solid #e2e8f0; margin: 20px 0;');
                }
            }
        }

        // Ensure data tables have border-collapse and readable cell padding unless explicitly styled
        $tables = $xpath->query('//table');
        if ($tables) {
            foreach ($tables as $tbl) {
                if (! ($tbl instanceof \DOMElement)) {
                    continue;
                }
                if (strtolower($tbl->getAttribute('role')) === 'presentation') {
                    continue;
                }
                $tblStyle = $tbl->getAttribute('style');
                if (! preg_match('/border-collapse/i', $tblStyle)) {
                    $tbl->setAttribute('style', self::mergeInlineCss($tblStyle, 'border-collapse: collapse; max-width: 100%;'));
                }
            }
        }

        $root = $dom->getElementById('__email_norm_root__');
        if (! $root) {
            return $html;
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out) !== '' ? $out : $html;
    }

    private static function mergeInlineCss(string $existing, string $append): string
    {
        $existing = trim($existing);
        $append = trim($append);
        if ($existing === '') {
            return $append;
        }
        if (! str_ends_with($existing, ';')) {
            $existing .= ';';
        }

        return $existing . ' ' . $append;
    }

    private static function wrapInEmailShell(string $innerHtml): string
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0;padding:0;background-color:#f4f6f9;-webkit-font-smoothing:antialiased;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f4f6f9;width:100%;border-collapse:collapse;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="640" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:640px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;border-collapse:separate;">
                    <tr>
                        <td style="padding:28px 28px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.65;color:#1e293b;text-align:left;word-wrap:break-word;">
                            {$innerHtml}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }
}
