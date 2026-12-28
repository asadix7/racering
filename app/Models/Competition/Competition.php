<?php

namespace App\Models\Competition;

use App\Competition\CompetitionStrategyFactory;
use App\Competition\Traits\CancellationAssets;
use App\Enums\CompetitionAdminPermission;
use App\Enums\CompetitionStatus;
use App\Enums\FrozenAssetTypes;
use App\Enums\SiteEarnTypesEnum;
use App\Events\Competition\RegisterCompetition;
use App\Events\Competition\SetMedalEvent;
use App\Events\Match\SetMatchResult;
use App\Models\City;
use App\Models\Comment;
use App\Models\Competition\Elimination\MatchesDeadLine;
use App\Models\CompetitionAdmin;
use App\Models\CompetitionBan;
use App\Models\CompetitionRestriction;
use App\Models\Complaint;
use App\Models\Console;
use App\Models\Enums\CompetitionApprovalStatus;
use App\Models\Country;
use App\Models\Event;
use App\Models\FrozenAssets;
use App\Models\Game;
use App\Models\Invite;
use App\Models\Like;
use App\Models\Medal;
use App\Models\Media;
use App\Models\Meta;
use App\Models\Options;
use App\Models\Order;
use App\Models\Participant;
use App\Models\Province;
use App\Models\SiteEarn;
use App\Models\Tag;
use App\Models\Traits\CompetitionModelTrait;
use App\Models\User;
use App\Models\View;
use App\Models\WalletTransaction;
use App\Notifications\competition\CompetitionAnnouncements;
use App\Notifications\User\AwardsNotifications;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class Competition extends Model {

    use CompetitionModelTrait;
    use HasFactory;
    use Notifiable;
    use CancellationAssets;


    /** @var array<int, CompetitionAdmin|null> */
    private array $adminRecordCache = [];

    public const HOURS_BEFORE_ALLOW_CANSEL = 48;
    public const FIRST_STEP = 1;

    public const IS_PUBLISH = 1;
    public const PENALTY =
        [
            1 => 10,
            2 => 15,
            3 => 30,
        ];
    protected $casts = [
        'start_at' => 'datetime',
        'end_at'   => 'datetime',
        'approved_at' => 'datetime',
        'show_in_slider' => 'boolean',
    ];
    public const ELIMINATION_SINGLE = 'single';
    public const ELIMINATION_DOUBLE = 'double';

    // Team draft settings are internal until the dedicated team enrollment contract is published.
    protected $hidden = ['team_starter_count', 'team_reserve_count', 'team_refund_percentage'];

    protected $table = 'competitions';
    public const EXCERPT_LENGTH = 150;
    public $timestamps = true;

    protected $fillable = [
        'id',
        'country_id',
        'province_id',
        'city_id',
        'user_id',
        'game_id',
        'event_id',
        'title',
        'content',
        'excerpt',
        'slug',
        'entry_price',
        'plans',
        'tags',
        'type',
        'publish',
        'approval_status',
        'approval_note',
        'approved_at',
        'approved_by',
        'show_in_slider',
        'slider_order',
        'is_online',
        'is_public',
        'is_team',
        'team_starter_count',
        'team_reserve_count',
        'team_refund_percentage',
        'is_fake',
        'status',
        'capacity',
        'address',
        'third_place',
        'start_at',
        'registration_deadline',
        'elimination_mode',
        'end_at',
        'step',
        'want_send_sms',
        'created_at',
        'updated_at',
    ];

    public function getRecentParticipantsAvatarsAttribute(): array
    {
        // با فرض اینکه رابطه participants یا registrations روی مدل تعریف شده است
        return $this->participants()
            ->latest()
            ->take(6)
            ->get()
            ->map(function ($user) {
                // دریافت آواتار یا تصویر فرض در صورت عدم وجود
                return $user->user->avatar() ?? '/assets/img/default-avatar.jpg';
            })
            ->toArray();
    }
    public function siteEarn()
    {
        return $this->morphMany(SiteEarn::class, 'earnable');
    }


    public function walletTransaction()
    {
        return $this->morphMany(WalletTransaction::class, 'transactionable');
    }


    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /** @return HasMany<CompetitionAdmin, $this> */
    public function competitionAdmins(): HasMany
    {
        return $this->hasMany(CompetitionAdmin::class, 'competition_id');
    }

    /** competitions that can be shown on the site (published by the owner and approved by the admin) */
    public function scopeIsPublish($query)
    {
        return $query->visible();
    }

    /** published by the owner AND approved by the site admin */
    public function scopeVisible($query)
    {
        return $query->where($query->qualifyColumn('publish'), 1)
            ->where($query->qualifyColumn('approval_status'), CompetitionApprovalStatus::APPROVED);
    }

    public function isVisible(): bool
    {
        return !$this->isDraft() && $this->isApproved();
    }

    public function canViewPrivateCompetition(?User $viewer): bool
    {
        return (bool) $this->is_public || ($viewer && (
            (int) $this->user_id === (int) $viewer->id
            || $viewer->isAdmin()
            || $this->competitionAdmins()->active()->where('user_id', $viewer->id)->exists()
            || $this->hasPlayer($viewer)
            || $viewer->invites()->where('competition_id', $this->id)->whereIn('status', [1, 3])->exists()
        ));
    }

    public function isApproved(): bool
    {
        return (int) $this->approval_status === CompetitionApprovalStatus::APPROVED;
    }

    public function isRejected(): bool
    {
        return (int) $this->approval_status === CompetitionApprovalStatus::REJECTED;
    }

    public function isPendingApproval(): bool
    {
        return !$this->isDraft() && (int) $this->approval_status === CompetitionApprovalStatus::PENDING;
    }

    public function approvalLabel(): string
    {
        return CompetitionApprovalStatus::label((int) $this->approval_status);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(CompetitionRevision::class, 'competition_id');
    }

    public function pendingRevision(): HasOne
    {
        return $this->hasOne(CompetitionRevision::class, 'competition_id')
            ->where('status', CompetitionApprovalStatus::PENDING)
            ->latest('id');
    }

    public function scopeIsNotStarted($query)
    {
        return $query->whereNull('start_at');
    }

    public function scopeIsNotStart($query)
    {
        return $query->where('status', [CompetitionStatus::SIGNING_UP]);
    }


    public function isDraft()
    {
        return $this->publish != self::IS_PUBLISH;
    }


    public function complaints()
    {
        return $this->hasMany(Complaint::class, 'competition_id', 'id');
    }


    public function bans()
    {
        return $this->hasMany(CompetitionBan::class, 'competition_id');
    }

    /** @return HasMany<Participant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function participantsWithUser()
    {
        return $this->hasMany(Participant::class)->with("user");
    }


    public function invites()
    {
        return $this->hasMany(Invite::class, 'competition_id', 'id');
    }

    public function medals()
    {
        return $this->hasMany(Medal::class, 'competition_id');
    }

    public function competitionLogs()
    {
        return $this->hasMany(Competition_logs::class, 'competition_id', 'id');
    }

    public function likes()
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    public function meta()
    {
        return $this->morphMany(Meta::class, 'metable');
    }

    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function notifications()
    {
        return $this->morphMany(DatabaseNotification::class, 'notifiable');
    }

    public function consoles()
    {
        return $this->morphToMany(Console::class, 'consolable');
    }

    public function tags()
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function orders()
    {
        return $this->morphToMany(Order::class, 'orderable');
    }


    public function country()
    {
        return $this->hasOne(Country::class, 'id', 'country_id')->first();
    }

    public function province()
    {
        return $this->hasOne(Province::class, 'id', 'province_id')->first();
    }

    public function city()
    {
        return $this->hasOne(City::class, 'id', 'city_id')->first();
    }

    public function creator()
    {
        return $this->hasOne(User::class, 'id', 'user_id')->first();
    }

    public function creatorObject()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    public function game()
    {
        return $this->hasOne(Game::class, 'id', 'game_id')->first();
    }

    public function gameRelation()
    {
        return $this->hasOne(Game::class, 'id', 'game_id');
    }


    public function gameData()
    {
        return $this->hasOne(Game::class, 'id', 'game_id');
    }

    public function creatorAw(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    public function gameAw(): HasOne
    {
        return $this->hasOne(Game::class, 'id', 'game_id');
    }

    public function event(): HasOne
    {
        return $this->hasOne(Event::class, 'id', 'event_id')->first();
    }

    public function restrictions(): HasOne
    {
        return $this->hasOne(CompetitionRestriction::class);
    }


    public function canMakeNewStep()
    {
        if ($this->WhatTypeOfMatchingIs() == CompetitionStrategyFactory::LeagueMatches)
        {
            return $this->leagueCanFinish();
        } else
        {
            return $this->matches()->exists() && !$this->matches()->whereNull(['end_at'])->exists() && !$this->isEnd();
        }
    }


    public function is_owner()
    {
        return $this->user_id == auth()->id();
    }


    public function canSetMatchesResult()
    {
        return $this->canManage(CompetitionAdminPermission::SET_RESULT->value);
    }

    /** can open the manage page (owner, site admin or an accepted competition admin) */
    public function caneEdit()
    {
        return ($this->is_owner() || isAdmin() || $this->isCompetitionAdmin());
    }

    /** accepted competition-admin row of the current user (memoised per request) */
    public function adminRecord(): ?CompetitionAdmin
    {
        $userId = auth()->id();
        if (!$userId) {
            return null;
        }
        if (!array_key_exists($userId, $this->adminRecordCache)) {
            $this->adminRecordCache[$userId] = $this->competitionAdmins()
                ->active()
                ->where('user_id', $userId)
                ->first();
        }

        return $this->adminRecordCache[$userId];
    }

    public function isCompetitionAdmin(): bool
    {
        return !is_null($this->adminRecord());
    }

    public function canManage(string $permission): bool
    {
        if ($this->is_owner() || isAdmin()) {
            return true;
        }

        return (bool)$this->adminRecord()?->has($permission);
    }

    public function canManageAdmins(): bool
    {
        return $this->canManage(CompetitionAdminPermission::FULL->value);
    }

    /** Admin assignment is a Pro feature, even for users with full competition access. */
    public function canUseAdminFeature(): bool
    {
        if (!$this->canManageAdmins()) {
            return false;
        }

        $organizer = $this->user_id === auth()->id()
            ? auth()->user()
            : $this->user()->first();

        return (bool) $organizer?->isVIP();
    }

    public function isStarted()
    {
        return !is_null($this->start_at) &&
            (int) Carbon::now()->diffInMinutes(Carbon::parse($this->start_at), false) < 0;
    }

    public function isNotStarted(): bool
    {
        return !$this->isStarted();
    }

    public function isCanceled($status = null)
    {
        $checkStatus = $status ?? $this->status;

        return $checkStatus == CompetitionStatus::CANCELED;
    }

    public function canUpload()
    {
        return !$this->isEnd() || auth()->user()->isAdmin();
    }

    public function canStart()
    {
        return ($this->canChangeStartTime()) && $this->haveMatches();
    }


    public function allowToPlayerRegister()
    {
        if ($this->is_fake) {
            return false;
        }

        return ($this->canChangeStartTime()) && $this->hasCapacity();
    }

    public function canChangeStartTime()
    {
        if (isAdmin())
        {
            return true;
        }

        return ($this->isNotEnded() && $this->isNotStarted());
    }

    public function canUpdateStartAt()
    {
        if (isAdmin())
        {
            return true;
        }
        if ($this->isHaveParticipant())
        {
            if ($this->start_at_update_count >= 3)
            {
                return false;
            }
        }

        return ($this->isNotEnded() && $this->isNotStarted());

    }

    public function isNotEnded()
    {
        return !$this->isEnd();
    }

    public function canChangeAwards()
    {
        return (($this->filledCapacity() == 0) || isAdmin());
    }

    private function leagueCanFinish(): bool
    {
        return $this->areAllMatchesFinished() && $this->isNotEnded();
    }

    private function areAllMatchesFinished(): bool
    {
        return !$this->matches()->whereNull('end_at')->exists();
    }


    public function isParticipantAllowRefund()
    {
        $tournamentStartTime = Carbon::parse($this->start_at);
        $hoursDifference = (int) Carbon::now()->diffInHours($tournamentStartTime, true);

        return $hoursDifference > self::HOURS_BEFORE_ALLOW_CANSEL;
    }

    public function isSmsNotificationActive()
    {
        return $this->want_send_sms;
    }

    /** Hours before the start after which cancelling closes (admin setting). */
    private function cancelTimeRange()
    {
        $key = $this->is_online ? 'cansel_time_range_online' : 'cansel_time_range_offline';

        return Options::firstWhere('key', $key)->value ?? 0;
    }

    private function checkDeadLineForCancel()
    {
        $tournamentStartTime = Carbon::parse($this->start_at);
        $hoursDifference = (int) Carbon::now()->diffInHours($tournamentStartTime, true);

        return $hoursDifference > $this->cancelTimeRange();
    }

    public function hasCapacity()
    {
        return (bool)$this->remainingCapacity() > 0;
    }


    public function title()
    {
        return Str::limit($this->title, 100);
    }

    public function isOnline()
    {
        return $this->is_online;
    }


    public function visits()
    {
        return visits($this);
    }

    /* Payment Functions */
    public function price($invoice_details = null)
    {
        $price = (int)$this->entry_price;
        if (!is_null($invoice_details))
        {
            if (array_key_exists('retries', $invoice_details))
            {
                $chances = $this->retryChances();
                if (!is_null($chances))
                {
                    $chances = json_decode($chances->value, true);
                    if (array_key_exists($invoice_details['retries'], $chances))
                    {
                        for ($i=0;$i <=$invoice_details['retries'];$i++)
                        {
                            $price += (int)@$chances[$i];
                        }
                    }
                }
            }
        }

        return $price;
    }


    public function purchasable()
    {
        if ($this->is_team || $this->is_fake) {
            return false;
        }

        return in_array($this->status, [CompetitionStatus::SIGNING_UP]) && $this->hasCapacity();
    }

    public function purchaseAction($user, $invoice_details = null)
    {
        $quota = 1;
        if (!is_null($invoice_details))
        {
            if (!is_array($invoice_details))
            {
                $invoice_details = json_decode($invoice_details, true);
            }
            $quota += (int)@$invoice_details['retries'];
        }

        return $this->participateAction($user, $quota);
    }

    /** Bookkeeping of a confirmed ticket order, whichever way it was paid. */
    public function completePurchase(\App\Models\Order $order): void
    {
        $this->freezeEntrance($order);
    }

    /** Holds a paid ticket's money for the organizer until the competition ends. */
    public function freezeEntrance(\App\Models\Order $order): void
    {
        $amount = $order->netAmount();
        $creator = $this->creator();

        if ($amount <= 0 || is_null($creator)) {
            return;
        }

        $creator->frozenAssets()->create([
            'amount'         => $amount,
            'type'           => \App\Enums\FrozenAssetTypes::AS_ENTER,
            'status'         => 1,
            'competition_id' => $this->id,
        ]);
    }

    /* end of Payment Functions */


    public function followers()
    {
        return $this->likes()
            ->where('action', 'follow')
            ->where('likeable_type', $this->getMorphClass())
            ->with("user");
    }


    public function countSteps()
    {
        return $this->matches()->distinct()->count('step');
    }

    public function level()
    {
        $usersMorph = morphName(User::class);
        $competition = $this;
        $game = $competition->game();
        $participants = $competition->participants()->where('participant_type', $usersMorph)->with('participant')->get();
        $totalRank = $participants->reduce(function ($total, $participant) use ($game, $competition, $usersMorph) {
            $ranking = null;
            if ($participant->participant instanceof User)
            {
                $ranking = $participant->participant->meta()->firstWhere(["key" => "Game_Rank_{$game->id}"]);
            }
            if (is_null($ranking))
            {
                return $total;
            }

            return $total + $ranking->value;
        }, 1);
        //جمع کل رنک بازیکنان در بازی مرتبط ÷ تعداد شرکت کننده ها × رنک برد بازی × 0.1
        try
        {
            $count = $participants->count();
            $result = $totalRank / ($count != 0 ? $count : 1) * (int)@$game->rankingData['win'] * 0.1;
        } catch (Exception $e)
        {
            $result = 0;
        }
        $levels = json_decode(Options::firstWhere('key', 'levels')->value, true);
        foreach ($levels as $name => $level)
        {
            if ($level <= $result)
            {
                return $name;
            }
        }
    }

    public function thumbnail($size = "sm-thumb")
    {
        $thumbnail = $this->meta()->with('media')->firstWhere(['key' => 'thumbnail']);

        if (is_null($thumbnail) || is_null($thumbnail->media))
        {
            $game = $this->game();
            $thumbnail = $game ? getImage($game->gamePictures, 0, $size) : null;
            if (empty($thumbnail))
            {
                $defaultThumbnail = Media::firstWhere(['id' => 'default-competitions']);
                $thumbnail = $defaultThumbnail ? $defaultThumbnail->url($size) : '/assets/img/default-hero.jpg';
            }
        } else
        {
            $thumbnail = $thumbnail->media->url($size);
        }

        return $thumbnail;
    }

    public function banner()
    {
        $banner = $this->meta()->with('media')->firstWhere(['key' => 'banner']);

        if (is_null($banner) || is_null($banner->media))
        {
            $banner = $this->game();
            if (empty($banner))
            {
                $banner = Media::firstWhere(['id' => 'default-competitions']);
            }
            //  $banner = Media::firstWhere(['id' => 'default-competitions']);
        } else
        {
            $banner = $banner->media;
        }

        return $banner;
    }


    public function supportPhones()
    {
        return $this->meta()->where(['key' => 'supportPhone']);
    }

    public function supportEmails()
    {
        return $this->meta()->where(['key' => 'supportEmail']);
    }

    public function suggestions()
    {
        $limit = 4;

        $baseQuery = fn () => self::visible()->where('is_public', 1)
            ->where('id', '!=', $this->id);

        // Prefer competitions that are still open: not held yet, not full, registration still open
        $open = $baseQuery()
            ->where('status', CompetitionStatus::SIGNING_UP)
            ->where(function ($query) {
                $query->whereNull('registration_deadline')
                    ->orWhere('registration_deadline', '>', Carbon::now());
            })
            ->withCount(['likes', 'participants'])
            ->having('participants_count', '<', DB::raw('capacity'))
            ->orderBy('start_at', 'DESC')
            ->orderBy('likes_count', 'DESC')
            ->take($limit)
            ->get();

        if ($open->count() < $limit)
        {
            $fallback = $baseQuery()
                ->whereNotIn('id', $open->pluck('id'))
                ->withCount('likes')
                ->orderBy('start_at', 'DESC')
                ->orderBy('likes_count', 'DESC')
                ->take($limit - $open->count())
                ->get();

            $open = $open->concat($fallback);
        }

        return $open;
    }


    public function rules()
    {
        $rules = $this->meta()->whereNotNull('value')->firstWhere(['key' => 'rules']);
        if (!is_null($rules))
        {
            return $rules->value;
        } else
        {
            return $this->game()->rules();
        }
    }

    // در کلاس Competition
    public function rulesChanged()
    {
        $currentRules = $this->getOriginalRules();  // مقدار فعلی
        $originalRules = $this->getOriginalRulesBeforeChange();  // مقدار قبلی بارگیری شده از جدول meta

        return $currentRules !== $originalRules;
    }

    protected function getOriginalRules()
    {
        // این فرض می‌کند که شما یک روش برای بارگیری rules قبلی از جدول meta دارید
        $rules = $this->meta()->whereNotNull('value')->firstWhere(['key' => 'rules']);

        return !is_null($rules) ? $rules->value : null;
    }

    protected function getOriginalRulesBeforeChange()
    {
        // این فرض می‌کند که شما یک روش برای بارگیری rules قبلی از جدول meta دارید
        $rules = $this->meta()->whereNotNull('value')->firstWhere(['key' => 'rules']);

        return !is_null($rules) ? $rules->value : null;
    }


    public function iframeUrl($queryString = null)
    {
        if (is_null($queryString))
        {
            return route('competitions.single.iframe', $this->id);
        } else
        {
            return route('competitions.single.iframe', array_merge($this->id, $queryString));
        }
    }

    public function excerpt()
    {
        if (! is_null($this->excerpt)) {
            return $this->excerpt;
        }

        // Decode entities such as &zwnj; / &nbsp; so they don't show up literally after Blade escaping.
        $text = html_entity_decode(strip_tags($this->content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\x{00A0}|\s+/u', ' ', $text));

        return Str::limit($text, self::EXCERPT_LENGTH);
    }


    public function retryChances()
    {
        return $this->meta()->firstWhere(['key' => 'retryChances']);
    }

    public function checkRetries()
    {
         return $this->participants()
            ->where("participant_type", (new \App\Models\User)->getMorphClass())
            ->where("participant_id",auth()->id() )
            ->count();
    }
    public function prizes()
    {
        return (optional($this->meta()->firstWhere(['key' => 'Prizes'])));
    }

    /**
     * Return prizes in rank order. Form submissions may contain sparse keys
     * when an award input is removed; those keys must not become rank gaps.
     */
    public function normalizedPrizes(): array
    {
        $prizes = $this->prizes();
        $decoded = $prizes ? json_decode($prizes->value, true) : [];

        return collect(is_array($decoded) ? $decoded : [])
            ->filter(fn ($prize) => (int) data_get($prize, 'amount', 0) > 0)
            ->values()
            ->all();
    }

    public function coupons()
    {
        return $this->meta()->where('key', 'like', 'Coupon_%');
    }


    public function hasPlayer($user)
    {
        return !is_null(
            $this->participants()->firstWhere(
                ['participant_type' => $user->getMorphClass(), 'participant_id' => $user->id]
            )
        );
    }

    public function type()
    {
        return collect(config("app.competitionTypes.{$this->type}"));
    }

    public function typeSlug()
    {
        return config("app.competitionTypes.{$this->type}")['slug'];
    }

    public function status()
    {
        $status = config("app.competitionStatuses.{$this->status}");
        if (is_null($status))
        {
            $status = [
                'status_id' => -1,
                'name' => 'نامشخص',
            ];
        }

        return $status;
    }

    /** Status for display: while signing up, show why registration is closed (deadline passed / capacity full). */
    public function displayStatus()
    {
        $status = $this->status();
        // an unpublished competition is a draft even if its stored status says otherwise
        if ($this->isDraft() && (int) $this->status !== \App\Enums\CompetitionStatus::CANCELED) {
            return config('app.competitionStatuses.' . \App\Enums\CompetitionStatus::DRAFT);
        }
        if ($this->is_fake && !in_array((int) $this->status, [\App\Enums\CompetitionStatus::FINISHED, \App\Enums\CompetitionStatus::CANCELED])) {
            $status['name'] = 'غیررسمی';
            return $status;
        }
        if ((int) $this->status === \App\Enums\CompetitionStatus::SIGNING_UP) {
            // the start time has passed but the scheduler has not updated the stored status yet
            if (is_null($this->end_at) && $this->isStarted()) {
                return config('app.competitionStatuses.' . $this->startedStatus());
            }
            if ($this->registrationDeadlinePassed()) {
                $status['name'] = 'پایان مهلت ثبت‌نام';
            } elseif ($this->remainingCapacity() <= 0) {
                $status['name'] = 'تکمیل ظرفیت ثبت‌نام';
            }
        }
        return $status;
    }

    /** Stored status of a competition that has started and not ended. */
    public function startedStatus(): int
    {
        return $this->checkHasRunningMatch()
            ? \App\Enums\CompetitionStatus::IN_PROGRESS
            : \App\Enums\CompetitionStatus::BREAK_TIME;
    }

    public function filledCapacity()
    {
        return $this->participants()->when($this->is_team, fn ($query) => $query->where('status', '!=', \App\Enums\ParticipantStatus::CANCELED))->count();
    }

    public function remainingCapacity()
    {
        return $this->capacity - $this->filledCapacity();
    }


    public function getLocation()
    {
        $data = $this->meta()->whereIn('key', ['latitude', 'longitude'])->get()->pluck('value', 'key');
        $fullAddress = '';
        if (!is_null($province = $this->province()))
        {
            $data['province'] = $province->name;
            $fullAddress .= "{$province->name} ، ";
        }
        if (!is_null($city = $this->city()))
        {
            $data['city'] = $city->name;
            $fullAddress .= "{$city->name} ، ";
        }
        $fullAddress .= $this->address;
        $data['fullAddress'] = $fullAddress;

        return $data;
    }


    public function allPrizes()
    {
        $prizes = $this->prizes();
        //        dd($prizes);
        if (is_null($prizes))
        {
            return 0;
        }

        return number_format(
            collect(json_decode($prizes->value))->reduce(function ($total, $prize) {
                if (isset($prize->amount))
                {
                    $total = $total + $prize->amount;
                }

                return $total;
            }, 0)
        );
    }

    public function totalPrizesAmount()
    {
        $prizes = $this->prizes();
        if (is_null($prizes))
        {
            return 0;
        }

        return collect(json_decode($prizes->value))->sum(function ($prize) {
            return $prize->amount ?? 0;
        });
    }


    public function allEarned()
    {

        return $this->orders()->sum("payed");
        //TODO
    }

    public function url()
    {
        return route('competitions.single', $this->slug);
    }

    public function displayNameWithLink()
    {
        return " <a href='{$this->url()}'>{$this->title}</a>";
    }

    public function displayNameWithManageLink()
    {
        $route = route('dashboard.competitions.edit', $this->id);

        return " <a href='{$route}'>{$this->title}</a>";
    }

    public function stringConsoles()
    {
        $consoles = $this->morphToMany(Console::class, 'consolable')->get();
        if ($consoles->count() > 0)
        {
            return $consoles->map(function ($console) {
                return $console->name('en');
            })->implode(', ');
        } else
        {
            return 'مشخص نشده';
        }
    }


    public function categories()
    {
        return $this->game()->categories();
    }

    public function gallery()
    {
        return $this->meta()->where(['key' => 'gallery'])->with('media')->latest();
    }

    public function logs()
    {
        return $this->competitionLogs()->where(['competition_id' => $this->id]);
    }

    public function announcements()
    {
        return $this->notifications()->where(['type' => CompetitionAnnouncements::class]);
    }

    public function timestamp()
    {
        return Carbon::parse($this->start_at)->timestamp;
    }

    /** Winners and their prizes may only be shown once this is true (a canceled competition has none). */
    public function isFinished(): bool
    {
        return (int) $this->status === CompetitionStatus::FINISHED;
    }

    public function isEnd($status = null)
    {
        $checkStatus = $status ?? $this->status;

        return in_array($checkStatus, [CompetitionStatus::FINISHED, CompetitionStatus::CANCELED]);
    }

    //Competition Action's
    public function canCancelAction()
    {
        if (!$this->canManage(CompetitionAdminPermission::CANCEL->value))
        {
            return false;
        }
        if (isAdmin() || ($this->filledCapacity() == 0))
        {
            return true;
        }
        if (
            $this->isEnd() || $this->isStarted() || !$this->checkDeadLineForCancel()
        )
        {
            return false;
        }


        return true;
    }

    /** Why someone allowed to cancel cannot do it now; null when there is nothing to explain. */
    public function cancelBlockedReason(): ?string
    {
        if (!$this->canManage(CompetitionAdminPermission::CANCEL->value) || $this->isEnd() || $this->canCancelAction())
        {
            return null;
        }
        if ($this->isStarted())
        {
            return 'زمان شروع مسابقه گذشته است و امکان لغو آن وجود ندارد.';
        }
        $hours = (int) $this->cancelTimeRange();

        return 'مهلت لغو مسابقه تمام شده است.' . ($hours > 0 ? " لغو فقط تا {$hours} ساعت پیش از زمان شروع ممکن است." : '');
    }

    public function isHaveParticipant()
    {
        return $this->filledCapacity() > 0;
    }

    public function participateAction($user, $quota = 1)
    {
        return DB::transaction(function () use ($user, $quota) {
            // concurrent registrations of the same competition wait here
            $competition = static::query()->whereKey($this->id)->lockForUpdate()->firstOrFail();

            return $competition->registerParticipant($user, $quota);
        });
    }

    private function registerParticipant($user, $quota)
    {
        if ($this->is_team || $user instanceof \App\Models\Team) {
            throw new Exception('ثبت‌نام مسابقات تیمی هنوز فعال نیست.');
        }

        if ($this->is_fake) {
            throw new Exception("این مسابقه غیررسمی است و امکان ثبت‌نام ندارد.");
        }

        // بررسی تعداد ثبت‌نام‌های قبلی
        $previous_participations = $this->participants()
            ->where('participant_type', $user->getMorphClass())
            ->where('participant_id', $user->id)
            ->count();


        // Hard cap: entry + one per extra سهم defined for this competition
        $chances = $this->retryChances();
        $maxTickets = 1 + ($chances ? count((array) json_decode($chances->value, true)) : 0);
        if ($previous_participations + $quota > $maxTickets)
        {
            throw new Exception("حداکثر تعداد سهم مجاز در این مسابقه {$maxTickets} است و شما " . $previous_participations . " سهم دارید.");
        }

        // locking read: sees rows committed after this transaction started
        $remaining = $this->capacity - $this->participants()->lockForUpdate()->count();

        if ($remaining >= $quota)
        {

            for ($currentQuota = 1; $currentQuota <= $quota; $currentQuota++)
            {

                /** @var User $user */
                $participant = $this->participants()->firstOrCreate([
                    'participant_type' => $user->getMorphClass(),
                    'participant_id' => $user->id,
                    'quota' => $previous_participations + $currentQuota,
                ]);

                // RegisterCompetition (below) logs/notifies once per order; every additional
                // سهم bought in the same order gets its own «ثبت نام جدید» report entry.
                if ($currentQuota > 1 && $participant->wasRecentlyCreated) {
                    \App\Models\Competition\Competition_logs::create([
                        'competition_id' => $this->id,
                        'type'           => \App\Enums\CompetitionLogStatus::Register,
                        'data'           => 'کاربر ' . $user->displayNameWithlink() . ' در  مسابقه ثبت نام کرد ',
                    ]);
                }
            }
            RegisterCompetition::dispatch($this, $user);

            return true;
        }
        throw new Exception("تعداد سهم درخواستی بیش از ظرفیت مسابقه است. ظرفیت باقی مانده:  ". $this->remainingCapacity() . " نفر");

        return false;
    }

    public function inviteAction($user, $inviter = null)
    {
        return $this->invites()->firstOrCreate([
            'user_id' => is_null($inviter) ? auth()->id() : $inviter->id,
            'invited_type' => morphName($user),
            'invited_id' => $user->id,
            'status' => 1,
        ]);
    }

    /**
     * A match that only has one player (the other slot is a "bye") is won by that player automatically.
     * The result carries no scores, which is how reopenAutoByes() recognizes it later.
     */
    public function autoResolveByes(): int
    {
        if ($this->is_fake || $this->WhatTypeOfMatchingIs() != CompetitionStrategyFactory::EliminationMatches) {
            return 0;
        }

        $resolved = [];
        $matches  = $this->matches()
            ->where('step', $this->currentStep())
            ->whereNull('end_at')
            ->where(function ($q) {
                $q->whereNull('host_id')->orWhereNull('guest_id');
            })->get();

        foreach ($matches as $match) {
            if (is_null($match->host_id) && is_null($match->guest_id)) {
                continue;
            }
            $match->winner   = $match->host_id ?: $match->guest_id;
            $match->status   = \App\Enums\MatchStatus::FINISHED->value;
            $match->end_at   = now();
            $match->start_at = $match->start_at ?: $match->end_at;
            $match->save();
            $resolved[] = $match;
        }

        // A bye is a completed result too. Keep the same event-driven side
        // effects as a normal result, but only after every bye is saved: a
        // failing log or notification must not leave the others unresolved.
        foreach ($resolved as $match) {
            try {
                SetMatchResult::dispatch($this, $match);
            } catch (\Throwable $e) {
                report($e);
            }
        }
        return count($resolved);
    }

    /** Undo the automatic bye wins of the current step so a re-draw can place those players again. */
    public function reopenAutoByes(): void
    {
        $this->matches()
            ->where('step', $this->currentStep())
            ->whereNotNull('end_at')
            ->whereNull('host_score')
            ->whereNull('guest_score')
            ->where(function ($q) {
                $q->whereNull('host_id')->orWhereNull('guest_id');
            })->get()
            ->each(function ($match) {
                // autoResolveByes supplies a start time when none was set. Do not
                // carry that synthetic time over to the reshuffled pairing.
                if ($match->start_at && $match->end_at && Carbon::parse($match->start_at)->equalTo(Carbon::parse($match->end_at))) {
                    $match->start_at = null;
                }
                $match->winner = null;
                $match->status = \App\Enums\MatchStatus::SCHEDULE_PENDING->value;
                $match->end_at = null;
                $match->save();
            });
    }

    public function shuffleAction($force = false)
    {
        $this->reopenAutoByes();
        $matches = $this->matches();
        //force parameter is useless for now
        if (!$force)
        {
            $matches = $matches->whereNull('end_at');
        }
        $matches = $matches->get();
        if (!$matches->isEmpty())
        {
            $players = $matches->pluck('host_id')
                ->merge($matches->pluck('guest_id'))
                ->filter()
                ->shuffle()
                ->values();
            // Spread the byes: every match gets one player before any match
            // gets an opponent, so no match is left with both sides empty.
            $paired = max(0, $players->count() - $matches->count());
            $pairs  = $matches->keys()
                ->map(fn ($i) => [$players->shift(), $i < $paired ? $players->shift() : null])
                ->shuffle()
                ->values();
            foreach ($matches->values() as $index => $match)
            {
                [$match->host_id, $match->guest_id] = $pairs[$index];
                $match->save();
            }

            return true;
        }

        return false;
    }

    public function setCansel()
    {
        $this->end_at = Carbon::now();
        $this->status = 5;
        $this->save();
    }

    public function isEliminationFinalMatch(\App\Models\Competition\Elimination\Matches $match): bool
    {
        if ($match->isFinal()) {
            return true;
        }

        if ($match->is_third_place || $match->host_id === null || $match->guest_id === null) {
            return false;
        }

        // Legacy draws may omit the final flag, including after a third-place match.
        // A lone match in the latest step is a final only when the preceding
        // bracket supplied two finalists (or the whole draw has two players).
        $matches = $this->matches()->get();
        if ((int) $match->step !== (int) $matches->max('step') || $matches->where('step', $match->step)->count() !== 1) {
            return false;
        }

        return $matches->count() === 1
            || $matches->where('step', (int) $match->step - 1)->count() >= 2
            || $matches->contains(fn ($previous) => $previous->is_third_place && (int) $previous->step === (int) $match->step - 1);
    }

    public function endAction()
    {
        if ($this->is_team || static::query()->whereKey($this->id)->where('is_team', 1)->exists()) {
            return false;
        }
        // An elimination tournament must not be finalized merely because a
        // non-final step happens to have one winner (for example after a bye).
        // Finalization creates placements, medals and wallet transactions, so
        // it is only safe after the explicitly created final is complete.
        if ($this->WhatTypeOfMatchingIs() === CompetitionStrategyFactory::EliminationMatches) {
            $finalMatches = $this->matches()->get()->filter(fn ($match) => $this->isEliminationFinalMatch($match));
            $lastMatchStep = $this->matches()->max('step');

            // A stale is_final flag must not be enough to finalize the
            // competition. The final must belong to the latest generated
            // step, and every match must already have a result. Otherwise
            // awards can be recorded while later rounds still remain.
            if (
                $finalMatches->isEmpty()
                || $finalMatches->contains(fn ($match) => $match->end_at === null)
                || (int) $finalMatches->max('step') !== (int) $lastMatchStep
                || $this->matches()->whereNull('end_at')->exists()
            ) {
                return false;
            }
        }

        return DB::transaction(function () {

            // never pay the prizes twice
            $locked = static::query()->whereKey($this->id)->lockForUpdate()->first();
            if ($locked && !is_null($locked->end_at)) {
                return false;
            }

            $this->setRanks();

            //Set Participants Game Ranks
            //Giving Medals To Participants
            $this->placementCalculator();

            $this->SetMedals();

            $this->SetAwards();
            $this->returnUnawardedPrizes();
            $this->returnFrozenAssetsForEntrance();

            $this->end_at = Carbon::now();
            $this->status = 4;
            $this->save();

            return true;
        });
    }

    public function placementCalculator()
    {
        $participants = $this->participants()->get();
        $thirdMatch = $this->matches()->where('is_third_place', 1)->whereNotNull('end_at')->first();
        $thirdWinner = $thirdMatch ? $thirdMatch->winner() : null;
        $thirdLoser = $thirdMatch ? $thirdMatch->loser() : null;
        $reserved = [];

        if ($thirdWinner instanceof Participant && isset($thirdLoser['participant_id'])) {
            $reserved = [$thirdWinner->id => 3, $thirdLoser['participant_id'] => 4];
            foreach ($reserved as $participantId => $rank) {
                if ($participant = $participants->firstWhere('id', $participantId)) {
                    $participant->placement = $rank;
                    $participant->save();
                }
            }
        }

        $placements = $participants->reject(fn ($participant) => isset($reserved[$participant->id]))
            ->map(fn ($participant) => [
                'id' => $participant->id,
                'placementValue' => $participant->countWins(),
            ])->sortByDesc('placementValue');

        $placementIndex = 1;
        foreach ($placements as $placement)
        {
            while (in_array($placementIndex, $reserved, true)) {
                $placementIndex++;
            }
            $participant = $participants->firstWhere('id', '=', $placement['id']);
            $participant->placement = $placementIndex;
            $participant->save();
            $placementIndex++;
        }
    }


    private function SetAwards()
    {
        $prizes = $this->prizes();
        $indexes = (is_null($prizes) || empty(json_decode($prizes->value))) ? null : collect(
            array_keys(json_decode($prizes->value, true))
        );

        if (is_null($indexes))
        {
            return false;
        }

        // only users have a wallet: other participant types must never be matched by id
        $participants = $this->participants()
            ->where('participant_type', morphName(User::class))
            ->orderBy('placement', 'ASC')
            ->whereIn(
                'placement',
                $indexes->map(function ($placement) {
                    return $placement + 1;
                })->toArray()
            )->get();

        foreach ($participants as $participant)
        {
            $lastMatch = $this->matches()->where([
                'competition_id' => $participant->competition_id,
            ])->latest()->first();

            Meta::create([
                'metable_type' => 'User',
                'metable_id' => $participant->participant_id,
                'key' => "Awarded",
                'value' => $lastMatch->id,
            ]);

            $awardPrice = $participant->prize();
            $user = $awardPrice > 0 ? User::query()->lockForUpdate()->find($participant->participant_id) : null;
            if ($user)
            {
                $user->wallet += $awardPrice;
                $user->save();

                WalletTransaction::create([
                    'data' => json_encode(["walletBalance" => $user->wallet]),
                    'user_id' => $user->id,
                    'amount' => $awardPrice,
                    'description' => ' دریافت جایزه مسابقه ',
                    'type' => WalletTransaction::CREDIT,
                    'transactionable_id' => $this->id,
                    'transactionable_type' => morphName($this),
                ]);

                $user->notify(new AwardsNotifications($this, $awardPrice));
            }
        }

        $this->returnFrozenAssetsForCancellation();

    }

    public const UNAWARDED_PRIZE_DESCRIPTION = 'بازگشت وجه جوایز بدون برنده مسابقه';

    /**
     * Returns to the organizer the held prizes of ranks nobody finished in
     * (e.g. seven prizes but six participants). Each competition is settled once.
     * With $apply = false it only reports the amount.
     */
    public function returnUnawardedPrizes(bool $apply = true): int
    {
        return DB::transaction(function () use ($apply) {
            static::query()->whereKey($this->id)->lockForUpdate()->first();

            $placements = $this->participants()->pluck('placement');
            $creator = User::query()->lockForUpdate()->find($this->user_id);

            // without a complete ranking there is no telling which prizes were won
            if (is_null($creator) || $placements->isEmpty() || $placements->contains(null)) {
                return 0;
            }

            $alreadyReturned = WalletTransaction::query()->where([
                'transactionable_id'   => $this->id,
                'transactionable_type' => morphName($this),
                'description'          => self::UNAWARDED_PRIZE_DESCRIPTION,
            ])->exists();

            if ($alreadyReturned) {
                return 0;
            }

            [$won, $vacant] = collect($this->normalizedPrizes())
                ->partition(fn ($prize, $index) => $placements->contains($index + 1));

            $assets = $creator->frozenAssets()
                ->where('type', FrozenAssetTypes::AS_AWARD)
                ->where('status', 1)
                ->where('competition_id', $this->id)
                ->lockForUpdate()
                ->get();

            // never more than what is still held beyond the prizes that have a winner
            $amount = (int) max(0, min($vacant->sum('amount'), $assets->sum('amount') - $won->sum('amount')));

            if ($amount === 0 || !$apply) {
                return $amount;
            }

            $remaining = $amount;
            foreach ($assets as $asset) {
                $part = min($remaining, $asset->amount);
                if ($part <= 0) {
                    break;
                }
                $remaining -= $part;

                if ($part == $asset->amount) {
                    $asset->delete();
                } else {
                    $asset->amount -= $part;
                    $asset->save();
                }
            }

            $creator->wallet += $amount;
            $creator->save();

            WalletTransaction::create([
                'data' => json_encode(["walletBalance" => $creator->wallet]),
                'user_id' => $creator->id,
                'amount' => $amount,
                'description' => self::UNAWARDED_PRIZE_DESCRIPTION,
                'type' => WalletTransaction::CREDIT,
                'transactionable_id' => $this->id,
                'transactionable_type' => morphName($this),
            ]);

            return $amount;
        });
    }

    public function returnFrozenAssetsForCancellation()
    {

        $creator = $this->creator();
        $frozenAssetsForCancellation = $creator->frozenAssetsForCancellation($this->id);

        if (is_null($frozenAssetsForCancellation))
        {
            return true;
        }
        $frozenAssetsForCancellationAmount = $frozenAssetsForCancellation ?->amount ?? 0;

        $this->withdrawOldFrozenAssetsForCancellation($this, $creator, $frozenAssetsForCancellationAmount);

    }
    public function returnFrozenAssetsForEntrance()
    {

        $creator = $this->creator();
        $frozenAssetsForEntrance = $creator->frozenAssetsForEntrance($this->id);

        if (is_null($frozenAssetsForEntrance))
        {
            return true;
        }
        $frozenAssetsForEntranceAmount = 0;
        foreach ($frozenAssetsForEntrance as $asset)
        {
            $frozenAssetsForEntranceAmount += $asset ?->amount ?? 0;
        }
        $this->withdrawOldFrozenAssetsForEntrance($this, $creator, $frozenAssetsForEntranceAmount);

    }


    public function SetMedals()
    {
        // دریافت جوایز این رقابت
        $prizes = $this->prizes();

        // استخراج تعداد جوایز و تبدیل آن به اندیس‌ها
        $decodedPrizes = $this->normalizedPrizes();

        // اگر تعداد جوایز کمتر از ۳ بود، حداقل ۳ نفر را در نظر بگیریم
        $indexes = collect(array_keys($decodedPrizes));
        if ($indexes->count() < 3)
        {
            $indexes = collect([0, 1, 2]);
        }

        // دریافت شرکت‌کنندگان بر اساس جایگاه (placement)
        $participants = $this->participants()
            ->orderBy('placement', 'ASC')
            ->whereIn(
                'placement',
                $indexes->map(fn($placement) => $placement + 1)->toArray()
            )->get();

        foreach ($participants as $participant)
        {
            /** @var Participant $participant */
            $placement = $participant->placement; // رتبه شرکت‌کننده
            $hasPrize = isset($decodedPrizes[$placement - 1]); // آیا این شرکت‌کننده جایزه دارد؟

            // ایجاد یا دریافت مدال
            $medal = $participant->medals()->firstOrCreate([
                'type' => 'winner',
                'competition_id' => $this->id,
                'placement' => $placement, // ثبت رتبه در مدال‌ها
                'has_prize' => $hasPrize, // مشخص کردن که این مدال دارای جایزه هست یا نه
            ]);

            event(new SetMedalEvent($medal));
        }
    }


    public function SetMedalsOld()
    {
        $prizes = $this->prizes();
        $indexes = (is_null($prizes) || empty(json_decode($prizes->value))) ? null : collect(
            array_keys(json_decode($prizes->value, true))
        );

        if (is_null($indexes))
        {
            $indexes = collect([0, 1, 2]);
        }

        $participants = $this->participants()
            ->orderBy('placement', 'ASC')
            ->whereIn(
                'placement',
                $indexes->map(function ($placement) {
                    return $placement + 1;
                })->toArray()
            )->get();

        foreach ($participants as $participant)
        {
            /** @var Participant $participant */
            $medal = $participant->medals()->firstOrCreate([
                'type' => 'winner',
                'competition_id' => $this->id,
            ]);

            event(new SetMedalEvent($medal));
        }
    }

    private function setRanks($checkSetBefore = true)
    {
        if ($checkSetBefore)
        {
            $ranksAreSet = $this->meta()->firstOrNew(['key' => 'ranksAreSet']);
            if (!is_null($ranksAreSet->value))
            {
                return false; //Rank set Before
            }
        }
//        $this->setRankForParticipants();

        $ranksAreSet->value = 1;
        $ranksAreSet->save();
    }

//    public function setRankForParticipants()
//    {
//        $rankData = $this->getRankForParticipants();
//
//        $this->updateUserRanks($rankData);
//    }
//
//    public function getRankForParticipantsold()
//    {
//        $gameRankingScore = $this->game()->rankingData;
//
//        /** @var Participant $participant */
//
//        $data = [];
//        foreach ($this->participants()->where(['participant_type' => morphName(User::class)])->get() as $participant)
//        {
//            // محاسبه ضرب اعداد
//            $scores = [];
//            //get count of win-draw-
//            foreach ($participant->Newscore() as $key => $value)
//            {
//                $scores[$key] = $value * $gameRankingScore[$key];
//            }
//            $data[$participant->user->id] = [
//                "sum" => array_sum($scores),
//                "details" => $participant->Newscore(),
//                "score" => $scores,
//            ];
//        }
//
//        return $data;
//    }
//
//
    public function getRankForParticipants()
    {
        //   ( ‌ جمع شرکت کننده ها + هزینه ورودی ) + جمع کل جوایز   /  تغداد شرکت کننده *  1000 ضریب  بازی میشه  که در ۳ امتیاز برد  ۱ امتیاز مساوی حساب میشه
        $gameRankingScore = $this->game()->rankingData ?? [];


//         تنظیم مقادیر پیشفرض برای حالتهای missing data
        $defaultScores = ['win' => 3, 'lose' => 0, 'draw' => 1];
        $rankingMultipliers = [
            'win' => $gameRankingScore['win'] ?? $defaultScores['win'],
            'lose' => $gameRankingScore['lose'] ?? $defaultScores['lose'],
            'draw' => $gameRankingScore['draw'] ?? $defaultScores['draw'],
        ];

        $participants = $this->participants()->where(['participant_type' => morphName(User::class)])->get();
        $participantCount = $participants->count();

        if ($participantCount === 0)
        {
            return [];
        }
    }
//
//        // محاسبه ضریب بر اساس فرمول
//        $totalEntryFees = $participantCount * $this->entry_price;
//        $totalPrizes = $this->totalPrizesAmount();
//
//        $coefficient = ($totalEntryFees + $totalPrizes) / ($participantCount * 2500) / 100;
//
//        $data = [];
//        /** @var Participant $participant */
//        foreach ($participants as $participant)
//        {
//            $participantScores = $participant->Newscore();
//            $scores = [];
//
//            foreach ($participantScores as $key => $value)
//            {
//                // اعمال ضریب دینامیک برای هر نوع نتیجه
//                $multiplier = ($rankingMultipliers[$key] ?? 0) * $coefficient;
//                $scores[$key] = $value * $multiplier;
//
//
//                Log::channel('debug')->warning('getRankForParticipants:-- foreach scores: ' . $key, [
//                    "totalEntryFees" => $totalEntryFees,
//                    "totalPrizes" => $totalPrizes,
//                    "coefficient" => $coefficient,
//                    "multiplier" => $multiplier,
//                    "value" => $value,
//                    "scores" => $scores[$key],
//                    "rankingMultipliers" => $rankingMultipliers[$key],
//                ]);
//
//
//            }
//            $userId = $participant->user->id;
//            // اگر قبلاً داده‌ای برای این user داشتیم، باید جمع کنیم
//            if (isset($data[$userId]))
//            {
//                // جمع کردن score
//                foreach ($scores as $key => $val)
//                {
//                    $data[$userId]['score'][$key] = ($data[$userId]['score'][$key] ?? 0) + $val;
//                }
//                // جمع کردن details (نمره خام)
//                foreach ($participantScores as $key => $val)
//                {
//                    $data[$userId]['details'][$key] = ($data[$userId]['details'][$key] ?? 0) + $val;
//                }
//                // مجموع جدید
//                $data[$userId]['sum'] = (int)round(array_sum($data[$userId]['score']));
//            } else
//            {
//                // بار اول ثبت این کاربر
//                $data[$userId] = [
//                    "sum" => (int)array_sum($scores),
//                    "details" => $participantScores,
//                    "score" => $scores,
//                ];
//            }
//        }
//        Log::channel('debug')->warning('getRankForParticipants: ', [$data]);
//
//        return $data;
//    }
//
//
//    private function updateUserRanks(array $rankData)
//    {
//        foreach ($this->participants()->where(['participant_type' => morphName(User::class)])->get() as $participant)
//        {
//
//            $score = $rankData[$participant->user->id]["sum"] ?? 0;
//            /** @var User $user */
//            $user = $participant->participant;
//            $user->rankAction($this->game_id, $score, true);
//            $user->setRankLogs($this->game_id, $rankData[$participant->user->id]);
//
//            Log::channel('debug')->warning('updateUserRanks:-- user' . $participant->user->id, [$score]);
//
//
//        }
//    }
//

    public function checkPercentageOfCapacity()
    {
        $capacity = $this->filledCapacity();
        $total_capacity = $this->capacity;

        $thresholds = [0.5, 0.8, 1]; // درصدهای مورد نظر

        // محاسبه مقدار مطلق مورد نظر برای ظرفیت
        $targetCapacity = $total_capacity * $thresholds[0];

        if ($capacity >= $total_capacity * $thresholds[2])
        {
            return "100%";
        } elseif ($capacity >= $total_capacity * $thresholds[1])
        {
            return "80%";
        } elseif ($capacity >= $targetCapacity)
        {
            return "50%";
        } else
        {
            return false;
        }
    }

    public function checkHasRunningMatch()
    {
        return $this->matches()->where(['status' => 3])->exists();
    }

    public function getCapacity()
    {
        return $this->capacity;
    }

    public function eliminationMatchesDeadLine()
    {
        return $this->hasMany(MatchesDeadLine::class, 'competition_id', 'id');
    }


    public function fixNullMatches($maxAttempts = 8)
    {

        $attempt = 0;
        while ($attempt < $maxAttempts)
        {
            try
            {
                // 1. گرفتن بازی‌های دو طرف خالی و دو طرف پر
                $nullMatches = $this->getBothSideNull()
                    ->whereNull('end_at');
                if ($nullMatches->isEmpty())
                {
                    return true;
                }

                $filledMatches = $this->matches()
                    ->whereNotNull('host_id')
                    ->whereNotNull('guest_id')
                    ->whereNull('end_at')
                    ->take($nullMatches->count())
                    ->get();

                if ($filledMatches->count() < $nullMatches->count())
                {
                    throw new \Exception("تعداد بازی‌های پر کافی نیست.");
                }

                // 2. انتقال فقط guest_id ها
                foreach ($nullMatches as $index => $nullMatch)
                {
                    $filledMatch = $filledMatches[$index];

                    // فقط guest_id رو انتقال میدیم
                    $nullMatch->guest_id = $filledMatch->guest_id;
                    $filledMatch->guest_id = null;

                    // ذخیره تغییرات
                    $nullMatch->save();
                    $filledMatch->save();
                }

                // 3. بررسی نتیجه
                $remainingNullMatches = $this->getBothSideNull();
                if ($remainingNullMatches->isEmpty())
                {
                    return true;
                }

            } catch (\Exception $e)
            {
                if ($attempt === $maxAttempts - 1)
                {
                    throw new \Exception(
                        "بعد از {$maxAttempts} تلاش، امکان توزیع مناسب بازی‌ها وجود ندارد. خطا: " . $e->getMessage()
                    );
                }
            }

            $attempt++;
        }

        throw new \Exception(
            "بعد از {$maxAttempts} تلاش، امکان توزیع مناسب بازی‌ها وجود نداشت."
        );
    }


    private function getFilledMatches()
    {
        return $this->matches()
            ->whereNotNull('host_id')
            ->whereNotNull('guest_id')
            ->get();
    }


    public function getBothSideNull()
    {
        return $this->matches()
            ->whereNull('host_id')
            ->whereNull('guest_id')
            ->where('step', $this->currentStep())
            ->get();
    }


    public function allFrozenAssets()
    {

        return $this->hasMany(FrozenAssets::class, 'competition_id', 'id');
    }


    public function getOldFeeForSiteCommission(): float
    {

        $oldFeeForSiteCommission = $this->siteEarn()
            ->where('type', SiteEarnTypesEnum::COMPETITION->value)
            ->orderBy('created_at', 'desc')
        ->first();

        $amount = 0;
        if (!is_null($oldFeeForSiteCommission))
        {
            $amount = $oldFeeForSiteCommission->amount;
        }
        return (float)$amount;
    }

    public function registrationDeadlinePassed()
    {
        return !is_null($this->registration_deadline) &&
            (int) Carbon::now()->diffInSeconds(Carbon::parse($this->registration_deadline), false) < 0;

    }

    public function views()
    {
        return $this->morphMany(View::class, 'viewable');
    }


}
