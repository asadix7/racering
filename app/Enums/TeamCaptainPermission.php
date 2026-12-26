<?php

namespace App\Enums;

enum TeamCaptainPermission: string
{
    case ManageMembership = 'manage_membership';
    case PublishContent = 'publish_content';
    case ManageContent = 'manage_content';
    case RegisterCompetition = 'register_competition';
    case ManageMatchResults = 'manage_match_results';

    case SpendCompetitionWallet = 'spend_competition_wallet';
    case RequestWithdrawal = 'request_withdrawal';

    /** Financial delegation is never enabled by default. */
    public static function defaults(): array
    {
        return [self::PublishContent->value];
    }
}
