<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use App\Services\AntiSpamService;
use App\Services\Team\TeamFollowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class TeamFollowController extends Controller
{
    public function store(Request $request, string $publicId, TeamFollowService $follows, AntiSpamService $spam): JsonResponse
    {
        abort_unless(config('teams.public_enabled'), 404);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::forUser($actor)->authorize('accessDashboard', Team::class);
        abort_unless(preg_match('/\\A[0-9A-HJKMNP-TV-Z]{26}\\z/iD', $publicId), 404);
        $data = $request->validate(['following' => ['required', 'boolean']]);

        // Reuse the shared follow quota, not its toggle-specific duplicate fingerprint.
        // Explicit-state retries are safe and must not accidentally invert the action.
        $allowed = $spam->check('follows', $request);
        if (!$allowed['ok']) {
            return response()->json(['message' => $allowed['msg']], 429)
                ->header('Retry-After', (string) $allowed['retry_after'])->header('Cache-Control', 'private, no-store');
        }

        return response()->json($follows->set($actor, $publicId, (bool) $data['following']))
            ->header('Cache-Control', 'private, no-store');
    }
}
