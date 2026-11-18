<?php

namespace App\Http\Controllers\Admin;

use App\Competition\Commands\CancelCompetitionCommand;
use App\Enums\CompetitionStatus;
use App\Http\Controllers\Controller;
use App\Models\Competition\Competition;
use App\Models\Enums\CompetitionApprovalStatus;
use App\Services\Competition\CompetitionApprovalService;
use App\Models\FrozenAssets;
use App\Models\Game;
use App\Models\User;
use App\Traits\DateConverter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Morilog\Jalali\Jalalian;

class CompetitionController extends Controller
{
    use DateConverter;

    public function __construct()
    {
        $this->middleware('auth');
    }
    public function index(Request $request)
    {


        $allCreators   = User::whereHas('competitions')->get();
        $allCategories = Game::whereHas('competitions')->get();

        [$orderSumsFiltered , $orderSumsAll ] = $this->getTotalSumByStatus($request);



        $competitions =$this->getTableRows($request);

        $pendingCount = $this->pendingReviewQuery()->count();


        return view('admin.competitions',
            compact('competitions', 'allCreators', 'allCategories','orderSumsFiltered', 'orderSumsAll', 'pendingCount')
        );
    }

    /** نمایش / عدم نمایش مسابقه در اسلایدر صفحه اصلی */
    public function slider(Request $request, $id)
    {
        $request->validate([
            'show_in_slider' => ['required', 'boolean'],
            'slider_order'   => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $competition = Competition::findOrFail((int) $id);

        $show = $request->boolean('show_in_slider');
        if ($show && !$competition->isVisible()) {
            return response()->json(['ok' => false, 'msg' => 'فقط مسابقات تایید و منتشر شده در اسلایدر نمایش داده می‌شوند'], 422);
        }

        $competition->forceFill([
            'show_in_slider' => $show,
            'slider_order'   => $request->input('slider_order'),
        ])->save();

        return response()->json([
            'ok'  => true,
            'msg' => $show ? 'مسابقه به اسلایدر صفحه اصلی اضافه شد' : 'مسابقه از اسلایدر صفحه اصلی حذف شد',
        ]);
    }

    /** صفحه بررسی مسابقه جدید یا ویرایش در انتظار تایید */
    public function review($id)
    {
        $competition = Competition::with(['gameData:name,id', 'pendingRevision'])->findOrFail((int) $id);
        $revision    = $competition->pendingRevision;

        $changes = $revision ? $this->describeRevision($competition, $revision) : [];

        $pendingGallery = $competition->meta()->with('media')
            ->where('key', CompetitionApprovalService::PENDING_GALLERY_KEY)->get()
            ->filter(fn ($meta) => $meta->media);

        $history = $competition->revisions()->where('status', '<>', CompetitionApprovalStatus::PENDING)
            ->latest('id')->take(10)->get();

        return view('admin.competition-review', compact('competition', 'revision', 'changes', 'pendingGallery', 'history'));
    }

    /** تایید یا رد مسابقه / ویرایش */
    public function approval(Request $request, CompetitionApprovalService $approvalService, $id)
    {
        $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'note'   => [$request->input('action') === 'reject' ? 'required' : 'nullable', 'string', 'max:2000'],
        ], [
            'note.required' => 'لطفا دلیل رد شدن را وارد کنید',
        ]);

        $competition = Competition::findOrFail((int) $id);
        $note        = trim((string) $request->input('note')) ?: null;

        try {
            $message = $request->input('action') === 'approve'
                ? $approvalService->approve($competition, auth()->user(), $note)
                : $approvalService->reject($competition, auth()->user(), $note);
        } catch (\Exception $e) {
            return Redirect::back()->withInput()->withErrors([$e->getMessage()]);
        }

        return Redirect::route('admin.competitions.all', ['approval' => 'review'])
            ->with('statusMessage', $message)->with('statusType', 'success');
    }

