<?php

namespace App\Services\UserReport;

class UserReportDTO
{

    public int $reportedUserId;
    public string $message;

    public function __construct(int $reportedUserId, string $message , int $reporterId)
    {
        $this->reportedUserId = $reportedUserId;
        $this->message = $message;
        $this->reporterId = $reporterId;
    }

}