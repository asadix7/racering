<?php

namespace Tests\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Testing\TestResponse;

/** What a page shows and submits, reduced to values that only change when the page changes. */
final class PageFingerprint
{
    /** @return array<string,mixed>|null null unless the response is a 200 HTML page */
    public static function of(TestResponse $response): ?array
    {
        if ($response->getStatusCode() !== 200 || !str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return null;
        }
        $html = (string) $response->getContent();
        if (trim($html) === '') {
            return ['empty' => true];
        }

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($dom);

        $first = fn (string $query) => ($node = $xpath->query($query)->item(0)) ? self::text($node->textContent) : null;

        $forms = [];
        foreach ($xpath->query('//form') as $form) {
            /** @var DOMElement $form */
            $spoofed = $xpath->query('.//input[@name="_method"]/@value', $form)->item(0)?->nodeValue;
            $forms[] = strtoupper($spoofed ?: ($form->getAttribute('method') ?: 'GET')) . ' ' . self::url($form->getAttribute('action'));
        }

        $assets = [];
        foreach ($xpath->query('//script/@src | //link[@rel="stylesheet"]/@href') as $attribute) {
            $url = self::url(strtok($attribute->nodeValue, '?') ?: '');
            if (str_starts_with($url, '/')) {
                $assets[] = $url;
            }
        }

        $links = $xpath->query('//a[@href]')->length;

        $html = $xpath->query('//html')->item(0);
        $main = $xpath->query('//main')->item(0) ?? $xpath->query('//body')->item(0);
        $text = '';
        if ($main) {
            $visible = './/text()[not(ancestor::script or ancestor::style or ancestor::svg or ancestor::noscript or ancestor::template)]';
            foreach ($xpath->query($visible, $main) as $node) {
                $text .= ' ' . $node->nodeValue;
            }
        }

        return [
            'title'  => $first('//head/title'),
            'dir'    => $html instanceof DOMElement ? ($html->getAttribute('dir') ?: null) : null,
            'h1'     => $first('//h1'),
            'forms'  => self::unique($forms),
            'assets' => self::unique($assets),
            'links'  => $links,
            'text'   => substr(md5(self::text($text)), 0, 12),
        ];
    }

    /** Site URLs become paths; ids that are generated per run are masked. */
    public static function url(string $url): string
    {
        $url = preg_replace('#^https?://localhost(:\d+)?(?=/|\?|$)#', '', trim($url));
        $url = preg_replace('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i', '{uuid}', $url);
        $url = preg_replace('/\b[A-Za-z0-9]{32,}\b/', '{token}', $url);

        return $url === '' ? '/' : $url;
    }

    /** Whitespace collapsed; numbers (and therefore prices), Jalali dates and "5 seconds ago" phrases masked. */
    private static function text(string $text): string
    {
        $text = preg_replace('/[0-9۰-۹٠-٩]+([.,:\/٬،-][0-9۰-۹٠-٩]+)*/u', '#', $text) ?? $text;

        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);

        // Some pages print today's date from the real clock; weekday and month names change with it.
        $weekday = '(?:(?:یک|دو|سه|چهار|پنج)[ \x{200C}]?شنبه|شنبه|جمعه)';
        $month = '(?:فروردین|اردیبهشت|خرداد|تیر|مرداد|شهریور|مهر|آبان|آذر|دی|بهمن|اسفند)';
        $text = preg_replace("/(?:{$weekday}،? )?# {$month}(?!\\p{L})(?: #){0,2}/u", '{date}', $text) ?? $text;

        // Relative times follow the real clock in places the test clock does not reach.
        return preg_replace('/# (?:ثانیه|دقیقه|ساعت|روز|هفته|ماه|سال) (?:قبل|پیش|بعد|دیگر)|(?<!\p{L})الان(?!\p{L})/u', '{when}', $text) ?? $text;
    }

    private static function unique(array $values): array
    {
        $values = array_values(array_unique($values));
        sort($values);

        return $values;
    }
}
