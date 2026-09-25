<?php

namespace App\Competition;

final class CompetitionLogLinkNormalizer
{
    /**
     * Make internal links in stored competition-log HTML independent of APP_URL.
     */
    public static function normalize(?string $html): string
    {
        if (is_null($html) || $html === '') {
            return '';
        }

        $normalized = preg_replace_callback(
            '~\b(href\s*=\s*)(["\'])((?:https?:)?//[^"\']+)\2~i',
            static function (array $matches): string {
                $url   = html_entity_decode($matches[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $parts = parse_url($url);

                if (!is_array($parts) || !isset($parts['path']) || !self::isInternalPath($parts['path'])) {
                    return $matches[0];
                }

                $relativeUrl = self::normalizeInternalPath($parts['path']);

                if (isset($parts['query'])) {
                    $relativeUrl .= '?' . $parts['query'];
                }

                if (isset($parts['fragment'])) {
                    $relativeUrl .= '#' . $parts['fragment'];
                }

                return $matches[1]
                    . $matches[2]
                    . htmlspecialchars($relativeUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                    . $matches[2];
            },
            $html
        );

        return $normalized ?? $html;
    }

    private static function isInternalPath(string $path): bool
    {
        return preg_match('~^(?:/(?:t|u)/|/@)~', $path) === 1;
    }

    private static function normalizeInternalPath(string $path): string
    {
        return preg_replace('~^/u/([^/]+)~', '/@$1', $path) ?? $path;
    }
}
