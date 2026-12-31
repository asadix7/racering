<?php

namespace App\Http\Controllers\Dashboard;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamService;
use Illuminate\Http\RedirectResponse;
use App\Support\AsyncFormResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;

class TeamWriteController extends Controller
{
    private function actor(Request $request): User
    {
        abort_unless(config('teams.dashboard_enabled'), 404);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        Gate::authorize('accessDashboard', Team::class);

        return $user;
    }

    /** Advisory checks only; store/update retain authoritative transactional validation. */
    public function preflight(Request $request, \App\Services\Team\TeamUsernameService $names, \App\Services\Team\TeamSettings $settings): JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate([
            'team' => ['nullable', 'string', 'size:26'],
            'username' => ['nullable', 'string', 'max:30'],
            'game_id' => ['nullable', 'integer'],
            'first_member_username' => ['prohibited'],
            'check' => ['required', 'in:username,membership'],
        ], $this->validationMessages(), $this->validationAttributes());
        $team = empty($data['team']) ? null : $this->owned($actor, $data['team']);
        if ($team) {
            Gate::authorize('update', $team);
        } else {
            Gate::authorize('create', Team::class);
        }
        $result = ['ok' => true, 'message' => 'بررسی اولیه موفق بود؛ نتیجه نهایی هنگام ثبت مشخص می‌شود.'];
        if ($data['check'] === 'username') {
            $candidate = $names->validateCandidate($data['username'] ?? null, $team ? (int) $team->id : null);
            if ($team && $candidate === null) {
                throw ValidationException::withMessages(['username' => 'نام کاربری تیم الزامی است.']);
            }
            $result['message'] = $candidate === null ? 'نام کاربری به‌صورت خودکار تولید می‌شود.' : 'این نام کاربری در حال حاضر قابل انتخاب است.';
        } else {
            abort_if($team !== null, 422);
            $game = Game::query()->where('teams_enabled', true)->where('publish', 1)->find($data['game_id'] ?? 0);
            if (!$game) {
                throw ValidationException::withMessages(['game_id' => 'بازی معتبر انتخاب کنید.']);
            }
            $member = $actor;
            if ($member->inactive || $member->isFullyBlocked()) {
                throw ValidationException::withMessages(['game_id' => 'امکان ایجاد تیم برای حساب شما وجود ندارد.']);
            }
            if (DB::table('team_memberships')->where('user_id', $member->id)->where('game_id', $game->id)->exists()) {
                throw ValidationException::withMessages(['game_id' => 'در این بازی عضو تیم دیگری هستید. ابتدا وضعیت عضویت خود را تعیین کنید.']);
            }
            if (DB::table('team_roster_locks')->where('user_id', $member->id)->where('game_id', $game->id)->whereNull('released_at')->exists()) {
                throw ValidationException::withMessages(['game_id' => 'در فهرست رسمی مسابقات ثبت شده‌اید و فعلاً امکان ایجاد تیم ندارید.']);
            }
            $limits = $settings->forGame($game);
            if (Team::query()->where('creator_id', $actor->id)->where('game_id', $game->id)->count() >= $limits['max_teams_created']) {
                throw ValidationException::withMessages(['game_id' => 'به سقف مجاز ایجاد تیم در این بازی رسیده‌اید.']);
            }
        }
        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function create(Request $request): Response
    {
        $actor = $this->actor($request);
        Gate::authorize('create', Team::class);
        $games = Game::query()->where('teams_enabled', true)->where('publish', 1)
            ->orderBy('name')->get(['id', 'name', 'faName', 'gamePictures']);

        $memberships = DB::table('team_memberships as m')->join('teams as t', 't.id', '=', 'm.team_id')
            ->where('m.user_id', $actor->id)->select('m.game_id', 't.public_id', 't.name')->get()->keyBy('game_id');

        return response()->view('modern.teams.form', ['team' => null, 'games' => $games, 'memberships' => $memberships])
            ->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'X-Async-Fragment')
            ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }

 
