<?php

namespace App\Models;

use App\Enums\FrozenAssetTypes;
use App\Enums\UserTypes;
use App\Enums\UserRestrictionType;
use App\Models\Competition\Competition;
use App\Models\Enums\FrozenAssetStatus;
use App\Enums\PaymentStatuses;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Morilog\Jalali\Jalalian;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;


class User extends Authenticatable implements JWTSubject
{
    use HasFactory;
    use Notifiable;
    use SoftDeletes;
    use HasRoles;



    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */


    /**
     * JWT required methods
     */
    public function getJWTIdentifier()
    {
        return $this->getKey(); // Return user primary key
    }

    public function getJWTCustomClaims()
    {
        return []; // Optional custom claims
    }

    public const ABOUT_EXCERPT_LENGTH = 150;
    public const PRIVATE_PROFILE      = 1;
    private const LEGACY_OTP_PASSWORD_HASH = 'e4a8a8e0b909a6b1a56ffe12027c09b3efec3c35dc84e6628e651abc50afd4e7';
    public $timestamps                = true;
    public $table                     = "users";
    protected $fillable               = [
        'id',
        'phone',
        'username',
        'email',
        'fname',
        'lname',
        'provider',
        'country_id',
        'province_id',
        'city_id',
        'type',
        "displayName",
        'socials',
        'gender',
        'joined_teams',
        'birthday',
        'status',
        'password',
        'wallet',
        'last_seen',
        'change_state',
        'country',
        'change_city',
        'rank',
        'created_at',
        'updated_at',
        'receive_sms',
        'code_melli',
        'profile_visibility',
        'inactive',
        'cart_number',
        'phone_verified_at',
        'email_verified_at',
        'is_VIP',
    ];
    protected $hidden = [
        'password',
        'remember_token',
    ];



    protected $casts = [
        'deleted_at' => 'datetime',
        'socials'           => 'array',
        'email_verified_at' => 'timestamp',
        'phone_verified_at' => 'timestamp',
    ];

    /**
     * @throws \Exception
     */


    // Like Actions
    public function socials($onlySocials = true, $onlyFilled = false)
    {
        $userSocials = collect($this->socials ?? []);
        $socialOptions = optional(Options::firstWhere('key', 'socials'))->value;
        $options     = collect(json_decode($socialOptions ?: '[]'))
            ->filter(fn ($option) => is_object($option) && !empty($option->id));
        if ($onlySocials) {
            $options = $options->filter(function ($option) {
                return ($option->type ?? 'social') == 'social';
            });
        }
        if ($onlyFilled) {
            $filledItems = $userSocials->pluck('on')->toArray();
            $options     = $options->filter(function ($option) use ($filledItems) {
                return in_array($option->id, $filledItems);
            });
        }
        return $options->map(function ($option) use ($userSocials) {
            $data = [
                'on'     => $option->id,
                'name'   => $option->name ?? $option->id,
                'url'    => $option->url ?? '',
                'icon'   => $option->icon ?? '<i class="icon-link"></i>',
                'domain' => getDomain($option->url ?? ''),
            ];
            $user = $userSocials->first(function ($social) use ($option) {
                return is_array($social) && ($social['on'] ?? null) == $option->id;
            });
            if (!is_null($user)) {
                $data['username']   = $user['username'] ?? '';
                $data['profileUrl'] = ($option->url ?? '') . ($user['username'] ?? '');
            }
            return $data;
        });
    }

    public function votePost($post, $value = 1)
    {
        $like = $post->likes()->firstWhere(['action' => 'vote', 'user_id' => $this->id]);
        if (!is_null($like)) {
            return ['ok' => false, 'msg' => 'شما قبلا نظر داده اید'];
        } else {
            $post->likes()->create(['action' => 'vote', 'user_id' => $this->id, 'value' => $value]); // Vote
            return ['ok' => true, 'msg' => 'نظر شما ثبت شد'];
        }
    }

    public function ratePost($post, $value = 5)
    {
        $like        = $post->likes()->firstOrNew(['action' => 'rate', 'user_id' => $this->id]);
        $like->value = $value;
        $like->save();
        return ['ok' => true, 'msg' => 'امتیاز شما ثبت شد'];
    }

    public function savePost($post)
    {
        $save = $post->likes()->firstWhere(['user_id' => $this->id, 'action' => 'save']);
        if (!is_null($save)) {
            $save->delete(); // Unlike
            return ['ok' => true, 'status' => 'saved', 'msg' => 'از علاقه مندی ها حذف شد'];
        } else {
            $post->likes()->create(['action' => 'save', 'user_id' => $this->id]); // Save
            return ['ok' => true, 'status' => 'unsaved', 'msg' => 'در علاقه مندی ها ذخیره شد'];
        }
    }

