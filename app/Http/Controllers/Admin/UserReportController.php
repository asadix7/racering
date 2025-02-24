<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Models\UserReport;
use App\Services\UserReport\Command\UserReportCommandService;
use App\Services\UserReport\DTO\UserReportFilterDTO;
use App\Services\UserReport\Exceptions\UserReportNotFoundException;
use App\Services\UserReport\Query\UserReportQueryService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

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

    public function index(Request $request)
    {
        $filterDTO = new UserReportFilterDTO($request->all());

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