public function store(Request $request, TeamService $service): RedirectResponse|JsonResponse
{
    $actor = $this->actor($request);
    Gate::authorize('create', Team::class);

    $data = $request->validate([
        'game_id' => ['required', 'integer', 'exists:games,id'],
        'first_member_username' => ['prohibited'],
        'name' => ['required', 'string', 'max:255'],
        'username' => ['nullable', 'string', 'max:30'],
        'description' => ['nullable', 'string', 'max:5000'],
        'tagline' => ['nullable', 'string', 'max:255'],
        'region' => ['nullable', 'string', 'max:120'],
        ...$this->mediaRules(),
    ], $this->validationMessages(), $this->validationAttributes());

    $game = Game::query()->findOrFail($data['game_id']);

    $attributes = [
        'name' => $data['name'],
        'username' => $data['username'] ?? null,
        'description' => $data['description'] ?? null,
        'tagline' => $data['tagline'] ?? null,
        'region' => $data['region'] ?? null,
    ];
    try {
        $team = $this->persistMedia($request, $data, $attributes,
            fn (array $values) => $service->create($actor, $game, $values));
    } catch (ValidationException $exception) {
        throw $this->creationValidation($exception);
    }

    return AsyncFormResponse::success($request, redirect()->route('dashboard.teams.index', [
        'team' => $team->public_id,
    ])->with('team_notice', 'تیم شما ایجاد شد. اکنون می‌توانید اعضا را دعوت کنید.'),
        relativeUrl: route('dashboard.teams.index', ['team' => $team->public_id], false));
}


    public function edit(Request $request, string $publicId): Response
    {
        $actor = $this->actor($request);
        $team = $this->owned($actor, $publicId);
        Gate::authorize('update', $team);

        return response()->view('modern.teams.form', ['team' => $team, 'games' => collect()])
            ->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'X-Async-Fragment')
            ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }

    public function update(Request $request, string $publicId, TeamService $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $team = $this->owned($actor, $publicId);
        Gate::authorize('update', $team);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['sometimes', 'required', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:5000'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:120'],
            ...$this->mediaRules(),
            'remove_avatar' => ['sometimes', 'boolean'],
            'remove_cover' => ['sometimes', 'boolean'],
        ], $this->validationMessages(), $this->validationAttributes());
        $attributes = [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'tagline' => $data['tagline'] ?? null,
            'region' => $data['region'] ?? null,
        ];
        if (array_key_exists('username', $data)) {
            $attributes['username'] = $data['username'];
        }
        $this->persistMedia($request, $data, $attributes, function (array $values) use ($actor, $team, $service): Team {
            return DB::transaction(function () use ($actor, $team, $service, $values): Team {
                // Same lock order as TeamService; capture replaced paths under lock.
                User::query()->lockForUpdate()->findOrFail($actor->id);
                $current = Team::query()->lockForUpdate()->findOrFail($team->id);
                $updated = $service->update($actor, $current, $values);
                foreach (['avatar' => 'avatars', 'cover' => 'covers'] as $field => $directory) {
                    $key = $field.'_path';
                    $old = $current->getAttribute($key);
                    if (is_string($old) && str_starts_with($old, 'teams/'.$directory.'/')
                        && array_key_exists($key, $values) && $old !== $values[$key]) {
                        // Only delete the actual replaced file after the transaction commits.
                        DB::afterCommit(function () use ($old, $key): void {
                            try {
                                if (!Team::query()->where($key, $old)->exists()) {
                                    Storage::disk('public')->delete($old);
                                }
                            } catch (\Throwable $exception) {
                                report($exception);
                            }
                        });
                    }
                }
                return $updated;
            }, 3);
        });

        return AsyncFormResponse::success($request, redirect()->route('dashboard.teams.index', ['team' => $team->public_id]));
    }

    /** Adapt domain error keys to the actual form fields without changing domain contracts. */
    private function creationValidation(ValidationException $exception): ValidationException
    {
        $errors = [];
        foreach ($exception->errors() as $key => $messages) {
            $field = match ($key) {
                'game' => 'game_id',
                'membership', 'offer' => 'game_id',
                default => $key,
            };
            $errors[$field] = array_merge($errors[$field] ?? [], $messages);
        }

        return ValidationException::withMessages($errors);
    }

    private function validationAttributes(): array
    {
        return [
            'name' => 'نام تیم', 'username' => 'نام کاربری تیم', 'game_id' => 'بازی',
            'first_member_username' => 'انتخاب عضو اول',
            'description' => 'توضیحات تیم', 'tagline' => 'شعار تیم', 'region' => 'منطقه جغرافیایی',
            'avatar' => 'لوگوی تیم', 'cover' => 'کاور تیم',
            'remove_avatar' => 'حذف لوگو', 'remove_cover' => 'حذف کاور',
            'team' => 'شناسه تیم', 'check' => 'نوع بررسی',
        ];
    }

    private function validationMessages(): array
    {
        return [
            'game_id.required' => 'بازی مورد نظر را انتخاب کنید.',
            'required' => 'وارد کردن :attribute الزامی است.',
            'size.string' => 'طول :attribute باید :size نویسه باشد.',
            'in' => 'مقدار :attribute معتبر نیست.',
            'first_member_username.prohibited' => 'ابتدا تیم خود را ایجاد کنید و سپس اعضا را دعوت کنید.',
            'string' => ':attribute باید متن معتبر باشد.',
            'integer' => ':attribute معتبر نیست.',
            'exists' => ':attribute انتخاب‌شده معتبر نیست.',
            'max.string' => ':attribute نباید بیش از :max نویسه باشد.',
            'boolean' => 'مقدار :attribute معتبر نیست.',
            'avatar.image' => 'فایل لوگو باید تصویر معتبر باشد.',
            'cover.image' => 'فایل کاور باید تصویر معتبر باشد.',
            'avatar.mimes' => 'فرمت لوگو باید JPEG، PNG یا WebP باشد.',
            'cover.mimes' => 'فرمت کاور باید JPEG، PNG یا WebP باشد.',
            'avatar.max' => 'حجم لوگو نباید بیشتر از ۲ مگابایت باشد.',
            'cover.max' => 'حجم کاور نباید بیشتر از ۵ مگابایت باشد.',
            'cover.dimensions' => 'ابعاد کاور باید حداقل ۶۰۰ در ۲۰۰ و حداکثر ۶۰۰۰ در ۶۰۰۰ پیکسل باشد.',
            'avatar.uploaded' => 'بارگذاری لوگو ناموفق بود؛ حجم فایل و اتصال را بررسی کنید.',
            'cover.uploaded' => 'بارگذاری کاور ناموفق بود؛ حجم فایل و اتصال را بررسی کنید.',
            'file' => ':attribute باید فایل معتبر باشد.',
        ];
    }

    private function mediaRules(): array
    {
        return [
            'avatar' => ['nullable', File::image()->types(['jpeg', 'png', 'webp'])->max('2mb')],
            'cover' => ['nullable', File::image()->types(['jpeg', 'png', 'webp'])->max('5mb'),
                'dimensions:min_width=600,min_height=200,max_width=6000,max_height=6000'],
        ];
    }

    /** Store only validated uploads; never accept a storage path from the request. */
    private function persistMedia(Request $request, array $data, array $attributes, callable $persist): Team
    {
        $stored = [];
        try {
            foreach (['avatar' => 'avatars', 'cover' => 'covers'] as $field => $directory) {
                if ($request->hasFile($field) && ($data['remove_'.$field] ?? false)) {
                    throw ValidationException::withMessages([$field => 'بارگذاری و حذف هم‌زمان مجاز نیست.']);
                }
                if ($request->hasFile($field)) {
                    $path = $request->file($field)->store('teams/'.$directory, 'public');
                    if (!$path) {
                        throw ValidationException::withMessages([$field => 'ذخیره تصویر انجام نشد. دوباره تلاش کنید.']);
                    }
                    $stored[] = $path;
                    $attributes[$field.'_path'] = $path;
                } elseif ($data['remove_'.$field] ?? false) {
                    $attributes[$field.'_path'] = null;
                }
            }
            return $persist($attributes);
        } catch (\Throwable $exception) {
            foreach ($stored as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }
    }

    private function owned(User $actor, string $publicId): Team
    {
        return Team::query()->where('public_id', $publicId)->where('owner_id', $actor->id)->firstOrFail();
    }
}
