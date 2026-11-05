<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\CompetitionDiscountRequest;
use App\Models\CompetitionDiscountCode;
use App\Models\Enums\CompetitionDiscountCodeStatus;
use App\Models\User;
use App\Services\Vip\DiscountCodeVIPService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class CompetitionCouponController extends Controller
{
    private const PER_PAGE = 8;
    private User $user;


    public function __construct(
        protected DiscountCodeVIPService $discountCodeService
    ) {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();

            return $next($request);
        });
    }

    public function add(): View
    {
        $competitions = $this->user->getCompetitionAbletonHaveDiscount()->get()->pluck("title","id");
        $statues      = $this->discountCodeService->allStatus();
        $user      =  $this->user;


        return view('frontend.dashboard.CompetitionDiscount.add',
            compact("competitions","statues","user"));
    }
    public function store(CompetitionDiscountRequest $request)
    {
        try {
            $discountCode = $this->discountCodeService->createDiscountCode($this->user, $request->competition_id, $request->offValue);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok'      => true,
                    'message' => 'کد تخفیف با موفقیت ساخته شد',
                    'code'    => $discountCode->code,
                    'amount'  => (int) $discountCode->amount,
                ]);
            }

            return redirect()->route('dashboard.competitionCoupon.list')->with(['success' => 'با موفقیت ثبت شد ', ]);

        }catch (Exception $exception){
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'errors'  => ['general' => [$exception->getMessage()]],
                ], 422);
            }

            return Redirect::back()->withErrors(['message' => $exception->getMessage()]);
        }

    }


    public function list(): View
    {
        $competitions = $this->user->getCompetitionAbletonHaveDiscount()->get()->pluck("title","id");
        $statues      = $this->discountCodeService->allStatus();
        $user      =  $this->user;

        return view('frontend.dashboard.CompetitionDiscount.list',
            compact("competitions","statues","user"));
    }

    public function ajaxList(Request $request): \Illuminate\Http\JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'page'           => ['nullable', 'integer', 'min:1'],
            'status'         => ['nullable', 'integer'],
            'competition_id' => ['nullable', 'integer'],
            's'              => ['nullable', 'string'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->errors()->first();
            return response()->json($result);
        }

        $result['currentPage'] = $page = (int) $request->get('page', 1);
        $result['perPage']     = self::PER_PAGE;
        $skip                  = ($page - 1) * self::PER_PAGE;

        // دریافت نتیجه از طریق سرویس
        try {
            $eloquentBuilderResult = $this->discountCodeService->getCompetitionDiscountCodeList($request, $request->user());
        } catch (Exception $exception) {
            return response()->json(['ok' => false, 'msg' => $exception->getMessage()], 403);
        }

        // شمارنده‌های بالای صفحه (بدون فیلتر)
        $counts = CompetitionDiscountCode::query()
            ->where('user_id', $request->user()->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $result['stats'] = [
            'total'    => (int) $counts->sum(),
            'unused'   => (int) ($counts[CompetitionDiscountCodeStatus::UN_USED->value] ?? 0),
            'reserved' => (int) ($counts[CompetitionDiscountCodeStatus::RESERVED->value] ?? 0),
            'used'     => (int) ($counts[CompetitionDiscountCodeStatus::USED->value] ?? 0),
        ];

        // شمارش کل نتایج
        $result['countAll'] = $eloquentBuilderResult->count();



        // استفاده از Pagination
        $result['rows'] = $eloquentBuilderResult->latest()->skip($skip)->take(self::PER_PAGE)
            ->get()->map(function ($row) {
                return $this->formatDiscountCodeData($row); // فرمت‌بندی اطلاعات
            });


        return response()->json($result);
    }

    protected function formatDiscountCodeData(CompetitionDiscountCode $discountCode)
    {
        $game = $discountCode->competition->game();

        return [
            'id'             => $discountCode->id,
            'code'           => $discountCode->code,
            'url'             => $discountCode->getDeleteUlr() ,
            'competition' => $discountCode->competition->title,
            'competitionUrl' => $discountCode->competition->url(),
            'game'        => [
                'name'  => $game?->name(),
                'image' => $game ? (getImage($game->gamePictures, 0, 'thumb') ?: getImage($game->gamePictures, 0, 'original') ?: '') : '',
            ],
            'amount'         => (int) $discountCode->amount,
            'status'         => $this->discountCodeService->getStatus($discountCode),
            'statusId'       => (int) $discountCode->status,
            'created_at'     => PdateFormat($discountCode->created_at),
            'date'           => verta($discountCode->created_at)->format('Y/n/j'),
            'time'           => verta($discountCode->created_at)->format('H:i'),
            // سایر فیلدهایی که نیاز است
        ];
    }

    public function delete(int $id)
    {
        try {
            $this->discountCodeService->deleteDiscountCode($this->user , $id);
            return back()->with(['success' => 'عملیات با موفقیت انجام شد']);

        }catch (Exception $e){
            return redirect()->back()->withErrors($e->getMessage());
        }

    }



}