    /** مسابقات منتشر شده و تایید نشده + مسابقات دارای ویرایش در انتظار بررسی */
    private function pendingReviewQuery()
    {
        return Competition::query()->where(function ($query) {
            $query->where(function ($q) {
                $q->where('publish', 1)->where('approval_status', CompetitionApprovalStatus::PENDING);
            })->orWhereHas('revisions', function ($q) {
                $q->where('status', CompetitionApprovalStatus::PENDING);
            });
        });
    }

    /** list of [label, current, proposed] for the fields the revision would change */
    private function describeRevision(Competition $competition, $revision): array
    {
        $labels = [
            'title'                 => 'عنوان',
            'description'           => 'توضیحات',
            'rules'                 => 'قوانین',
            'capacity'              => 'ظرفیت',
            'entry_price'           => 'هزینه ورودی',
            'start_at'              => 'زمان شروع',
            'registration_deadline' => 'مهلت ثبت نام',
            'is_public'             => 'نوع دسترسی',
            'is_online'             => 'آنلاین / حضوری',
            'want_send_sms'         => 'ارسال پیامک',
            'third_place'           => 'رده سوم',
            'chances'               => 'شانس مجدد',
        ];
        $current = [
            'title'                 => $competition->title,
            'description'           => $competition->content,
            'rules'                 => $competition->rules(),
            'capacity'              => $competition->capacity,
            'entry_price'           => $competition->entry_price,
            'start_at'              => $competition->start_at ? verta($competition->start_at)->format('Y/m/d H:i') : null,
            'registration_deadline' => $competition->registration_deadline ? verta($competition->registration_deadline)->format('Y/m/d H:i') : null,
            'is_public'             => $competition->is_public,
            'is_online'             => $competition->is_online,
            'want_send_sms'         => $competition->want_send_sms,
            'third_place'           => $competition->third_place,
            'chances'               => optional($competition->retryChances())->value,
        ];

        $rows = [];
        foreach ((array) $revision->payload as $key => $value) {
            if ($key === \App\Services\Competition\LimitedSettingsService::LIMITED_FLAG) {
                continue;
            }
            $old = $current[$key] ?? null;
            $new = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
            if (in_array($key, ['start_at', 'registration_deadline']) && is_numeric($value)) {
                $new = verta(\Carbon\Carbon::createFromTimestamp($value))->format('Y/m/d H:i');
            }
            $oldString = is_array($old) ? json_encode($old, JSON_UNESCAPED_UNICODE) : (string) $old;
            if ((string) $new === $oldString) {
                continue;
            }
            $rows[] = [
                'label'    => $labels[$key] ?? $key,
                'current'  => $oldString,
                'proposed' => (string) $new,
            ];
        }

        return $rows;
    }

    public function delete(Request $request, $id)
    {
        $id          = (int) $id;
        $competition = Competition::find($id);

        /** @var CancelCompetitionCommand $CancelCompetitionCommand */
        $CancelCompetitionCommand = app()->make(CancelCompetitionCommand::class);

        $creator = $competition->creator();


        if ($competition) {
             DB::transaction(function () use ($competition, $CancelCompetitionCommand) {
                $CancelCompetitionCommand->invokeCancelCompetition($competition, false);
                $CancelCompetitionCommand->refundCancellationFrozenAssets($competition);
                // حذف همه مسابقات مرتبط
                $competition->matches()->delete();
                // حذف همه افراد مرتبط
                $competition->participants()->delete();
                $competition->comments()->delete();
                $competition->meta()->delete();
                $competition->likes()->delete();
                $competition->logs()->delete();
                $competition->invites()->delete();
                $competition->restrictions()->delete();
                $competition->notifications()->delete();
                // حذف خود مسابقه
                $competition->delete();
                 ; // بازگرداندن true در صورت موفقیت
            });
        }

        return Redirect::route('admin.competitions.all')->with('success', 'با موفقت ثبت شد');
    }