    public function toggleLikePost($post)
    {
        //Opposite Action
        $post->likes()->where(['user_id' => $this->id, 'action' => 'dislike'])->delete();

        $like = $post->likes()->firstWhere(['user_id' => $this->id, 'action' => 'like']);
        if (!is_null($like)) {
            $like->delete(); // Unlike
            return ['ok' => true, 'status' => 'liked', 'count' => $post->likes()->where('action', 'like')->count(), 'msg' => 'لایک حذف شد'] + $this->voteState($post, false);
        } else {
            $post->likes()->create(['action' => 'like', 'user_id' => $this->id]); // Like
            return ['ok' => true, 'status' => 'unliked', 'count' => $post->likes()->where('action', 'like')->count(), 'msg' => 'لایک شد'] + $this->voteState($post, true);
        }
    }

    /**
     * Authoritative like/dislike state for the current user after a vote.
     * The client uses this instead of guessing counts locally, so concurrent
     * clicks can never drift and the opposite button always stays in sync.
     */
    private function voteState($post, $liked, $disliked = false)
    {
        return [
            'likes'    => $post->likes()->where('action', 'like')->count(),
            'dislikes' => $post->likes()->where('action', 'dislike')->count(),
            'liked'    => $liked,
            'disliked' => $disliked,
        ];
    }

    public function toggleDislikePost($post)
    {
        //Opposite Action
        $post->likes()->where(['user_id' => $this->id, 'action' => 'like'])->delete();

        $dislike = $post->likes()->firstWhere(['user_id' => $this->id, 'action' => 'dislike']);
        if (!is_null($dislike)) {
            $dislike->delete(); // Unlike
            return ['ok' => true, 'status' => 'disliked', 'count' => $post->likes()->where('action', 'dislike')->count(), 'msg' => 'دیسلایک حذف شد'] + $this->voteState($post, false, false);
        } else {
            $post->likes()->create(['action' => 'dislike', 'user_id' => $this->id]); // Dislike
            return ['ok' => true, 'status' => 'undisliked', 'count' => $post->likes()->where('action', 'dislike')->count(), 'msg' => 'دیسلایک شد'] + $this->voteState($post, false, true);
        }
    }

    public function toggleFollow($post)
    {

        $follow = $post->likes()->firstWhere(['user_id' => $this->id, 'action' => 'follow']);
        if (!is_null($follow)) {
            $follow->delete(); // Unlike
            return ['ok' => true, 'status' => 'unfollow', 'count' => $post->likes()->where('action', 'follow')->count(), 'msg' => 'از دنبال شده ها حذف شد'];
        } else {
            if ($post instanceof User) {
                if ($this->isOnYourBlockList($post->id) || $this->iAmInHisBlockList($post->id)) {
                    return ['ok' => false, 'msg' => 'امکان دنبال کردن کاربر مسدود شده وجود ندارد'];
                }
                // Private profiles: follow needs the owner's approval
                if ($post->profile_visibility == self::PRIVATE_PROFILE && !$this->isSuperAdmin()) {
                    $pending = $post->likes()->firstWhere(['user_id' => $this->id, 'action' => Like::FOLLOW_REQUEST]);
                    if (!is_null($pending)) {
                        $pending->delete();
                        return ['ok' => true, 'status' => 'unrequested', 'count' => $post->countFollowers(), 'msg' => 'درخواست دنبال کردن لغو شد'];
                    }
                    $post->likes()->create(['action' => Like::FOLLOW_REQUEST, 'user_id' => $this->id]);
                    $post->notify(new \App\Notifications\User\FollowRequestNotification($this));
                    return ['ok' => true, 'status' => 'requested', 'count' => $post->countFollowers(), 'msg' => 'درخواست دنبال کردن ارسال شد و پس از تایید کاربر دنبال می‌شود'];
                }
            }
            if ($post instanceof User && $this->isSuperAdmin()) {
                // A request sent earlier would otherwise stay pending beside the direct follow
                $post->likes()->where(['action' => Like::FOLLOW_REQUEST, 'user_id' => $this->id])->delete();
            }
            $post->likes()->create(['action' => 'follow', 'user_id' => $this->id]); // Like
            return ['ok' => true, 'status' => 'followed', 'count' => $post->likes()->where('action', 'follow')->count(), 'msg' => 'به دنبال شده ها اضافه شد'];
        }
    }

    public function unfollow($post)
    {
        $follow = $post->likes()->where('user_id', $this->id)->where(function ($query) {
            $query->where('action', 'follow')->orWhere('action', 'save');
        })->first();
        if (!is_null($follow)) {
            $follow->delete(); // Unlike
            return ['ok' => true, 'msg' => 'از دنبال شده ها حذف شد'];
        } else {
            return ['ok' => false, 'msg' => 'توسط شما دنبال نشده است'];
        }
    }

    public function unfollowAll($post_type)
    {
        if ($this->liked()->where('likeable_type', $post_type)->where(function ($query) {
            $query->where('action', 'follow')->orWhere('action', 'save');
        })->delete()) {
            return ['ok' => true, 'msg' => 'همه دنبال شده ها حذف شد'];
        } else {
            return ['ok' => true, 'msg' => 'دنبال شده ها خالی است'];
        }
    }


    public function UserRealName()
    {
        return  $this->fname . " " . $this->lname;
    }


