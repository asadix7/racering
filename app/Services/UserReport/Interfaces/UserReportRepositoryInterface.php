<?php

namespace App\Services\UserReport\Interfaces;

use App\Models\UserReport;
use App\Services\UserReport\DTO\UserReportFilterDTO;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserReportRepositoryInterface
{
    public function create(array $data): bool;
    public function getById(int $id): ?UserReport;
    public function save(UserReport $report): bool;

    public function getReports(UserReportFilterDTO $filters): LengthAwarePaginator;
    public function getReportsCountByUser(array $userIds): Collection;

    public function getReportsCountByStatus(int $statusId): int;


}