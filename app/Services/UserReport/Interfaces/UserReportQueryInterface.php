<?php

namespace App\Services\UserReport\Interfaces;

use App\Models\UserReport;
use App\Services\UserReport\DTO\UserReportFilterDTO;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserReportQueryInterface
{
    public function getReports(UserReportFilterDTO $filters): LengthAwarePaginator;
    public function getReportsCountByUser(array $userIds): Collection;
    public function getReportsById(int $id): ?UserReport;
    public function getReportsCountByStatus(int $statusId): int;

}