    public function userAge(){
        $user_age = 0;

        if (!is_null($this->birthday)) {
            // Birthdays are stored in both calendars (profile form saves Jalali, admin saves
            // Gregorian); a year below 1700 is already Jalali and must not be converted again.
            $year = (int) substr(convert2english((string) $this->getRawOriginal('birthday')), 0, 4);
            $user_year = $year > 0 && $year < 1700
                ? $year
                : Jalalian::fromDateTime($this->birthday)->getYear();
            $currentYearShamsi = Jalalian::now()->getYear();
            $user_age = $currentYearShamsi - $user_year;
        }
        return $user_age;

    }


    public function reportsSent(): HasMany
    {
        return $this->hasMany(UserReport::class, 'reporter_id');
    }

    public function reportsReceived(): HasMany
    {
        return $this->hasMany(UserReport::class, 'reported_user_id');
    }


    //    public function notif()
    //    { //Followers
    //        return $this->morphMany(Noti::class, 'likeable');
    //    }

    public function likes()
    { //Followers

        return $this->morphMany(Like::class, 'likeable');
    }

    // Participants' 0.5-5 ratings of the competitions this user hosted
    private function hostedCompetitionRatings()
    {
        return Like::where(['action' => 'rate', 'likeable_type' => (new Competition())->getMorphClass()])
            ->whereIn('likeable_id', $this->competitions()->select('id'));
    }

    public function rateCount()
    {
        return $this->hostedCompetitionRatings()->count();
    }

    public function rateAverage()
    {
        return round($this->hostedCompetitionRatings()->avg('value') ?? 0, 1);
    }

    public function liked()
    { //Followings
        return $this->hasMany(Like::class, 'user_id', 'id');
    }

    public function countFollowers()
    {
        return $this->likes()
            ->where('action', 'follow')
            ->where('likeable_type', $this->getMorphClass())
            ->count();
    }

    public function countFollowings()
    {
        return $this->liked()
            ->where('action', 'follow')
            ->where('likeable_type', $this->getMorphClass())
            ->count();
    }

    public function awards()
    {
        return $this->meta()->where('key', 'Awarded')->with('match');
    }

    public function meta()
    {
        return $this->morphMany(Meta::class, 'metable');
    }

    public function resetToken()
    {
        return $this->hasMany(PasswordReset::class, 'user_id', 'id');
    }

    /** Game ids picked in onboarding, stored in meta `favorite_games` as a JSON array. */
    public function favoriteGameIds(): array
    {
        $value = $this->meta()->firstWhere('key', 'favorite_games')->value ?? '[]';

        return array_map('intval', json_decode($value, true) ?: []);
    }

    public function biography()
    {
        return !is_null($biography = $this->meta()->firstWhere(['key' => 'biography'])) ? $biography->value : null;
    }

    public function receiveSms()
    {
        $receiveSmsMeta = optional($this->meta()->where('key', 'receive_sms')->first());

        return !is_null(($receiveSmsMeta->value));
    }

    public function emailChats()
    {
        return !is_null($this->meta()->firstWhere(['key' => 'email_chats']));
    }

    public function emailNotifications()
    {
        return !is_null($this->meta()->firstWhere(['key' => 'email_notifications']));
    }

    public function feedSubscription()
    {
        return !is_null($this->meta()->firstWhere(['key' => 'feed_subscription']));
    }

    public function is_online()
    {
        return Cache::has('user-is-online-' . $this->id);
    }

    public function country()
    {
        return $this->hasOne(Country::class, 'id', 'country_id');
    }

    public function province()
    {
        return $this->hasOne(Province::class, 'id', 'province_id');
    }

    public function lastSeen()
    {
        if (is_null($this->last_seen)) {
            return 'خیلی وقت پیش';
        } else {
            return verta($this->last_seen)->formatDifference();
        }
    }

    public function city()
    {
        return $this->hasOne(City::class, 'id', 'city_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id', 'id');
    }

    public function isFullyBlocked(): bool
    {
        return (string) $this->type === (string) UserTypes::BANED->value
            || $this->hasActiveRestriction(UserRestrictionType::FULL_BLOCK);
    }

    public function hasActiveRestriction(UserRestrictionType $restriction): bool
    {
        return $this->userRestrictions()
            ->where('restriction_type', $restriction->value)
            ->where('is_active', true)
            ->exists();
    }

    public function userRestrictions()
    {
        return $this->hasMany(userRestriction::class, 'user_id', 'id');
    }

    public function url()
    {
        // Laravel 13 rejects empty route parameters; users who have not set a username yet have no profile URL.
        return filled($this->username) ? route('dashboard.user.profile', $this->username) : '#';
    }
    public function wallUrl($queryString="")
    {
        return filled($this->username) ? route('users.profile', $this->username . $queryString."#wall") : '#';
    }

