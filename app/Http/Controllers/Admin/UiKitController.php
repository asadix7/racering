<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;

class UiKitController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->isSuperAdmin()
            && !$actor->trashed() && !$actor->inactive && !$actor->isFullyBlocked(), 403);

        $theme = $request->query('theme') === 'dark' ? 'dark' : 'light';
        $date = now();
        $expiresAt = $date->copy()->addMinutes(5)->toIso8601String();
        $paginator = new LengthAwarePaginator(['sample'], 3, 1, 1, [
            'path' => route('admin.ui-kit'),
            'query' => ['theme' => $theme],
        ]);
        $adminPreview = true;

        return response()->view('modern.gallery.component-gallery', compact('theme', 'date', 'expiresAt', 'paginator', 'adminPreview'))
            ->header('Cache-Control', 'private, no-store');
    }
}
