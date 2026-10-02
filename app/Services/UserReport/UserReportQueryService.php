<?php

namespace App\Services\UserReport;

use App\Models\UserReport;
use App\Services\UserReport\Interfaces\UserReportQueryInterface;
use App\Services\UserReport\Interfaces\UserReportRepositoryInterface;

class UserReportQueryService implements UserReportQueryInterface
{

    protected $repository;

    public function __construct(UserReportRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getReports(UserReportFilterDTO $filter): array
    {

        $filters = [
            'status' => $filter->status,
            'subject' => $filter->subject,
            'createFrom' => $filter->createFrom,
            'name' => $filter->name,
            'limit' => $filter->limit,
        ];

        return $this->repository->getReports($filters);

    }


    public function countReports(int $userId): int
    {
    }



}