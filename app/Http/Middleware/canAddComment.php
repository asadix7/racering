<?php

namespace App\Http\Middleware;

use App\Models\Options;
use Closure;
use Illuminate\Http\Request;

class canAddComment
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $commentsActivate = Options::where('key', "commentsActivate")->first()->value ?? 0;

        if ($commentsActivate != 1) {
            return response()->json(['success' => false, 'message' => 'بخش ارسال نظر غیرفعال شده است، لطفا با پشتیبانی تماس بگیرید.']);
        }

        return $next($request);
    }
}
