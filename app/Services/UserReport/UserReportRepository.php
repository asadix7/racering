<?php

namespace App\Services\UserReport;

use App\Models\UserReport;
use App\Services\UserReport\Interfaces\UserReportRepositoryInterface;

class UserReportRepository implements UserReportRepositoryInterface
{

    public function create(array $data): bool
    {
        return (bool) UserReport::create($data);

    }

    public function getById(int $reportId): ?UserReport
    {
        return UserReport::find($reportId);
    }

    public function getReports(array $filters): array
    {
        $query = UserReport::query()->with(['reporter', 'reportedUser']);

        if (isset($filters['status']) && $filters['status'] > 0) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['subject'])) {
            $query->where('message', 'LIKE', "%{$filters['subject']}%");
        }

        if (isset($filters['createFrom'])) {
            $from = convert2english($filters['createFrom']);
            $fromParts = explode('-', $from);

            if (count($fromParts) == 5) {
                [$fromYear, $fromMonth, $fromDay, $fromHour, $fromMinute] = $fromParts;
                $fromDate = (new Jalalian($fromYear, $fromMonth, $fromDay))->toCarbon();
                $query->whereDate('created_at', $fromDate);
            }
        }

        if (isset($filters['name'])) {
            $query->whereHas('reportedUser', function ($query) use ($filters) {
                $query->where('displayName', 'LIKE', "%{$filters['name']}%")
                    ->orWhere('username', 'LIKE', "%{$filters['name']}%");
            });
        }

        return $query->orderBy('created_at', 'asc')
            ->paginate($filters['limit'] ?? config('app.admin.pagination_limit'));
    }


    public function save(UserReport $report): bool
    {
        return $report->save();
    }


}