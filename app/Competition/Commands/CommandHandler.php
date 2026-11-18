<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Admin\CancelAdminInviteCommand;
use App\Competition\Commands\Admin\InviteAdminCommand;
use App\Competition\Commands\Admin\RemoveAdminCommand;
use App\Competition\Commands\Admin\UpdateAdminPermissionsCommand;
use App\Competition\Commands\Admin\UpdateLimitedSettingsCommand;
use App\Competition\Commands\Frontend\AddNewCommentCommand;
use App\Competition\Commands\Frontend\AnnouncementsCommand;
use App\Competition\Commands\Frontend\BuyTicketCommand;
use App\Competition\Commands\Frontend\CommentsCommand;
use App\Competition\Commands\Frontend\DeleteCommentCommand;
use App\Competition\Commands\Frontend\GalleryCommand;
use App\Competition\Commands\Frontend\LogsCommand;
use App\Competition\Commands\User\TournamentWithdrawalPolicyCommand;
use App\Competition\Interfaces\Command;
use Exception;
use Illuminate\Support\Facades\Log;

class CommandHandler
{
    protected $commands = [];
    public function __construct()
    {
    }
    public function register($action, Command $command)
    {
        $this->commands[$action] = app()->make($command);
    }
    public function registerBaseCompetitionCommands()
    {
        $this->commands['cancel']          = app()->make(CancelCompetitionCommand::class);
        $this->commands['start']           = app()->make(StartCompetitionCommand::class);
        $this->commands['shuffle']         = app()->make(ShuffleCompetitionCommand::class);
        $this->commands['restrict']        = app()->make(RestrictCompetitionCommand::class);
        $this->commands['unrestrict']      = app()->make(UnRestrictCompetitionCommand::class);
        $this->commands['cancel-invite']   = app()->make(CancelInviteCompetitionCommand::class);
        $this->commands['set-result']      = app()->make(SetResultCompetitionCommand::class);
        $this->commands['add-match']      = app()->make(AddMatchCompetitionCommand::class);
        $this->commands['upload-media']    = app()->make(UploadMediaCompetitionCommand::class);
        $this->commands['remove-media']    = app()->make(RemoveMediaCompetitionCommand::class);
        $this->commands['media-info']      = app()->make(MediaInfoCompetitionCommand::class);
        $this->commands['new-step']        = app()->make(NewStepCompetitionCommand::class);
        $this->commands['set-time']        = app()->make(SetTimeCompetitionCommand::class);
        $this->commands['update-settings'] = app()->make(UploadSettingsCompetitionCommand::class);
        $this->commands['invite']          = app()->make(InvitePlayerCommand::class);
        $this->commands['makeGroups']      = app()->make(MakeGroupsCompetitionCommand::class);
        $this->commands['drawLeague']      = app()->make(DrawLeagueCompetitionCommand::class);
        $this->commands['showMatches']     = app()->make(ShowMatchesCompetitionCommand::class);
        $this->commands['set-match-time']  = app()->make(SetTimeMatchCommand::class);

        $this->commands['update-settings-limited'] = app()->make(UpdateLimitedSettingsCommand::class);
        $this->commands['invite-admin']            = app()->make(InviteAdminCommand::class);
        $this->commands['cancel-admin-invite']     = app()->make(CancelAdminInviteCommand::class);
        $this->commands['update-admin']            = app()->make(UpdateAdminPermissionsCommand::class);
        $this->commands['remove-admin']            = app()->make(RemoveAdminCommand::class);
    }

    public function registerBaseMatchCommands()
    {
        $this->commands['accept-match-time'] = app()->make(AcceptMatchTimeCommand::class);
        $this->commands['set-match-time']    = app()->make(SetTimeMatchCommand::class);
    }
    public function registerWithdrawTournamentCommands()
    {
        $this->commands['withdraw-from-tournament'] = app()->make(TournamentWithdrawalPolicyCommand::class);
    }

    public function registerFrontendCommands()
    {
        $this->commands['gallery']       = app()->make(GalleryCommand::class);
        $this->commands['logs']          = app()->make(LogsCommand::class);
        $this->commands['announcements'] = app()->make(AnnouncementsCommand::class);
        $this->commands['comments']      = app()->make(CommentsCommand::class);
        $this->commands['delete-comment'] = app()->make(DeleteCommentCommand::class);
        $this->commands['new-comment']   = app()->make(AddNewCommentCommand::class);
        $this->commands['ticket']        = app()->make(BuyTicketCommand::class);
    }


    public function handle($action, $competition)
    {
        try {
            if (!isset($this->commands[$action])) {
                throw new Exception('اکشن مورد نظر یافت نشد');
            }

            return   $this->commands[$action]->execute($competition);

        } catch (Exception $exception) {
            Log::channel('debug')->error('Error: ' . $exception->getMessage(), [
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            $response = [
                'ok'  => false,
                'msg' => $exception->getMessage(),
            ];
            if ($exception instanceof \App\Exceptions\MatchOrderException) {
                $response['redirect'] = $exception->redirect();
            }
            return $response;
        }
    }
}
