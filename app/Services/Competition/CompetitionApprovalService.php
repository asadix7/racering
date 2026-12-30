<?php

namespace App\Services\Competition;

use App\Competition\Commands\CancelCompetitionCommand;
use App\Enums\FrozenAssetTypes;
use App\Enums\SiteEarnTypesEnum;
use App\Enums\TicketStatus;
use App\Events\Competition\CompetitionSaved;
use App\Models\Category;
use App\Models\Competition\Competition;
use App\Models\Competition\CompetitionRevision;
use App\Models\Enums\CompetitionApprovalStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Notifications\competition\CompetitionApprovalNotification;
use App\Services\CompetitionService;
use App\Services\Ticket\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * تایید / رد مسابقات و ویرایش‌های آن‌ها توسط مدیریت سایت
 */
class CompetitionApprovalService
{
    public const PENDING_GALLERY_KEY = 'pending_gallery';

    /** fields of the settings form that are never stored in a revision */
    private const IGNORED_PAYLOAD_KEYS = ['_token', 'action', 'file', 'attachments'];

    private CompetitionService $competitionService;
    private TicketService $ticketService;

    public function __construct(CompetitionService $competitionService, TicketService $ticketService)
    {
        $this->competitionService = $competitionService;
        $this->ticketService      = $ticketService;
    }

    /**
     * Should a change made by $user on this competition wait for admin approval?
     * Only live (approved) competitions edited by a non-admin are held; anything not yet live is edited directly.
     */
    public function mustHoldChanges(Competition $competition, ?User $user): bool
    {
        return $competition->isVisible() && !($user && $user->isAdmin());
    }

    // ------------------------------------------------------------------
    //  Revisions (held edits)
    // ------------------------------------------------------------------

    public function pendingRevision(Competition $competition, User $user): CompetitionRevision
    {
        return $competition->pendingRevision()->first()
            ?? $competition->revisions()->create([
                'user_id' => $user->id,
                'status'  => CompetitionApprovalStatus::PENDING,
            ]);
    }

    public function holdSettings(Competition $competition, User $user, array $input): CompetitionRevision
    {
        $revision          = $this->pendingRevision($competition, $user);
        $revision->payload = collect($input)->except(self::IGNORED_PAYLOAD_KEYS)->toArray();
        $revision->user_id = $user->id;
        $revision->save();

        return $revision;
    }

    /**
     * Held settings change from a competition admin without full access.
     * Merged into the pending revision: into the owner's full payload when there is one, else kept as a limited payload.
     */
    public function holdLimitedSettings(Competition $competition, User $user, array $data): CompetitionRevision
    {
        $revision = $this->pendingRevision($competition, $user);
        $payload  = (array) $revision->payload;

        if (empty($payload) || LimitedSettingsService::isLimitedPayload($payload)) {
            $payload[LimitedSettingsService::LIMITED_FLAG] = 1;
        }

        $revision->payload = array_merge($payload, $data);
        $revision->save();

        return $revision;
    }

    /** @param string $key thumbnail | banner */
    public function holdMediaSelection(Competition $competition, User $user, string $key, $mediaId): void
    {
        $revision        = $this->pendingRevision($competition, $user);
        $media           = $revision->media ?? [];
        $media[$key]     = $mediaId;
        $revision->media = $media;
        $revision->save();
    }

    public function holdMediaRemoval(Competition $competition, User $user, $mediaId): void
    {
        $revision        = $this->pendingRevision($competition, $user);
        $media           = $revision->media ?? [];
        $media['remove'] = array_values(array_unique(array_merge($media['remove'] ?? [], [(string) $mediaId])));
        $revision->media = $media;
        $revision->save();
    }

    // ------------------------------------------------------------------
    //  Admin decisions
    // ------------------------------------------------------------------

    public function approve(Competition $competition, User $admin, ?string $note = null): string
    {
        if (!$competition->isApproved()) {
            $this->approveNewCompetition($competition, $admin, $note);
            $this->notifyOwner($competition, true, false, $note);

            return 'مسابقه تایید و منتشر شد';
        }

        $revision = $competition->pendingRevision()->first();
        if (is_null($revision)) {
            throw new \Exception('ویرایشی برای بررسی وجود ندارد');
        }

        $this->approveRevision($competition, $revision, $admin, $note);
        $this->notifyOwner($competition->fresh(), true, true, $note);

        return 'تغییرات مسابقه تایید و اعمال شد';
    }

