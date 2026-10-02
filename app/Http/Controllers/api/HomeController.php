<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Competition\Competition;
use App\Models\Console;
use App\Models\FrozenAssets;
use App\Models\Game;
use App\Models\Options;
use App\Enums\StatisticsReports;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class HomeController extends Controller
{
    public function index(): JsonResponse
    {
        $themeOptions = json_decode(
            Options::firstWhere('key', 'themeOptions')->value ?? '{}',
            true
        );

        $frozenAssets = FrozenAssets::where('type', 'as_award')->sum('amount');

        $statisticsDisplayStatus = $themeOptions['home']['statisticsDisplayStatus'] ?? 0;

        $statistics = [];

        if ($statisticsDisplayStatus) {
            $statisticsReports = $themeOptions['home']['statisticsReports'] ?? [];

            foreach (StatisticsReports::cases() as $report) {
                $id = $report->value;
                $value = $statisticsReports[$id] ?? 0;

                if ($value == 0) {
                    $value = $report->getCount();
                }

                $statistics[] = [
                    'id'    => $id,
                    'title' => $report->label(),
                    'count' => $value,
                ];
            }
        }

        $consoles = Console::whereNotNull('icon')
            ->take(12)
            ->get();

        $competitions = [
            'all' => Competition::where('is_public', 1)
                ->where('publish', 1)
                ->where('status', '<>', 4)
                ->latest()
                ->take(7)
                ->get(),

            'in_progress' => Competition::where('is_public', 1)
                ->where('publish', 1)
                ->where('status', 3)
                ->latest()
                ->take(7)
                ->get(),

            'soon' => Competition::where('is_public', 1)
                ->where('publish', 1)
                ->whereIn('status', [1, 2])
                ->latest()
                ->take(7)
                ->get(),
        ];

        $playersFrom = Game::whereIn(
            'id',
            (array) config('app.theme.home.bestPlayers.from')
        )->get();

        return response()->json([
            'success' => true,
            'data' => [
                'consoles'     => $consoles,
                'statistics'   => $statistics,
                'competitions' => $competitions,
                'themeOptions' => $themeOptions['home']['support'] ?? [],
                'playersFrom'  => $playersFrom,
                'frozenAssets' => $frozenAssets,
            ],
        ]);
    }

}
