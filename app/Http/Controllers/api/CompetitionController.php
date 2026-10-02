<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Competition\Commands\CommandHandler;

use App\Models\Category;
use App\Models\Competition\Competition;
use App\Models\Console;
use App\Models\Game;
use App\Services\CompetitionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;

class CompetitionController extends Controller
{
    public const GALLERY_PER_PAGE       = 7;
    public const LOG_PER_PAGE           = 15;
    public const ANNOUNCEMENTS_PER_PAGE = 6;
    public const COMMENTS_PER_PAGE      = 10;
    private $postPerPage;
    /**
     * @var mixed
     */
private CompetitionService $competitionService;
private CommandHandler $commandHandler;

    public function __construct(CompetitionService $competitionService)
    {
        $this->postPerPage        = config('app.theme.competitions.postPerPage');
        $this->competitionService = $competitionService;

        // استفاده از CommandHandler برای FrontendCommands
        $this->commandHandler = App::make('FrontendCommands');
    }

    public function index(Request $request)
    {
        $query = Competition::where([
            'publish' => 1,
            'is_public' => 1,
        ])->orderByDesc('created_at');

        if ($request->filled('s')) {
            $search = $request->s;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'LIKE', "%$search%")
                    ->orWhere('slug', 'LIKE', "%$search%")
                    ->orWhere('content', 'LIKE', "%$search%");
            });
        }

        if ($request->filled('game_id')) {
            $query->where('game_id', $request->game_id);
        }

        $perPage = $this->postPerPage;
        $competitions = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => [
                'competitions' => $competitions->items(),
                'pagination' => [
                    'current_page' => $competitions->currentPage(),
                    'per_page'     => $competitions->perPage(),
                    'total'        => $competitions->total(),
                    'last_page'    => $competitions->lastPage(),
                ],
                'filters' => [
                    'games'      => Game::where('publish', 1)->get(),
                    'categories' => Category::where('type', morphName(Game::class))->get(),
                    'consoles'   => Console::all(),
                    'priceRange' => [
                        'min' => Competition::min('entry_price'),
                        'max' => Competition::max('entry_price'),
                    ],
                ],
            ],
        ]);
    }

    public function search(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page'        => 'nullable|integer|min:1',
            'game_id'     => 'nullable|integer',
            'type'        => 'nullable|integer',
            'category_id' => 'nullable|integer',
            'priceRange'  => 'nullable|array|size:2',
            'console_id'  => 'nullable|integer',
            'status'      => 'nullable|integer',
            's'           => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->messages()->first(),
            ], 422);
        }

        $query = Competition::where(['publish' => 1, 'is_public' => 1])
            ->orderByDesc('created_at');

        if ($request->filled('console_id')) {
            $query->whereHas('consoles', fn ($q) =>
            $q->where('id', $request->console_id)
        );
    }

        if ($request->filled('game_id')) {
            $query->where('game_id', $request->game_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('category_id')) {
            $games = Category::find($request->category_id)
                ?->games()
                ->pluck('id');

        $query->whereIn('game_id', $games);
    }

        if ($request->filled('priceRange')) {
            $query->whereBetween('entry_price', $request->priceRange);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('s')) {
            $query->where('title', 'LIKE', "%{$request->s}%");
        }

        $competitions = $query->paginate($this->postPerPage);

        return response()->json([
            'success' => true,
            'data' => $competitions,
        ]);
    }

}