    public function reject(Competition $competition, User $admin, string $note): string
    {
        if (!$competition->isApproved()) {
            if ($competition->isRejected()) {
                throw new \Exception('این مسابقه قبلا رد شده است');
            }
            $this->rejectNewCompetition($competition, $admin, $note);
            $this->notifyOwner($competition, false, false, $note);

            return 'مسابقه رد شد و وجه بلوکه شده به سازنده بازگشت';
        }

        $revision = $competition->pendingRevision()->first();
        if (is_null($revision)) {
            throw new \Exception('ویرایشی برای بررسی وجود ندارد');
        }

        $this->rejectRevision($competition, $revision, $admin, $note);
        $this->notifyOwner($competition, false, true, $note);

        return 'تغییرات مسابقه رد شد';
    }

    private function approveNewCompetition(Competition $competition, User $admin, ?string $note): void
    {
        if ($competition->is_team) {
            DB::transaction(function () use ($competition, $admin, $note) {
                app(TeamCompetitionObligations::class)->lockGame(\App\Models\Game::findOrFail($competition->game_id));
                User::query()->lockForUpdate()->findOrFail($competition->user_id);
                $competition->refresh();
                $locked = Competition::query()->lockForUpdate()->findOrFail($competition->id);
                if (!$admin->isAdmin() || !$locked->is_team || !$locked->isPendingApproval()) {
                    throw new \Illuminate\Auth\Access\AuthorizationException();
                }
                app(TeamCompetitionAwardFunding::class)->assertFunded($locked);
                $locked->forceFill([
                    'approval_status' => CompetitionApprovalStatus::APPROVED,
                    'approval_note' => $note,
                    'approved_at' => now(),
                    'approved_by' => $admin->id,
                ])->save();
            }, 3);
            $competition->refresh();
            $this->announce($competition);
            return;
        }

        $firstApproval = is_null($competition->approved_at);

        $competition->forceFill([
            'approval_status' => CompetitionApprovalStatus::APPROVED,
            'approval_note'   => $note,
            'approved_at'     => now(),
            'approved_by'     => $admin->id,
        ])->save();

        if ($firstApproval) {
            $this->announce($competition);
        }
    }

