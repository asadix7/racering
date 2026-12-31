<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AsyncFormResponse
{
    public static function success(Request $request, RedirectResponse $redirect, string $message = 'عملیات با موفقیت ثبت شد.', ?string $relativeUrl = null): RedirectResponse|JsonResponse
    {
        if (!$request->expectsJson() || $request->header('X-Async-Form') !== '1') {
            return $redirect;
        }

        return response()->json([
            'notice' => $request->session()->pull('team_notice') ?? $message,
            'url' => $relativeUrl ?? $redirect->getTargetUrl(),
        ])->header('Cache-Control', 'private, no-store')->header('X-Async-Form', '1');
    }
}
