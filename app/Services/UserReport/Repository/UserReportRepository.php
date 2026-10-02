<?php

namespace App\Services\UserReport\Repository;

use App\Models\UserReport;
use App\Services\UserReport\DTO\UserReportFilterDTO;
use App\Services\UserReport\Interfaces\UserReportRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class UserReportRepository implements UserReportRepositoryInterface
{

    private \Illuminate\Database\Eloquent\Builder $currentQuery;

    public function __construct()
    {
        $this->currentQuery = UserReport::query();
    }

    public function create(array $data): bool
    {
        return (bool) $this->currentQuery->create($data);
    }


    public function getById(int $reportId): ?UserReport
    {

        return $this->currentQuery->with(['reporter', 'reportedUser'])->find($reportId);
    }

    public function getReports(UserReportFilterDTO $filters): LengthAwarePaginator
    {
        $query = $this->currentQuery->with(['reporter', 'reportedUser']);


        if (isset($filters->status) && $filters->status >= 0) {
            $query->where('status', $filters->status );
        }

        if (isset($filters->subject)) {
            $query->where('message', 'LIKE', "%{$filters->subject}%");
        }

        if (isset($filters->createFrom)) {
            $from = convert2english($filters->createFrom);
            $fromParts = explode('-', $from);

            if (count($fromParts) == 5) {
                [$fromYear, $fromMonth, $fromDay, $fromHour, $fromMinute] = $fromParts;
                $fromDate = (new Jalalian($fromYear, $fromMonth, $fromDay))->toCarbon();
                $query->whereDate('created_at', $fromDate);
            }
        }

        if (isset($filters->name)) {
            $query->whereHas('reportedUser', function ($query) use ($filters) {
                $query->where('displayName', 'LIKE', "%{$filters->name}%")
                    ->orWhere('username', 'LIKE', "%{$filters->name}%");
            });
        }

        return $query->orderBy('created_at', 'asc')->paginate($filters->limit);
    }

    public function getReportsCountByUser(array $userIds): Collection
    {
        return $this->currentQuery->select('reported_user_id', 'status', DB::raw('COUNT(*) as count'))
            ->whereIn('reported_user_id', $userIds)
            ->groupBy('reported_user_id', 'status')
            ->get();
    }



    public function save(UserReport $report): bool
    {
        return $report->save();
    }


    public function getReportsCountByStatus(int $statusId): int
    {
        return $this->currentQuery
            ->where('status', $statusId)
            ->count("status");

    }
}