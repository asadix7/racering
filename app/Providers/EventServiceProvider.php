<?php

namespace App\Providers;

use App\Events\Competition\AnnouncementCompetitionEvent;
use App\Events\TicketNewMessageAdded;
use App\Events\TicketSaved;
use App\Events\User\ChangeSettings;
use App\Events\User\ChangeTicketStatusEvent;
use App\Events\User\UserTweetTaged;
use App\Events\UserTaged;
use App\Events\PostUserTaged;
use App\Events\Competition\CompetitionSaved;
use App\Events\Competition\CompetitionUpdated;
use App\Events\Competition\InvitedToCompetitionEvent;
use App\Events\Competition\RegisterCompetition;
use App\Events\Competition\SetMedalEvent;
use App\Events\Competition\WithdrawCompetition;
use App\Events\CreateEliminationMatches;
use App\Events\LikeTableCreateNewActionEvent;
use App\Events\Match\MatchTimeConversationStatusUpdatedToAccept;
use App\Events\Match\SetFinalTimeForMatchEvent;
use App\Events\Match\SetMatchResult;
use App\Listeners\ActiveUserAfterLogin;
use App\Listeners\SendNotif;
use App\Listeners\PostSendNotif;
use App\Listeners\Competition\AnnouncementCompetitionListener;
use App\Listeners\Competition\CapacityPercentageCompetitionListener;
use App\Listeners\Competition\HandleCompetitionUpdateNotification;
use App\Listeners\Competition\InvitedCompetitionListener;
use App\Listeners\Competition\MedalCompetitionListener;
use App\Listeners\Competition\RegisterCompetitionListener;
use App\Listeners\Competition\SendCompetitionNotification;
use App\Listeners\Competition\WithdrawCompetitionListener;
use App\Listeners\LikeTableListener;
use App\Listeners\Match\CreateEliminationMatch;
use App\Listeners\Match\SendNotificationAndSelCompetitionLogToParticipants;
use App\Listeners\Match\UpdateFinalTimeForMatch;
use App\Listeners\Match\SetMatchResultListener;
use App\Listeners\SendTicketMessageAdded;
use App\Listeners\SendTicketSavedNotification;
use App\Listeners\TweetTagedSendNotif;
use App\Listeners\User\SettingsUpdateListener;
use App\Listeners\User\TicketUpdateListener;
use App\Models\Comment;
use App\Models\Competition\Competition;
use App\Models\FrozenAssets;
use App\Models\Invite;
use App\Models\Like;
use App\Models\MatchTimeConversation;
use App\Models\Medal;
use App\Models\Meta;
use App\Models\Order;
use App\Models\Participant;
use App\Models\Ticket;
use App\Models\Tweet;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Observers\ChangeTicketStatus;
use App\Observers\CommentObserver;
use App\Observers\CompetitionMetaObserver;
use App\Observers\CompetitionObserver;
use App\Observers\FrozenAssetsObserver;
use App\Observers\InviteObserver;
use App\Observers\CompetitionAdminObserver;
use App\Models\CompetitionAdmin;
use App\Observers\LikeablesObserver;
use App\Observers\MatchTimeConversationObserver;
use App\Observers\MedalObserver;
use App\Observers\OrderObserver;
use App\Observers\ParticipateObserver;
use App\Observers\TweetObserver;
use App\Observers\UserObserver;
use App\Observers\WalletTransactionObserver;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array
     */
    protected $listen = [
        \Illuminate\Notifications\Events\NotificationSent::class => [
            \App\Listeners\SendWebPushForNotification::class,
            \App\Listeners\BroadcastNotificationInboxChange::class,
        ],
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        \SocialiteProviders\Manager\SocialiteWasCalled::class => [
            'SocialiteProviders\\Zoho\\ZohoExtendSocialite@handle',
            'SocialiteProviders\\Discord\\DiscordExtendSocialite@handle',
        ],
        CompetitionSaved::class => [
            SendCompetitionNotification::class,
        ],
        CompetitionUpdated::class => [
            HandleCompetitionUpdateNotification::class,
        ],
        WithdrawCompetition::class => [
            WithdrawCompetitionListener::class,
        ],
        RegisterCompetition::class => [
            RegisterCompetitionListener::class,
            CapacityPercentageCompetitionListener::class,
        ],
        InvitedToCompetitionEvent::class => [
            InvitedCompetitionListener::class,
        ],
        SetMatchResult::class => [
            SetMatchResultListener::class,
        ],
        AnnouncementCompetitionEvent::class => [
            AnnouncementCompetitionListener::class,
        ],
        MatchTimeConversationStatusUpdatedToAccept::class => [
            UpdateFinalTimeForMatch::class,
        ],
        SetFinalTimeForMatchEvent::class => [
            SendNotificationAndSelCompetitionLogToParticipants::class,
        ],
        LikeTableCreateNewActionEvent::class => [
            LikeTableListener::class,
        ],
        CreateEliminationMatches::class => [
            CreateEliminationMatch::class,
        ],
        SetMedalEvent::class => [
            MedalCompetitionListener::class,
        ],
        Login::class => [
            'App\Listeners\UserLoginLogoutListener@handleLogin',
            ActiveUserAfterLogin::class,
        ],
        Logout::class => [
            'App\Listeners\UserLoginLogoutListener@handleLogout',
        ],
        UserTaged::class => [ //Comment
            SendNotif::class,
        ],
        PostUserTaged::class => [
            PostSendNotif::class,
        ],
        UserTweetTaged::class => [
            TweetTagedSendNotif::class,
        ],
        ChangeSettings::class => [
            SettingsUpdateListener::class,
        ],
        ChangeTicketStatusEvent::class => [
            TicketUpdateListener::class,
        ],
        TicketSaved::class => [
            SendTicketSavedNotification::class,
        ],
        TicketNewMessageAdded::class => [
            SendTicketMessageAdded::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        \App\Support\CompetitionLive::register();

        //Define Observers
        Invite::observe(InviteObserver::class);
        CompetitionAdmin::observe(CompetitionAdminObserver::class);
        Participant::observe(ParticipateObserver::class);
        // Medal::observe(MedalObserver::class);
        Order::observe(OrderObserver::class);
        Competition::observe(CompetitionObserver::class);
        Meta::observe(CompetitionMetaObserver::class);
        Ticket::observe(ChangeTicketStatus::class);
        User::observe(UserObserver::class);
        Like::observe(LikeablesObserver::class);
        FrozenAssets::observe(FrozenAssetsObserver::class);
        Comment::observe(CommentObserver::class);
        Tweet::observe(TweetObserver::class);
        MatchTimeConversation::observe(MatchTimeConversationObserver::class);
        WalletTransaction::observe(WalletTransactionObserver::class);

    }
}
