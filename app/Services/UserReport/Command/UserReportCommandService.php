<?php

namespace App\Services\UserReport\Command;

use App\Enums\ReportStatusEnum;
use App\Services\UserReport\DTO\UserReportDTO;
use App\Services\UserReport\Exceptions\InvalidReportStatusException;
use App\Services\UserReport\Exceptions\UserReportNotFoundException;
use App\Services\UserReport\Interfaces\UserReportCommandInterface;
use App\Services\UserReport\Interfaces\UserReportRepositoryInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use RuntimeException;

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

        if ($data->reporterId === $data->reportedUserId) {
            throw new InvalidReportStatusException('Reporter cannot report themselves.');
        }


        try {
            $result =  $this->repository->create([
                'reporter_id'     => $data->reporterId,
                'reported_user_id' => $data->reportedUserId,
                'message'          => $data->message,
                'status'           => ReportStatusEnum::PENDING->value,
            ]);

            if (!$result) {
                Log::warning('Failed to create user report.');
                return false;
            }

            return true;


        } catch (QueryException $e) {
            Log::error('Database error while creating user report.', [
                'exception' => $e,
                'reporter_id' => $data->reporterId,
                'reported_user_id' => $data->reportedUserId,
            ]);
            throw new RuntimeException('Database error: ' . $e->getMessage());
        }

    }

    public function updateReportStatus(int $reportId, int $status): bool
    {

        try {
            $report = $this->repository->getById($reportId);

            if (!$report) {
                throw new UserReportNotFoundException();
            }

            $report->status = $status;
            return $this->repository->save($report);

        } catch (QueryException $e) {
            Log::error('Error updating report status: ' . $e->getMessage());
            return false;
        }

    }

}