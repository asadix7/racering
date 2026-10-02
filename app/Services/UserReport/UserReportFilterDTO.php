<?php

namespace App\Services\UserReport;

class UserReportFilterDTO
{

    public ?int $status;
    public ?string $subject;
    public ?string $createFrom;
    public ?string $name;
    public int $limit;
    public int $page;

    public function __construct(array $data)
    {
        $this->status = $data['status'] ?? null;
        $this->subject = $data['subject'] ?? null;
        $this->createFrom = $data['createFrom'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->limit = $data['limit'] ?? config('app.admin.pagination_limit');
        $this->page = $data['page'] ?? 1;
    }


}