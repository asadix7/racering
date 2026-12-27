<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class TeamWalletTransactionsController extends Controller
{
    public function index(Request $request, string $publicId): Response
    {
        abort_unless(config('teams.dashboard_enabled'), 404);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::forUser($actor)->authorize('accessDashboard', Team::class);
        $team = Team::query()->where('public_id', $publicId)->firstOrFail();
        Gate::forUser($actor)->authorize('view', $team);

        $labels = [
            'credit' => 'افزایش موجودی',
            'debit' => 'کاهش موجودی',
            'reserve' => 'رزرو وجه',
            'release' => 'آزادسازی رزرو',
            'capture' => 'مصرف وجه رزروشده',
        ];
        $tones = ['credit' => 'success', 'debit' => 'error', 'reserve' => 'warning', 'release' => 'success', 'capture' => 'neutral'];
        $kind = $request->query('kind', '');
        $q = $request->query('q', '');
        $theme = $request->query('theme') === 'dark' ? 'dark' : 'light';
        abort_unless(is_string($kind) && ($kind === '' || array_key_exists($kind, $labels)), 422);
        abort_unless(is_string($q) && strlen($q) <= 64, 422);
        // Accept Persian/Arabic numerals, but never perform wildcard reference searches.
        $q = trim(strtr($q, array_combine(
            preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY),
            str_split('01234567890123456789')
        )));
        abort_unless($q === '' || preg_match('/\A[0-9]{1,18}\z/D', $q), 422);
        $page = $request->query('page', '1');
        abort_unless(is_string($page) && preg_match('/\A[1-9][0-9]{0,5}\z/D', $page), 422);

        $entries = DB::table('team_wallet_entries')
            ->where('team_id', $team->id)
            ->when($kind !== '', fn ($query) => $query->where('kind', $kind))
            ->when($q !== '', fn ($query) => $query->where('id', (int) $q))
            ->orderByDesc('id')
            ->paginate(25, ['id', 'kind', 'amount', 'available_delta', 'reserved_delta', 'available_after', 'reserved_after', 'created_at'], 'page', (int) $page)
            ->appends(['kind' => $kind, 'q' => $q, 'theme' => $theme]);

        return response()->view('modern.teams.finance.wallet-transactions', compact(
            'team', 'entries', 'labels', 'tones', 'kind', 'q', 'theme'
        ))->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'X-Async-Fragment')
            ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }
}