    private function getFilteredParams($request)
    {// گرفتن پارامترهای جستجو
        $user_id = $request->user_id ?? null;
        $title = $request->key  ?? 0;
        $game_id   =$request->cat_id    ?? 0;
        $status  = $request->status_id  ?? 0;
        $from    = $request->from    ?? null;
        $to      = $request->to      ?? null;

        return [$user_id, $status, $from, $to,$game_id,$title];
    }

    /** approval / slider filters of the list */
    private function applyListFilters($query, Request $request)
    {
        $approval = $request->get('approval');

        if ($approval === 'review') {
            $query->whereIn('id', $this->pendingReviewQuery()->select('id'));
        } elseif (in_array($approval, ['0', '1', '2'], true)) {
            $query->where('publish', 1)->where('approval_status', (int) $approval);
        }

        if ($request->boolean('slider')) {
            $query->where('show_in_slider', 1);
        }

        return $query;
    }

    private function getTotalSumByStatus(Request $request)
    {
        // گرفتن پارامترهای جستجو
        [$user_id, $status, $from, $to,$game_id,$title] = $this->getFilteredParams($request);

        if(empty($user_id) and $status < 0 and empty($from)  and empty($to)
            and empty($game_id)  and empty($title)
        ){
            $orderSumsFiltered = [] ;
        }
        else{

            $orderSumsFiltered = Competition::query()
                ->selectRaw('status, COUNT(id) as total')

                ->when($from && $to, function ($query) use ($from,$to) {
                    $fromDate = $this->convertToGregorianDate($from);
                    $toDate   = $this->convertToGregorianDate($to);
                    return $query->whereBetween('created_at', [$fromDate, $toDate]);
                })
                ->when($user_id, function ($query) use ($user_id) {
                    return $query->where('user_id', $user_id);
                })
                ->when( $status > 0, function ($query) use ($status) {
                    return $query->where('status', $status);
                })
                ->when( $game_id > 0, function ($query) use ($game_id) {
                    return $query->where('game_id', $game_id);
                })

                ->when(!empty($title) , function ($query) use ($title) {
                    return $query->orWhere('slug', 'LIKE', "%{$title}%")
                        ->orWhere('title', 'LIKE', "%{$title}%");
                })
                ->groupBy('status')
                ->get();


        }


   /*     $orderSumsAll = Competition::all()->groupBy(function($competition) {
            return $competition->status;
        })->map(function($group) {
            return $group->count();
        });*/


        $orderSumsAll = Competition::query()
            ->selectRaw('status, COUNT(id) as total')
            ->groupBy('status')
            ->get();


        return [$orderSumsFiltered ,$orderSumsAll ];

    }
    private function getTableRows(Request $request)
    {
        [$user_id, $status, $from, $to,$game_id,$title] = $this->getFilteredParams($request);
        $limit = config('app.admin.pagination_limit');


        $competitions = Competition::query()
            ->with(["gameData:name,id", "pendingRevision"])
            ->when($from && $to, function ($query) use ($from,$to) {
                $fromDate = $this->convertToGregorianDate($from);
                $toDate   = $this->convertToGregorianDate($to);
                return $query->whereBetween('created_at', [$fromDate, $toDate]);
            })
            ->when($user_id, function ($query) use ($user_id) {
                return $query->where('user_id', $user_id);
            })
            ->when( $status > 0, function ($query) use ($status) {
                return $query->where('status', $status);
            })
            ->when( $game_id > 0, function ($query) use ($game_id) {
                return $query->where('game_id', $game_id);
            })
            ->when(!empty($title) , function ($query) use ($title) {
                return $query->where(function ($q) use ($title) {
                    $q->where('slug', 'LIKE', "%{$title}%")
                        ->orWhere('title', 'LIKE', "%{$title}%");
                });
            });

        $this->applyListFilters($competitions, $request);

      //  dd($competitions->orderBy('id', 'DESC')->toSql());

        return $competitions->orderBy('id', 'DESC')->paginate($limit)->withQueryString();

    }


}
