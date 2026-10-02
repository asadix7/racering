<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\UserReport\UserReportCommandService;
use App\Services\UserReport\UserReportQueryService;
use Illuminate\Http\Request;

class UserReportController extends Controller
{
    protected $commandService;
    protected $queryService;

    public function __construct(
        UserReportCommandService $commandService,
        UserReportQueryService $queryService
    ) {
        $this->commandService = $commandService;
        $this->queryService = $queryService;
    }

    public function store(Request $request, $reportedUserId)
    {
        $request->validate([
            'message' => ['required', 'string', 'max:500'],
        ]);

        $success = $this->commandService->createReport($reportedUserId, $request->message);

        if ($success) {
            return back()->with('status', 'گزارش شما ثبت شد');
        }

        return back()->withErrors('خطایی رخ داد. نمی‌توانید خودتان را ریپورت کنید.');
    }

    public function index()
    {
        $reports = $this->queryService->getReports();
        return view('admin.reports.index', compact('reports'));
    }

    public function updateStatus(Request $request, $reportId)
    {
        $request->validate([
            'status' => ['required', 'in:pending,resolved'],
        ]);

        $this->commandService->updateReportStatus($reportId, $request->status);
        return back()->with('status', 'وضعیت گزارش بروزرسانی شد');
    }
}
