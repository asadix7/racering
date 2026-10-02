<?php

namespace App\Http\Controllers\Admin;


use App\Http\Controllers\Admin\ACL\Controller;
use App\Http\Controllers\Admin\ACL\UserReportNotFoundException;
use App\Services\ACL\ACLService;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    protected $commandService;
    protected $queryService;

    public function __construct(
        protected  ACLService $ACLService,
    ) {
    }

    public function index(Request $request)
    {

        $this->ACLService->getList();

        try {
            $reports = $this->queryService->getReports($filterDTO);

            return view('admin.report.list', [
                'rows' => $reports,
                'allStatus' => ReportStatusEnum::cases(),
            ]);

        } catch (UserReportNotFoundException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function visit( Request $request , int $reportId)
    {
        try {

            $report = $this->queryService->getReportsById($reportId);
            return view('admin.report.visit', [
                'row' => $report,
                'allStatus' => ReportStatusEnum::cases(),
            ]);

        } catch (UserReportNotFoundException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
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

    public function updateStatus(Request $request, $reportId)
    {
        $request->validate([
            'status' => ['required', 'integer'],
        ]);

        $this->commandService->updateReportStatus($reportId, $request->status);

        return back()->with('status', 'وضعیت گزارش بروزرسانی شد');
    }
}
