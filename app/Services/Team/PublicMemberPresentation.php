<?php

namespace App\Services\Team;

use App\Models\Meta;
use App\Models\Like;
use App\Models\Media;
use App\Models\Team;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

final class PublicMemberPresentation
{
    /** Enrich only the current page; never load contact, financial or unrelated metadata. */
    public function enrich(LengthAwarePaginator $members, Team $team, ?User $viewer): LengthAwarePaginator
    {
        $blocked = $viewer?->getBlockedRelationIds()->map(fn ($id) => (int) $id)->all() ?? [];
        $publicIds = $members->getCollection()->filter(fn ($member) =>
            (int) $member->profile_visibility !== User::PRIVATE_PROFILE
            && !in_array((int) $member->user_id, $blocked, true)
        )->pluck('user_id');
        $rankKey = 'Game_Rank_'.$team->game_id;
        $metadata = collect();
        if ($publicIds->isNotEmpty()) {
            $latestIds = Meta::query()->where('metable_type', (new User())->getMorphClass())
                ->whereIn('metable_id', $publicIds)->whereIn('key', ['avatar', $rankKey])
                ->groupBy('metable_id', 'key')->selectRaw('MAX(id)');
            $metadata = Meta::query()->whereIn('id', $latestIds)->get()->groupBy('metable_id');
        }

        $avatarIds = $metadata->flatten(1)->where('key', 'avatar')->pluck('value')->filter()->unique();
        $avatars = $avatarIds->isEmpty() ? collect() : Media::query()->whereIn('id', $avatarIds)->get()->keyBy('id');

        $socialIds = $members->getCollection()->filter(fn ($member) =>
            (int) ($member->type ?? 1) !== 0
            && filled($member->username)
            && !in_array((int) $member->user_id, $blocked, true)
            && (int) $member->user_id !== (int) $viewer?->id
        )->pluck('user_id');
        $states = $viewer && $socialIds->isNotEmpty()
            ? Like::query()->where('user_id', $viewer->id)->where('likeable_type', (new User())->getMorphClass())
                ->whereIn('likeable_id', $socialIds)->whereIn('action', [Like::FOLLOW, Like::FOLLOW_REQUEST])
                ->get(['likeable_id', 'action'])->groupBy('likeable_id')
            : collect();
        $loginUrl = route('login', ['redirect' => route('teams.public.show', ['publicId' => $team->username, 'tab' => 'members', 'members_page' => $members->currentPage()])]);

        return $members->through(function ($member) use ($metadata, $avatars, $rankKey, $blocked, $socialIds, $states, $viewer, $loginUrl) {
            $restricted = in_array((int) $member->user_id, $blocked, true);
            $private = (int) $member->profile_visibility === User::PRIVATE_PROFILE;
            $rows = $metadata->get($member->user_id, collect());
            $avatar = $avatars->get($rows->firstWhere('key', 'avatar')?->value ?? '');
            $rank = $rows->firstWhere('key', $rankKey)?->value;
            $actions = $states->get($member->user_id, collect())->pluck('action');
            $state = $actions->contains(Like::FOLLOW) ? 'following' : ($actions->contains(Like::FOLLOW_REQUEST) ? 'requested' : 'idle');
            $eligible = $socialIds->contains($member->user_id) && (!$viewer || (!$viewer->inactive && (int) $viewer->type !== 0));
            return (object) [
                'user_id' => $member->user_id,
                'captain_priority' => $member->captain_priority,
                'username' => $member->username,
                'name' => !$private && !$restricted && filled($member->displayName) ? $member->displayName : ($member->username ?: 'کاربر'),
                'avatar' => $avatar instanceof Media && $avatar->type() === 'image' ? $avatar->url('small') : asset('assets/img/default.jpg'),
                'score' => !$private && !$restricted && is_numeric($rank) && is_finite((float) $rank) ? (float) $rank : null,
                'social' => $eligible ? [
                    'state' => $state,
                    'endpoint' => $viewer ? route('api.toggleFollow', [], false) : null,
                    'login_url' => $viewer ? null : $loginUrl,
                    'message_url' => $viewer ? route('chats', ['chat_id' => 'User_'.$member->user_id]) : $loginUrl,
                ] : null,
                'profile_url' => !$restricted && filled($member->username) ? route('dashboard.user.profile', $member->username) : null,
            ];
        });
    }
}
