<?php

namespace App\Services\Match;

use App\Models\User;
use Illuminate\Http\Request;

class MatchFilter
{
    protected User $user;
    public function setUser(User $user)
    {
        $this->user = $user;
    }


    public function applySearchFilter($activeModel, string $search)
    {
        // one grouped condition, so the OR branches never escape the caller's own scopes
        return $activeModel->where(function ($query) use ($search) {
            $query->whereHas('competition', function ($q) use ($search) {
                $q->where('id', 'LIKE', "%$search%")
                    ->orWhere('title', 'LIKE', "%$search%")
                    ->orWhere('slug', 'LIKE', "%$search%");
            });
            $this->searchInParticipant($query, $search);
            $this->searchInGame($query, $search);
        });
    }

    public function applyStatusFilter($activeModel, Request $request)
    {
        $status = (int) $request->get('status', 0);


        if ($status) {
            if ($status == 6) {
                $activeModel->where('publish', 0);
            } else {
                $activeModel->where('status', $status);
            }
        }

        return $activeModel;
    }

    public function applyMatchIdFilter($activeModel, Request $request)
    {
        $matchId = $request->get('matchId', 0);

        if ($matchId) {
            $matchId = isValidUuid($matchId) ? $matchId : (int)$matchId;
            $activeModel->where('id', $matchId);
        }

        return $activeModel;
    }

    private function searchInParticipant($activeModel, string $search)
    {
        return $activeModel->orWhereHas("host", function ($query) use ($search) {
            $query->where('participant_type', 'User')
                ->whereHas("user", function ($userQuery) use ($search) {
                    $userQuery->where('username', 'like', "%$search%")
                        ->orWhere('displayName', 'like', "%$search%");
                });
        })->orWhereHas('guest', function ($query) use ($search) {
            $query->where('participant_type', 'User')
                ->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('username', 'like', "%$search%")
                        ->orWhere('displayName', 'like', "%$search%");
                });
        });
    }

    private function searchInGame($activeModel, string $search)
    {
        return $activeModel->orWhereHas("competition.gameData", function ($gameQuery) use ($search) {
            $gameQuery->where('faName', 'LIKE', "%$search%")
                ->orWhere('name', 'LIKE', "%$search%");
        });
    }

    public function applyOwnerIdFilter($activeModel, int $userId)
    {
        return $activeModel->WhereHas("competition", function ($query) use ($userId) {
            $query->where('user_id', $userId);
        });
    }
}
