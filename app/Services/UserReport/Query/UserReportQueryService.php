<?php

namespace App\Services\UserReport\Query;

use App\Enums\ReportStatusEnum;
use App\Models\UserReport;
use App\Services\UserReport\DTO\UserReportFilterDTO;
use App\Services\UserReport\Exceptions\UserReportCountNotFoundException;
use App\Services\UserReport\Exceptions\UserReportNotFoundException;
use App\Services\UserReport\Interfaces\UserReportQueryInterface;
use App\Services\UserReport\Interfaces\UserReportRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Pagination\LengthAwarePaginator;


class UserReportQueryService implements UserReportQueryInterface
{
    protected $repository;
    public function __construct(UserReportRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }
    public function getReports(UserReportFilterDTO $filters): LengthAwarePaginator
    {
        try {

            $reports = $this->repository->getReports($filters);

            $userIds = $reports->pluck('reported_user_id')->unique()->toArray();


            $userReportsCount = $this->getReportsCountByUser($userIds);


            foreach ($reports as $report) {


                $report->approvedCount = $userReportsCount
                    ->where('reported_user_id', $report->reported_user_id)
                    ->where('status',ReportStatusEnum::RESOLVED->value )
                    ->first()
                    ->count ?? 0;


            }

            return  $reports;


        } catch (UserReportNotFoundException $e) {
            Log::error('User report not found: ' ,
                [
                    'exception' => $e,
                ]
           );

            throw $e;
        }

    }
    public function getReportsCountByUser(array $userIds): Collection
    {
        try {
            return $this->repository->getReportsCountByUser($userIds);

        }
        catch (UserReportCountNotFoundException $e){
            Log::error('User report not found: ' . $e->getMessage());
            return collect();
        }

    }
    public function getReportsById(int $id): ?UserReport
    {
        try {
            return $this->repository->getById($id);

        }
        catch (UserReportNotFoundException $e){
            Log::error('User report not found: ' . $e->getMessage());
            return null;
        }

    }
    public function getReportsCountByStatus(int $statusId): int
    {
        try {
            return $this->repository->getReportsCountByStatus($statusId);

        }
        catch (UserReportCountNotFoundException $e){
            Log::error('User report not found: ' . $e->getMessage());
            return 0;
        }

    }

}