<?php

namespace App\Support;

use Illuminate\Http\Request;

class LocalRedirect
{
    public static function target(Request $request, $url): ?string
    {
        if (!is_string($url) || $url === '' || preg_match('/[[:cntrl:][:space:]]/', $url) || str_contains($url, '\\')) {
            return null;
        }

        $parts = parse_url($url);
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        if (isset($parts['host']) || isset($parts['scheme'])) {
            $origin = parse_url($request->getSchemeAndHttpHost());
            if (
                strcasecmp($parts['scheme'] ?? '', $origin['scheme']) !== 0
                || strcasecmp($parts['host'] ?? '', $origin['host']) !== 0
                || ($parts['port'] ?? null) !== ($origin['port'] ?? null)
            ) {
                return null;
            }
        }

        $path = $parts['path'] ?? '/';
        $decodedPath = rawurldecode($path);
        if (($url[0] !== '/' && !isset($parts['scheme']))
            || !str_starts_with($decodedPath, '/')
            || str_starts_with($decodedPath, '//')
            || str_contains($decodedPath, "\\")
            || preg_match('/[[:cntrl:]]/', $decodedPath)) {
            return null;
        }

        return $path
            . (isset($parts['query']) ? '?' . $parts['query'] : '')
            . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
    }
}
