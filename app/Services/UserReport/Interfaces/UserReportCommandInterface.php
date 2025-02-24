<?php

namespace App\Services\UserReport\Interfaces;

use App\Services\UserReport\DTO\UserReportDTO;

interface UserReportCommandInterface
{
    public function createReport(UserReportDTO $data): bool;
    public function updateReportStatus(int $reportId, int $status): bool;
}