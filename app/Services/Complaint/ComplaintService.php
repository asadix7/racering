<?php

namespace App\Services\Complaint;

use App\Enums\ComplaintStatus;
use App\Models\Competition\Competition;
use App\Models\Complaint;
use App\Models\Traits\MatchModelTrait;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ComplaintService implements ComplaintServiceInterface
{
    protected function baseQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return Complaint::with([
            'user',
            'ticket',
            'matchable' => function ($query) {
            },
            'competition' => function ($q) {
            },
        ]);
    }

    public function createComplaint(array $data): Complaint
    {
        return Complaint::create($data);
    }
    private function addOwnerCondition(Builder $query, $user): Builder
    {
        if (!isAdmin()) {
            // visible only to the competition owner, the complainant, and the opponent the complaint is against
            $query->where(function ($query) use ($user) {
                $query->where('complaints.user_id', $user->id)
                    ->orWhere('complaints.competitor_user_id', $user->id)
                    ->orWhereHas('competition', function ($query) use ($user) {
                        $query->where('user_id', $user->id);
                    })
                    // competition admins with the complaints permission
                    ->orWhereHas('competition.competitionAdmins', function ($query) use ($user) {
                        $query->active()
                            ->where('user_id', $user->id)
                            ->where(function ($query) {
                                $query->whereJsonContains('permissions', \App\Enums\CompetitionAdminPermission::COMPLAINTS->value)
                                    ->orWhereJsonContains('permissions', \App\Enums\CompetitionAdminPermission::FULL->value);
                            });
                    });
            });
        }

        return $query;
    }
    public function allowChangeStatus(Complaint $complaint, User $user)
    {
        /** @var Competition $competition */
        $competition = $complaint->competition;
        return $competition->canManage(\App\Enums\CompetitionAdminPermission::COMPLAINTS->value);
    }

    public function isComplaintOwner(Complaint $complaint, User $user)
    {
        return $complaint->user->id == $user->id;
    }



    public function allowRequestToAdmin(Complaint $complaint, User $user): array
    {
        $isOwner = $this->isComplaintOwner($complaint, $user);
        $status = $complaint->status;

        if($this->allowChangeStatus($complaint, $user)){
            return [];
        }

        if ($isOwner && $status === ComplaintStatus::FAILED->value) {
            return [ComplaintStatus::ADMIN_CHECK->value => ComplaintStatus::ADMIN_CHECK->label()];
        }

        if (!$isOwner && $status === ComplaintStatus::CONFIRMED->value) {
            return [ComplaintStatus::ADMIN_CHECK->value => ComplaintStatus::ADMIN_CHECK->label()];
        }

        return [];
    }


    public function canOwnerChangeStatus(Complaint $complaint): bool
    {
        return $complaint->status < ComplaintStatus::ADMIN_CHECK->value || isAdmin();
    }



    public function getComplaints(Request $request, User $user)
    {
        $query = $this->addOwnerCondition($this->baseQuery(), $user);
        // فیلتر جستجو
        if ($request->filled('s')) {
            $search = $request->get('s');
            $query->where(function ($query) use ($search) {
                $query->where('complaints.id', 'LIKE', "%$search%")
                    ->orWhereHas('ticket', function ($query) use ($search) {
                        $query->where('subject', 'LIKE', "%$search%");
                    })
                    ->orWhereHas('competition', function ($query) use ($search) {
                        $query->where('title', 'LIKE', "%$search%");
                    })
                    ->orWhereHas('user', function ($query) use ($search) {
                        $query->where('displayName', 'LIKE', "%$search%")
                            ->orWhere('username', 'LIKE', "%$search%");
                    });
            });
        }
        // فیلتر وضعیت
        if ($request->filled('status')) {
            $status_id = (int) $request->get('status');

            if ($status_id == 1) {
                $query->whereIn('status', [1, 3]);
            }
            else {
                $query->where('status', $status_id);
            }
        }

        return $query;
    }

    public function updateComplaintStatus(int $complaintId, int $status)
    {
        $complaint = Complaint::find($complaintId);
        if (!$complaint) {
            throw new \Exception('Complaint not found.');
        }

        $complaint->status = $status;
        $complaint->save();
        return $complaint;
    }

    public function getComplaintById(int $complaintId, User $user)
    {
        $row = $this->addOwnerCondition($this->baseQuery(), $user)
                    ->where("id", $complaintId)
                    ->first();

        if (is_null($row)) {
            abort(404);
        }

        return $row;
    }

    public function canComplaint(Competition $competition, $match): bool
    {
        if (!$competition->is_online) {
            return false;
        }
        /** @var MatchModelTrait $match */

        if (!$match->canUserComplain(auth()->id())) {
            return false;
        }

        return true;
    }

    public function allStatus()
    {
        return ComplaintStatus::all();
    }

    public function getAvailableStatusForOwner(): array
    {

        if (isAdmin()) {
            $status = ComplaintStatus::availableStatusForAdmin();
        } else {
            $status = ComplaintStatus::availableStatusForOwner();
          //  $status[ComplaintStatus::CONFIRMED->value] = ComplaintStatus::CONFIRMED->label()."درخواست "  ;
        }
        return $status;
    }

    public function countOfComplaint(User $user, $status = null)
    {
        $query = Complaint::with([
            'competition' => function ($q) {
            },
        ]);
        $query = $this->addOwnerCondition($query, $user);

        if (!is_null($status)) {
            $query->where('status', $status);
        }

        $ticketsCount = $query->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get();

        if (!is_null($status)) {
            return    $ticketsCount->first();
        }

        return $ticketsCount;
    }


    public function changeComplaintStatus(Complaint $complaint, $complaintStatus): void
    {
        $complaint->status = $complaintStatus;
        $complaint->save();
    }
}
