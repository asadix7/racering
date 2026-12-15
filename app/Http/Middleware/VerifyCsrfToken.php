<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array
     */
    protected $except = [
        'api/*',
        'callback/*',
    ];

    public function inExceptArray($request)
    {
        // These are session-authenticated web routes, not the token-based API.
        if ($request->routeIs('api.pay', 'api.pay.orders', 'competitions.single.action')) {
            return false;
        }

        return parent::inExceptArray($request);
    }
}