    public function financials()
    {
        return $this->hasMany(Financial::class, 'user_id', 'id');
    }
    public function wallTransactions()
    {
        return $this->hasMany(WalletTransaction::class, 'user_id', 'id');
    }
    public function withdrawAmountOfTheDay()
    {
        return $this->frozenAssets()
            ->where('type',FrozenAssetTypes::WITHDRAW_REQUEST)
            ->where('status',FrozenAssetStatus::COMFIRTM)
            ->whereBetween('created_at',[now()->startOfDay(),now()->endOfDay()])
            ->sum('amount');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'user_id', 'id');
    }

    public function frozenAssets()
    {
        return $this->hasMany(FrozenAssets::class, 'user_id', 'id');
    }

    public function ownedTeams(): HasMany
    {
        return $this->hasMany(Team::class, 'owner_id');
    }

    public function competitions()
    {
        return $this->hasMany(Competition::class, 'user_id', 'id');
    }

    public function getCompetitionAbletonHaveDiscount()
    {
        return $this->competitions()
            ->isPublish()
            ->isNotStart();
    }


    public function displayName($showVipIcon=false)
    {
        $displayName = !empty($this->displayName) ? $this->displayName : $this->username;
        if($showVipIcon){
            // اگر کاربر VIP باشد، آیکون VIP اضافه شود
            $VipIcon = $this->isVIP() ? $this->getVIPIcon() : "";
            // بازگرداندن HTML معتبر

            return new HtmlString( $VipIcon  . " " . $displayName);
        }
        return  $displayName;

    }

    public function addProIcon()
    {
        return $this->isVIP() ? $this->getVIPIcon() : "";
    }

    public function displayNameWithlink()
    {
        $name = $this->displayName(false) ?? 'نام پیش‌فرض';

        return "<a style='color: red' href=\"{$this->url()}\">{$name}</a>";

    }



    public function events()
    {
        return $this->hasMany(Event::class, 'user_id', 'id');
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'user_id', 'id');
    }

    public function accessibleTickets()
    {
        return Ticket::visibleToAdmin()->where('user_id', '<>', '4453');
    }

    public function blueTick()
    {
        return $this->identified() || $this->isAdmin() || $this->meta()->where(['key' => 'blueTick'])->exists();
    }

    // official Atorit (GOD) and admins get their own tick colors so a verified user can't pass as staff
    public function tickType(): ?string
    {
        if ($this->type == UserTypes::GOD->value) {
            return 'atorit';
        }
        if ($this->type == UserTypes::ADMIN->value) {
            return 'admin';
        }
        return $this->blueTick() ? 'verified' : null;
    }

    public function tickIcon(string $extraClass = ''): string
    {
        $type = $this->tickType();
        if (!$type) {
            return '';
        }
        $title = [
            'atorit'   => 'حساب رسمی آتوریت',
            'admin'    => 'ادمین آتوریت',
            'verified' => 'احراز هویت شده',
        ][$type];
        $class = trim("icon-blue-tick tick--{$type} {$extraClass}");

        return '<i class="' . e($class) . '" title="' . $title . '"></i>';
    }

    public function questions()
    {
        return $this->hasMany(FAQ::class, 'user_id', 'id');
    }

    public function media()
    {
        return $this->hasMany(Media::class, 'user_id', 'id');
    }

    public function tweets()
    {
        return $this->hasMany(Tweet::class, 'from_id', 'id');
    }
    public function tweeted()
    {
        return $this->hasMany(Tweet::class, 'from_id', 'id');
    }

    public function chats()
    {
        return $this->morphToMany(Chat::class, 'chatable');
    }
    public function chatReceived()
    {
        return $this->hasMany(Chat::class, 'receiver_id');
    }



    public function participatedCompetitions()
    {
        return $this->morphToMany(Competition::class, 'participant')->distinct('competitions.id');
    }

    public function participatedCompetitionsPlacement()
    {
        return $this->morphToMany(Competition::class, 'participant')
            ->distinct('competitions.id')
            ->withPivot('placement');
    }

    public function participations()
    {
        return $this->morphMany(Participant::class, 'participant');
    }

    public function countParticipators()
    {
        return $this->competitions()->withCount('participants')->get()->pluck('participants_count')
            ->reduce(function ($carry, $item) {
                return $carry + $item;
            }, 0);
    }

    public function invites()
    {
        return $this->morphMany(Invite::class, 'invited');
    }

    public function gameSkills($limit = 10)
    {
        $levels = json_decode(Options::firstWhere('key', 'levels')->value, true);
        return $this->meta()
            ->where('key', 'LIKE', 'Game_Rank_%')
            ->where('value', '>=', @array_values($levels)[0])
            ->orderBy('value', 'DESC')
            ->take($limit)
            ->get()
            ->map(function ($rank) {
                $game_id = (int)substr($rank->key, 10);
                return Game::firstWhere(['id' => $game_id, 'publish' => '1']);
            })
            ->reject(function ($game) {
                return is_null($game);
            });
    }

    public function gameRanks()
    {
        return $this->meta()
            ->where('key', 'LIKE', "Game_Rank_%")
            ->whereNotNull('value')
            ->orderBy('value', 'DESC')
            ->get()
            ->map(function ($rank) {
                $game_id = substr($rank->key, 10);
                $game    = Game::find($game_id);
                if (is_null($game)) {
                    return false;
                }
                return [
                    'game_id'    => $game->id,
                    'url'        => route('games.single', $game->slug),
                    'rankAtGame' => $rank->value,
                    'name'       => [
                        'en' => $game->name,
                        'fa' => $game->faName, // nullable
                    ],
                ];
            });
    }


    public function setRankLogs($game_id, $scoreData)
    {
        $meta = $this->meta()->firstOrNew(['key' => "Log_Game_Rank_{$game_id}"]);

        $value = $meta->value;


        if (is_null($value)) {
            $meta->value = json_encode([$scoreData]);
        } else {
            $OldData = json_decode($meta->value, true);
            array_push($OldData, $scoreData);
            $meta->value = json_encode($OldData);
        }

        $meta->save();
    }


    public function rankAction($game_id, $score, $reduce = false)
    {
        $meta  = $this->meta()->firstOrNew(['key' => "Game_Rank_{$game_id}"]);
        $value = $meta->value;

        if ($reduce) {
            $meta->value = (int)$meta->value + $score;
        } else {
            $meta->value = (int)$score;
        }
        $meta->save();



        //setTotalRank For User
//        $this->setTotalRank();

    }

    public function setTotalRank(){
        $rank = $this->meta()
            ->where('key', 'LIKE', 'Game_Rank_%')
            ->whereNotNull('value')
            ->sum('value');
        $this->rank = (int)$rank;
        $this->save();
    }

    public function placement()
    {
        return self::where('rank', '>=', $this->rank)->count();
    }

    public function avatar($type = 'small')
    {
        $avatar = $this->meta()->with('media')->latest()->firstWhere(['key' => 'avatar']);
        if (is_null($avatar) || is_null($avatar->media)) {
            $avatar = asset('/assets/img/default.jpg');
            $size   = config("app.media.users.cropSizes.{$type}");
            if (!is_null($size)) {
                $avatar .= "&s={$size['w']}";
            }
        } else {
            $avatar = $avatar->media->url($type);
        }
        return $avatar;
    }

    public function banner()
    {
        $banner = $this->meta()->with('media')->latest()->firstWhere(['key' => 'banner']);
        if (is_null($banner) || is_null($banner->media)) {
            $banner = Media::firstWhere(['id' => 'default-users']);
        } else {
            $banner = $banner->media;
        }
        return $banner;
    }
    public function type()
    {
        $res = UserTypes::tryFrom(@$this->type);

        return [
            'id'   => $res?->value,
             'name' => $res?->label(),
         ];
    }

    public function status()
    {
        return $this->status;
    }

    // email sign-ups used to land in the phone column, so only a real number counts as a verified phone
    public function hasVerifiedPhone(): bool
    {
        return !is_null($this->phone_verified_at) && $this->phone && !filter_var($this->phone, FILTER_VALIDATE_EMAIL);
    }

    public function hasVerifiedEmail(): bool
    {
        return !is_null($this->email_verified_at) && (bool) $this->email;
    }

    public function hasVerifiedClub()
    {
        //TODO: check if user has verified club
        return false;
    }

    // Identity & Bank Accounts User Functions
    public function identity()
    {
        return $this->hasMany(Identity::class, 'user_id', 'id');
    }
    public function cards()
    {
        return $this->hasMany(Card::class, 'user_id', 'id');
    }
    // Users with a pending document or bank card who are not verified yet.
    // A first-time applicant has no `identified` meta row until an admin saves them.
    public function scopeAwaitingIdentityReview($query)
    {
        return $query
            ->where(function ($q) {
                $q->whereHas('identity', fn($identity) => $identity->where('status', 0))
                    ->orWhereHas('cards', fn($card) => $card->where('status', 0));
            })
            ->whereDoesntHave('meta', fn($meta) => $meta->where('key', 'identified')->where('value', '1'));
    }

    public function identified()
    {
        return $this->meta()->where(['key' => 'identified', 'value' => '1'])->exists();
    }
    public function nationalCard()
    {
        return $this->identity()
            ->where(['key' => 'nationalCard'])
            ->orderByRaw('status = 1 DESC, created_at DESC')
            ->first();
    }

    public function selfiePicture()
    {
        return $this->identity()
            ->where(['key' => 'selfiePicture'])
            ->orderByRaw('status = 1 DESC, created_at DESC')
            ->first();
    }

    public function bankAccount()
    {
        return $this->cards()
            ->orderByRaw('status = 1 DESC, created_at DESC')
            ->first();
    }

    public function clubPicture()
    {
        return $this->identity()
            ->where(['key' => 'clubPicture'])
            ->orderByRaw('status = 1 DESC, created_at DESC')
            ->first();
    }

    public function clubZipcode()
    {
        return $this->identity()
            ->where(['key' => 'clubZipcode'])
            ->orderByRaw('status = 1 DESC, created_at DESC')
            ->first();
    }

    public function clubPermit()
    {
        return $this->identity()
            ->where(['key' => 'clubPermit'])
            ->orderByRaw('status = 1 DESC, created_at DESC')
            ->first();
    }

    public function isAdmin()
    {
        return  in_array($this->type, UserTypes::adminCases() ) ;
    }

    // General manager (مدیرکل): exempt from follow, comment and message limits
    public function isSuperAdmin(): bool
    {
        return $this->type == UserTypes::GOD->value;
    }

    public function participateAction($competition)
    {
        return $competition->participateAction($this);
    }

    public function username()
    {
        return "@{$this->username}";
    }

    public function chatUrl()
    {
        // chats.js opens a conversation from ?chat_id=<MorphType>_<id>
        return route('chats', ['chat_id' => "User_{$this->id}"]);
    }

    public function isOnYourBlockList($user_id)
    {
        return !!Block::where('blocker_id', $this->id)->where('blocked_id', $user_id)->first();
    }

    public function iAmInHisBlockList($user_id)
    {
        if ($this->isSuperAdmin()) {
            return false;
        }

        return !!Block::where('blocked_id', $this->id)->where('blocker_id', $user_id)->first();
    }

    public function getAllMyBlockLists()
    {
        return Block::where('blocker_id', $this->id)->get();
    }

    /**
     * IDs of users involved in a block relationship with $this in either direction
     * (users I blocked, and users who blocked me). Used to hide posts/tweets both ways.
     */
    public function getBlockedRelationIds()
    {
        // Other users' blocks do not apply to the general manager; only their own block list does
        return Block::where('blocker_id', $this->id)
            ->when(!$this->isSuperAdmin(), fn ($query) => $query->orWhere('blocked_id', $this->id))
            ->get()
            ->map(fn ($block) => $block->blocker_id == $this->id ? $block->blocked_id : $block->blocker_id)
            ->unique()
            ->values();
    }

    public function checkouts()
    {
        return $this->hasMany(Checkout::class);
    }

    public function hasUserActiveCheckout()
    {
        return !!FrozenAssets::where(['user_id' => $this->id, 'status' => 1, 'type' => 'as_wallet'])->first();
    }



    public function allow_change_user_name()
    {
        $allow = $this->meta()->where('key', 'AllowChangeUserName')->first();

        // Never changed before: allowed.
        if (!$allow || $allow->value || !$allow->updated_at) {
            return true;
        }

        // Locked after a change; unlock once 60 days have passed.
        return (int) $allow->updated_at->diffInDays(Carbon::now(), true) >= 60;
    }


    public function allow_change_pass()
    {
        $allow = Auth::user()->meta()->firstOrNew(['key' => 'AllowChangePass']);
        return $allow->value != 0;
    }


    public function register_by_otp()
    {
        return Auth::user()->meta()->firstOrNew(['key' => 'RegisterWithOTP'])->value;
    }

    public static function isLegacyOtpPassword(string $password): bool
    {
        return hash_equals(self::LEGACY_OTP_PASSWORD_HASH, hash('sha256', $password));
    }

    /**
     * Account a new registration with this phone / email should sign into.
     * A deactivated or deleted owner gives the identifier up (and null is returned) so a new
     * account can be created; a restricted owner keeps it, otherwise re-registering would lift the restriction.
     */
    public static function findForRegistration(string $column, string $value): ?self
    {
        $user = self::withTrashed()->where($column, $value)->first();

        if (!$user || !$user->canBeReplacedByNewAccount()) {
            return $user;
        }

        $user->meta()->updateOrCreate(['key' => "released_{$column}"], ['value' => $value]);
        $user->{$column} = null;
        $user->{"{$column}_verified_at"} = null;
        $user->saveQuietly();

        return null;
    }

    public function canBeReplacedByNewAccount(): bool
    {
        return ($this->trashed() || $this->inactive)
            && (string) $this->type !== (string) UserTypes::BANED->value
            && !$this->userRestrictions()->where('is_active', true)->exists();
    }

    public static function create_guest_user($user_phone)
    {
        $is_email = filter_var($user_phone, FILTER_VALIDATE_EMAIL);

        $user = User::create([
            'username'          => Str::lower(Str::random(10)),
            'displayName'       => "کاربرمهمان",
            ($is_email ? 'email' : 'phone') => $user_phone,
            'country_id'        => 1,
            'type'              => UserTypes::USER->value,
            'password'          => Hash::make(Str::random(64)),
            ($is_email ? 'email_verified_at' : 'phone_verified_at') => Carbon::now(),
        ]);

        // ایجاد metaهای مربوط به کاربر
        $user->meta()->create(['key' => "AllowChangeUserName", 'value' => true]);
        $user->meta()->create(['key' => "RegisterWithOTP", 'value' => true]);
        $user->meta()->create(['key' => "AllowChangePass", 'value' => true]);
        $user->meta()->create(['key' => "profile_wizard_required", 'value' => true]);
        $user->meta()->create(['key' => "new_registration_user", 'value' => true]);

        return $user;
    }

    //new
    public function profileGames()
    {
        return $this->hasMany(UserProfileGame::class);
    }

    public function getPlayerProfileOfGames($gameID)
    {

        return  $this->profileGames()->whereIn('console_id' , $gameID)->first()->account_name ?? "تعریف نشده";
    }

    public function blockedUsers()
    {
        return $this->belongsToMany(User::class, 'blocks', 'blocker_id', 'blocked_id');
    }


    public function Activitylog()
    {
        return $this->hasMany(Activity::class, 'user_id', 'id');
    }


    public function User_change_data()
    {
        return $this->hasMany(User_logs::class, 'user_id', 'id');
    }

    public function MatchTimeConversations()
    {
        return $this->hasMany(MatchTimeConversation::class);
    }

    // تعریف ارتباط با جدول CompetitionBan
    public function isBanForThisCompetition()
    {
        return $this->hasMany(CompetitionBan::class, 'user_id', 'id');
    }

    // تعریف ارتباط با جدول CompetitionBan
    public function competitionCreatorBans()
    {
        return $this->hasMany(CompetitionBan::class, 'creator_id', 'id');
    }


    protected static function boot()
    {
        parent::boot();


        static::updating(function ($user) {
            $originalData = $user->getOriginal();
            $newData      = $user->getAttributes();

            $logData = [];

            // بررسی وجود کلید displayName در آرایه originalData و newData
            if (array_key_exists("displayName", $originalData) && array_key_exists("displayName", $newData) && $originalData["displayName"] != $newData["displayName"]) {
                $logData[] = [
                    'user_id'    => $user->id,
                    'type'       => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'data'       => 'نام نمایشی از ' . $originalData["displayName"] . ' به ' . $newData["displayName"] . ' تغییر پیدا کرد',
                ];
            }

            $oldPhone = $originalData["phone"]  ?? "";
            $newPhone = $originalData["phone"]  ?? "";

            if ($oldPhone != $newPhone) {
                $logData[] = [
                    'user_id'    => $user->id,
                    'type'       => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'data'       => 'شماره تماس از ' . $originalData["phone"] . ' به ' . $newData["phone"] . ' تغییر پیدا کرد',
                ];
            }

            if (!empty($logData)) {
                User_logs::insert($logData);
            }
        });
    }





    public function hasPendingFollowRequestFrom(int $userId)
    {
        return $this->likes()
                ->where('action', Like::FOLLOW_REQUEST)
                ->where('user_id', $userId)
                ->exists();
    }

    public function isFollower(int $userId)
    {
        return $this->likes()
                ->where('action', 'follow')
                ->where('user_id', $userId)
                ->where('likeable_type', $this->getMorphClass())
                ->count() > 0;
    }

    public function checkVipDeathLineTime()
    {
        // older purchases left several isPro rows; the newest one is the valid one
        $value = $this->meta()->where('key', 'isPro')->latest('id')->first()?->value;


        if(is_null($value)){
            $this->is_VIP = 0 ;
            $this->save();
        }else{

            $value = json_decode($value);
            $expiredAt = Carbon::parse($value->expired_at);

            if (Carbon::now()->greaterThan($expiredAt)) {
                $this->is_VIP = 0 ;
                $this->save();
            } else {
                //  $remainingMinutes = Carbon::now()->diffInMinutes($expiredAt);
                $this->is_VIP = 1 ;
                $this->save();
            }
        }

    }


    public function isVIP(): bool
    {

        if($this->isAdmin()){
            return  true;
        }

        $this->checkVipDeathLineTime();
        return  (bool)$this->is_VIP;
    }

    public function getVIPIcon()
    {
        return  '<i class="icon-pro" title="icon-pro"></i>';
    }


    public function complaints()
    {
        return $this->hasMany(Competition::class, 'user_id', 'id')
            ->whereHas("complaints")->get();
    }

    public function getGiftWallet() : float
    {
        return  (float) $this->meta()->firstOrNew(['key' => 'giftWallet'])->value;
    }

    public function amountPayFromGiftWallet()
    {
        $max = 200000;
        $gift_withdraw = $this->orders()->where('driver','wallet')
            ->where('status', PaymentStatuses::CONFIRMED->value) // pending, failed and refunded orders don't use the cap
            ->whereBetween('created_at', [Carbon::now()->subDays(7), Carbon::now()])
            ->sum('gift_withdraw');
        return $max - $gift_withdraw;


    }
    /**
     * Gift wallet share of a ticket costing $total: only competition tickets, at most 30% of a
     * competition's capacity may use the gift wallet, weekly cap per user.
     * The join modal, the payment strategy choice and both wallet payments all rely on this.
     */
    public function usableGiftAmount($orderable, int $total, ?string &$restriction = null): int
    {
        $restriction = null;
        if (!$orderable instanceof Competition || $total <= 0) {
            return 0;
        }

        $giftBalance = (int) $this->getGiftWallet();
        if ($giftBalance <= 0) {
            return 0;
        }

        if ($orderable->orders()->where('gift_withdraw', '!=', 0)->where('orders.status', PaymentStatuses::CONFIRMED->value)->count() + 1 > (30 * $orderable->capacity / 100)) {
            $restriction = 'capacity';
            return 0;
        }

        $remainingWeekly = max(0, (int) $this->amountPayFromGiftWallet());
        if ($remainingWeekly < min($giftBalance, $total)) {
            $restriction = 'weekly_limit';
        }

        return min($giftBalance, $remainingWeekly, $total);
    }
    public function amountPayFromWallet()
    {
        $max = 1000000;
        $gift  = $this->amountPayFromGiftWallet();
        $wallet = $this->orders()->where('driver','wallet')
            ->whereBetween('created_at', [Carbon::now()->subDays(7), Carbon::now()])
            ->sum('payed');
        // wallet part of combined (wallet + gateway) orders
        $wallet += $this->orders()->where('status', PaymentStatuses::CONFIRMED->value)
            ->whereBetween('created_at', [Carbon::now()->subDays(7), Carbon::now()])
            ->sum('wallet_used');
        return $max - ($wallet - $gift);


    }
    public function updateGiftWallet( $newBalance)
    {
        // به‌روزرسانی موجودی کیف پول هدیه
        $meta = $this->meta()->firstOrNew(['key' => 'giftWallet']);
        $meta->value = $newBalance;
        $meta->save();
    }


    public function getUnreadNotifications(){
        return $this->unreadNotifications()->whereIn('type',config('app.dashboard.notificationTypes'));

    }


    public function getMatchStats()
    {
        $participantUuids = $this->participations()->pluck('id');


        $matches = $this->participations()
            ->with('matches')
            ->get()
            ->pluck('matches')
            ->flatten();


        $totalMatches = $matches->count();

        $wins = $matches->filter(function ($match) use ($participantUuids) {
            // بررسی برد کاربر بر اساس UUID های مشارکت‌کننده
            return $participantUuids->contains($match->winner);
        })->count();

        $losses = $matches->filter(function ($match) use ($participantUuids) {
            // بررسی باخت کاربر: برنده نباید یکی از UUID های کاربر باشد و برنده باید وجود داشته باشد
            return !$participantUuids->contains($match->winner) && $match->winner !== null;
        })->count();



        return [
            'total_matches' => $totalMatches,
            'wins' => $wins,
            'losses' => $losses,
        ];
    }

    public function getMatchStatsByGame( int $gameId)
    {
        // فقط UUID های Participant مربوط به بازی مشخص شده
        $participantUuids = $this->participations()
            ->whereHas('competition', function ($query) use ($gameId) {
                $query->where('game_id', $gameId); // بررسی مستقیم فیلد game_id
            })
            ->pluck('id');



        $matches = $this->participations()
            ->with(['matches' => function ($query) use ($gameId) {
                $query->whereHas('competition', function ($query) use ($gameId) {
                    $query->where('game_id', $gameId); // بررسی مستقیم فیلد game_id
                });
            }])
            ->get()
            ->pluck('matches')
            ->flatten();



        $totalMatches = $matches->count();

        // محاسبه بردها
        $wins = $matches->filter(function ($match) use ($participantUuids) {
            return $participantUuids->contains($match->winner);
        })->count();

        // محاسبه باخت‌ها
        $losses = $matches->filter(function ($match) use ($participantUuids) {
            return !$participantUuids->contains($match->winner) && $match->winner !== null;
        })->count();

        return [
            'game_id' => $gameId,
            'total_matches' => $totalMatches,
            'wins' => $wins,
            'losses' => $losses,
        ];
    }


    public function fetchOldFreezePrizeForAwards(int $competitionID){

        //Decrease and Freeze Prize Amount
        $freezeAssetOlds = $this->frozenAssets()->firstWhere([
            'type'           => FrozenAssetTypes::AS_AWARD,
            'status'         => 1,
            'competition_id' => $competitionID,
        ]);

        $oldFreezeAsset = 0 ;
        if (!is_null($freezeAssetOlds)) {
            $oldFreezeAsset = $freezeAssetOlds->amount;
        }
        return $oldFreezeAsset;

    }

    public function frozenAssetsForCancellation(int $competitionID){
        return $this->frozenAssets()->firstWhere([
            'type'           => FrozenAssetTypes::CANCELLATION_PRICE,
            'status'         => 1,
            'competition_id' => $competitionID,
        ]);

    }

    public function frozenAssetsForEntrance(int $competitionID)
    {
        return $this->frozenAssets()->where([
            'type'           => FrozenAssetTypes::AS_ENTER,
            'status'         => 1,
            'competition_id' => $competitionID,
        ])->get();
    }

    public function fetchOldFrozenAssetsForCancellation(int $competitionID) :float
    {
        $oldFreezeAsset = $this->frozenAssetsForCancellation($competitionID);
        $amount = 0 ;
        if (!is_null($oldFreezeAsset)) {
            $amount = (float)$oldFreezeAsset->amount;
        }

        return  $amount;

    }

    // dontHaveGameAccount
    public function dontHaveGameAccount(Competition $competition)
    {

        if(!$competition->isOnline()){
            return false;
        }

        $competition_consoles = $competition->consoles()->get()->pluck("id");

        if ($this->profileGames->whereIn('console_id', $competition_consoles)->count() <= 0) {
            return true;
        }
        return false;
    }
}
