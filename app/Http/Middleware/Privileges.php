<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

class Privileges
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login')->withErrors(['error' => 'ابتدا وارد حساب خود شوید.']);
        }

        $route = $request->route();
        $name = $route->getName();
        if (!$user->isAdmin() || $user->isSuperAdmin() || $name === 'admin.home') {
            return $next($request);
        }

        try {
            if ($name && $user->hasPermissionTo($name)) {
                return $next($request);
            }
        } catch (PermissionDoesNotExist $exception) {
            // Unlabelled dashboard routes are also available to regular users.
            if ($request->is('dashboard', 'dashboard/*') && !isset($route->defaults['roleLabel'])) {
                return $next($request);
            }

            Log::channel('missing_permissions')->info("Missing permission: {$name}");
        }

        return redirect()->route('admin.home')->withErrors(['error' => 'شما دسترسی لازم را ندارید.']);
    }
}
