<?php
namespace App\Competition\Traits;

use App\Competition\CompetitionStrategyFactory;
use App\Models\User;
use Carbon\Carbon;

trait CompetitionRequestCollection
{

    public function generateStoreCompetitionCollection(array $data, User $user, $retryChances)
    {

        $is_online     = ($data['is_presence'] ?? 0) ? 0 : 1;
        $want_send_sms = ($data['want_send_sms'] ?? 0) ? 1 : 0;
        $is_public     = ($data['is_private'] ?? 0) ? 0 : 1;

        if(isset($data['forChangeOnline']) ) {
            $is_online  = $data['forChangeOnline'] ;
        }



        $slug        = $data['slug']        ?? "";
        $entry_price        = $data['entry_price']        ?? "";


        $competition_data = [
            'slug'          => slugify($slug) ?: "",
            'title'         => $data['title'],
            'content'       => $data['description'],
            'capacity'      => (int) $data['capacity'],
            'is_public'     => $is_public,
            'want_send_sms' => (int) $want_send_sms,
            'is_online'     => $is_online,
            'country_id'    => $user->country_id,
            'is_team'       => 0,
            'publish'       => $data['publish'] ?? 1,
            'third_place'       => $data['third_place'] ?? 0,
            'is_fake'       => $data['is_fake'] ?? 0,

        ];




        if ($entry_price) {
            $competition_data['entry_price'] =(int) $entry_price;
        }



        if ($data['start_at'] ?? 0) {
            $competition_data['start_at'] = Carbon::createFromTimestamp($data['start_at'], date_default_timezone_get())->toDateTimeString();
        }
        if ($data['registration_deadline'] ?? 0) {
            $competition_data['registration_deadline'] = Carbon::createFromTimestamp($data['registration_deadline'], date_default_timezone_get())->toDateTimeString();
        }
        if ((int)$data['game_type'] === CompetitionStrategyFactory::ELIMINATION_TYPE_NUMBER) {
            $data['elimination_mode'] = $data['elimination_mode'] ?? \App\Models\Competition\Competition::ELIMINATION_SINGLE;
        } else {
            $data['elimination_mode'] = null; // Ø¨Ø±Ø§ÛŒ Ø¨Ù‚ÛŒÙ‡ Ø§Ù†ÙˆØ§Ø¹ Ù†ÛŒØ§Ø² Ù†ÛŒØ³Øª
        }
        if ($data['game_id'] ?? 0) {
            $competition_data['game_id'] = (int) $data['game_id'];
        }
        if ($data['game_type'] ?? 0) {
            $competition_data['type'] = (int) $data['game_type'];
        }
        if ($data['status'] ?? 0) {
            $competition_data['status'] = $data['status'] ?? 1;
        }

        if (!empty($retryChances)) {
            $competition_data['chances'] = $retryChances->toArray();
        }

        //Make Competition
        return collect(array_merge($competition_data, \App\Services\Competition\TeamCompetitionSettings::attributes($data)));
    }
}


