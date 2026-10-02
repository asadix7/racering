<?php

namespace App\Services\UserReport;

use App\Enums\ReportStatusEnum;
use App\Models\UserReport;
use App\Services\UserReport\Interfaces\UserReportCommandInterface;
use App\Services\UserReport\Interfaces\UserReportRepositoryInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class UserReportCommandService implements UserReportCommandInterface
{

    protected $repository;

    public function __construct(UserReportRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function createReport(UserReportDTO $data): bool
    {
        $reporterId = $data->reporterId;

        if ($reporterId === $data->reportedUserId) {
            return false;
        }

        try {
            return $this->repository->create([
                'reporter_id'     => $data->reporterId,
                'reported_user_id' => $data->reportedUserId,
                'message'          => $data->message,
                'status'           => ReportStatusEnum::PENDING->value,
            ]);


        } catch (QueryException $e) {
            Log::error('Error creating user report: ' . $e->getMessage());
            return false;
        }


    }

    public function updateReportStatus(int $reportId, int $status): bool
    {

        try {
            $report = $this->repository->getById($reportId);

            if (!$report) {
                return false;
            }

            $report->status = $status;
            return $this->repository->save($report);

        } catch (QueryException $e) {
            Log::error('Error updating report status: ' . $e->getMessage());
            return false;
        }

    }

}