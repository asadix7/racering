<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Carbon;
use Morilog\Jalali\Jalalian;

final class TeamWalletDashboardController extends Controller
{
    public function show(Request $request, string $publicId): Response
    {
        abort_unless(config('teams.dashboard_enabled'), 404);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::forUser($actor)->authorize('accessDashboard', Team::class);

        $team = Team::query()->where('public_id', $publicId)->firstOrFail();
        // Preserve the existing wallet JSON read contract; never authorize from client input.
        Gate::forUser($actor)->authorize('view', $team);

        // A single ledger entry contains both post-operation balances.
        // Read a bounded chronological snapshot, not independently changing aggregates.
        $entries = DB::table('team_wallet_entries')
            ->where('team_id', $team->id)
            ->orderByDesc('id')
            ->limit(12)
            ->get(['id', 'kind', 'amount', 'available_after', 'reserved_after', 'created_at']);

        $latest = $entries->first();
        $available = (int) ($latest->available_after ?? 0);
        $reserved = (int) ($latest->reserved_after ?? 0);
        $points = $entries->reverse()->values()->map(static fn ($entry): array => [
            'label' => Jalalian::fromCarbon(Carbon::parse($entry->created_at))->format('m/d H:i'),
            'value' => (int) $entry->available_after,
        ])->all();

        $revenue = app(\App\Services\Team\Finance\MembershipHistoryView::class)->revenue($actor, $team);
        $theme = $request->query('theme') === 'dark' ? 'dark' : 'light';

        return response()->view('modern.teams.finance.wallet-dashboard', compact(
            'team', 'available', 'reserved', 'entries', 'points', 'theme', 'revenue'
        ))->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'X-Async-Fragment')
            ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }
}