    private function rejectNewCompetition(Competition $competition, User $admin, string $note): void
    {
        DB::transaction(function () use ($competition, $admin, $note) {
            if ($competition->is_team) {
                app(TeamCompetitionObligations::class)->lockGame(\App\Models\Game::findOrFail($competition->game_id));
                User::query()->lockForUpdate()->findOrFail($competition->user_id);
                $locked = Competition::query()->lockForUpdate()->findOrFail($competition->id);
                if (!$admin->isAdmin() || !$locked->is_team || !$locked->isPendingApproval()
                    || $locked->participants()->exists() || $locked->orders()->exists()) {
                    throw new \Illuminate\Auth\Access\AuthorizationException();
                }
                app(TeamCompetitionAwardFunding::class)->assertFunded($locked);
                $locked->forceFill([
                    'approval_status' => CompetitionApprovalStatus::REJECTED,
                    'approval_note' => $note,
                    'approved_by' => $admin->id,
                ])->save();
                app(TeamCompetitionAwardFunding::class)->refundRejection($admin, $locked);
                $creator = User::query()->lockForUpdate()->findOrFail($locked->user_id);
                $commission = $locked->siteEarn()->where('type', SiteEarnTypesEnum::COMPETITION->value)->lockForUpdate()->get();
                $amount = $commission->sum('amount');
                if ($amount < 0 || $amount > 9_999_999_999_999 || floor((float) $amount) != $amount) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['wallet' => 'کارمزد ثبت‌شده معتبر نیست.']);
                }
                $amount = (int) $amount;
                if ($amount > 0) {
                    if (User::query()->whereKey($creator->id)->where('wallet', '<=', 9_999_999_999_999 - $amount)
                        ->increment('wallet', $amount) !== 1) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['wallet' => 'موجودی مقصد خارج از محدوده معتبر است.']);
                    }
                    $creator->refresh();
                    WalletTransaction::create([
                        'user_id' => $creator->id, 'amount' => $amount, 'type' => WalletTransaction::CREDIT,
                        'description' => 'بازگشت کمیسیون سایت به دلیل رد مسابقه توسط مدیریت',
                        'transactionable_id' => $locked->id, 'transactionable_type' => morphName($locked),
                        'data' => json_encode(['walletBalance' => $creator->wallet], JSON_THROW_ON_ERROR),
                    ]);
                }
                $commission->each->delete();
                return;
            }
            $this->refundCompetitionFees($competition);

            $competition->forceFill([
                'approval_status' => CompetitionApprovalStatus::REJECTED,
                'approval_note'   => $note,
                'approved_by'     => $admin->id,
            ])->save();
        });
    }

    private function approveRevision(Competition $competition, CompetitionRevision $revision, User $admin, ?string $note): void
    {
        DB::transaction(function () use ($competition, $revision, $admin, $note) {
            if (!empty($revision->payload)) {
                $this->applySettingsAsOwner($competition, $revision->payload);
            }

            $this->applyMedia($competition, $revision);

            $revision->forceFill([
                'status'      => CompetitionApprovalStatus::APPROVED,
                'admin_note'  => $note,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ])->save();

            $competition->forceFill(['approval_note' => $note])->save();
        });
    }

    private function rejectRevision(Competition $competition, CompetitionRevision $revision, User $admin, string $note): void
    {
        DB::transaction(function () use ($competition, $revision, $admin, $note) {
            $this->discardPendingMedia($competition);

            $revision->forceFill([
                'status'      => CompetitionApprovalStatus::REJECTED,
                'admin_note'  => $note,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ])->save();

            $competition->forceFill(['approval_note' => $note])->save();
        });
    }

    // ------------------------------------------------------------------
    //  Applying a revision
    // ------------------------------------------------------------------

    /**
     * Replay the held settings through the normal edit flow, authenticated as the owner,
     * so owner-only restrictions (slug, online status, prizes…) apply exactly as if the owner had saved directly.
     */
    private function applySettingsAsOwner(Competition $competition, array $payload): void
    {
        $owner = $competition->creator();
        $admin = Auth::user();

        Auth::setUser($owner);
        try {
            if (LimitedSettingsService::isLimitedPayload($payload)) {
                unset($payload[LimitedSettingsService::LIMITED_FLAG]);
                app(LimitedSettingsService::class)->apply($competition, $payload);

                return;
            }

            $request = new Request($payload);
            $this->competitionService->editCompetition($request, $competition, $owner);

            if ($competition->wasChanged('start_at') && $competition->isHaveParticipant()) {
                self::applyStartAtPenalty($competition, false);
            }
        } finally {
            if ($admin) {
                Auth::setUser($admin);
            }
        }
    }

    /** penalty taken from the cancellation deposit when the start time of a competition with players is moved */
    public static function applyStartAtPenalty(Competition $competition, bool $byAdmin): void
    {
        if ($byAdmin) {
            $penaltyPercent = Competition::PENALTY[3];
        } elseif ($competition->start_at_update_count < 3) {
            $competition->start_at_update_count += 1;
            $competition->save();
            $penaltyPercent = Competition::PENALTY[$competition->start_at_update_count];
        } else {
            return;
        }

        $frozenAsset = $competition->creator()->frozenAssetsForCancellation($competition->id);
        if ($frozenAsset) {
            $frozenAsset->amount = $frozenAsset->amount - (($frozenAsset->amount * $penaltyPercent) / 100);
            $frozenAsset->save();
        }
    }

    private function applyMedia(Competition $competition, CompetitionRevision $revision): void
    {
        $disk  = config('app.media.competitions.disk');
        $media = $revision->media ?? [];

        // new uploads become part of the live gallery
        $competition->meta()->where('key', self::PENDING_GALLERY_KEY)->update(['key' => 'gallery']);

        foreach (['thumbnail', 'banner'] as $key) {
            if (!array_key_exists($key, $media)) {
                continue;
            }
            if (empty($media[$key])) {
                $competition->meta()->where('key', $key)->delete();
            } else {
                $competition->meta()->updateOrCreate(['key' => $key], ['value' => $media[$key]]);
            }
        }

        foreach ($revision->removedMediaIds() as $mediaId) {
            $gallery = $competition->meta()->with('media')->firstWhere(['key' => 'gallery', 'value' => $mediaId]);
            if ($gallery && $gallery->media) {
                $competition->meta()->whereIn('key', ['thumbnail', 'banner'])->where('value', $mediaId)->delete();
                $gallery->media->remove($disk);
            }
        }
    }

    private function discardPendingMedia(Competition $competition): void
    {
        $disk = config('app.media.competitions.disk');

        $competition->meta()->with('media')->where('key', self::PENDING_GALLERY_KEY)->get()
            ->each(function ($meta) use ($disk) {
                $meta->media ? $meta->media->remove($disk) : $meta->delete();
            });
    }

    // ------------------------------------------------------------------
    //  Side effects
    // ------------------------------------------------------------------

    /** what used to happen right after creation: followers notification, match listeners and the "new competition" tweet */
    public function announce(Competition $competition): void
    {
        $owner = $competition->creator();

        try {
            CompetitionSaved::dispatch($competition, $owner);
        } catch (\Throwable $e) {
            Log::channel('debug')->error('CompetitionSaved after approval failed', [$competition->id, $e->getMessage()]);
        }

        $owner->tweets()->create([
            'from_id' => $owner->id,
            'to_id'   => $owner->id,
            'title'   => 'مسابقه جدید ایجاد شد',
            'type'    => 'competition',
            'publish' => 1,
            'content' => [
                'competition_id' => $competition->id,
            ],
        ]);
    }

    /** give back everything frozen / taken when the competition was submitted */
    private function refundCompetitionFees(Competition $competition): void
    {
        /** @var CancelCompetitionCommand $cancelCommand */
        $cancelCommand = app()->make(CancelCompetitionCommand::class);
        $cancelCommand->refundAwardsFrozen($competition);

        $creator = $competition->creator();

        $cancellationFreeze = $creator->frozenAssets()
            ->where('type', FrozenAssetTypes::CANCELLATION_PRICE)
            ->where('status', 1)
            ->where('competition_id', $competition->id)
            ->get();
        $this->credit($creator, $competition, $cancellationFreeze->sum('amount'), 'بازگشت وجه بلوکه شده لغو مسابقه به دلیل رد مسابقه توسط مدیریت');
        $cancellationFreeze->each->delete();

        $commission = $competition->siteEarn()->where('type', SiteEarnTypesEnum::COMPETITION->value)->get();
        $this->credit($creator, $competition, $commission->sum('amount'), 'بازگشت کمیسیون سایت به دلیل رد مسابقه توسط مدیریت');
        $commission->each->delete();
    }

    private function credit(User $creator, Competition $competition, $amount, string $description): void
    {
        $amount = (float) $amount;
        if ($amount <= 0) {
            return;
        }

        $creator->wallet += $amount;
        $creator->save();

        WalletTransaction::create([
            'data'                 => json_encode(['walletBalance' => $creator->wallet]),
            'user_id'              => $creator->id,
            'amount'               => $amount,
            'description'          => $description,
            'type'                 => WalletTransaction::CREDIT,
            'transactionable_id'   => $competition->id,
            'transactionable_type' => morphName($competition),
        ]);
    }

    /** dashboard notification + email + short SMS, and the full text as a ticket */
    private function notifyOwner(Competition $competition, bool $approved, bool $isEdit, ?string $note): void
    {
        $owner        = $competition->creator();
        $notification = new CompetitionApprovalNotification($competition, $approved, $isEdit, $note);

        try {
            $owner->notify($notification);
        } catch (\Throwable $e) {
            Log::channel('debug')->error('Competition approval notification failed', [$competition->id, $e->getMessage()]);
        }

        try {
            $this->sendTicket($competition, $owner, $notification);
        } catch (\Throwable $e) {
            Log::channel('debug')->error('Competition approval ticket failed', [$competition->id, $e->getMessage()]);
        }
    }

    private function sendTicket(Competition $competition, User $owner, CompetitionApprovalNotification $notification): void
    {
        $sender = User::query()->where('username', 'admin')->first() ?? Auth::user();

        $department = $this->reviewDepartmentId();

        $ticket = $this->ticketService->createNewTicket($owner, collect([
            'subject'        => 'نتیجه بررسی مسابقه ' . $competition->title,
            'competition_id' => $competition->id,
            'department_id'  => $department,
        ]));

        $this->ticketService->addMessage($ticket, collect([
            'text' => $notification->title() . "\n\n" . $notification->text(),
            'user' => $sender,
        ]));

        $this->ticketService->changeTicketStatus($ticket, TicketStatus::ANSWER);
    }

    /** ticket department «بررسی مسابقات» (created by the migration, recreated here if an admin deleted it) */
    private function reviewDepartmentId(): int
    {
        $type       = morphName(Ticket::class);
        $department = Category::query()->where('type', $type)->where('slug', 'competition-review')->first();

        if (is_null($department)) {
            $department = new Category();
            $department->forceFill(['name' => 'بررسی مسابقات', 'slug' => 'competition-review', 'type' => $type])->save();
        }

        return $department->id;
    }
}
