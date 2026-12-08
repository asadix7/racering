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
        $restriction = $competition->restrictions()->first();
        $prizes = json_decode(optional($competition->prizes())->value ?: '[]', true) ?: [];
        $chances = json_decode(optional($competition->retryChances())->value ?: '[]', true) ?: [];
        $group = app(\App\Services\CompetitionService::class)->getDependencies()->getWinnerRulesManager()->getGroupCompetitionData($competition);
        $group = (array) $group;
        $meta = $competition->meta()->whereIn('key', ['latitude', 'longitude', 'winnerRules'])->pluck('value', 'key');
        $winnerRules = json_decode($meta['winnerRules'] ?? '{}', true) ?: [];
        $restrictionFields = ['province', 'city', 'gender', 'min_age', 'max_age', 'ranking_from', 'ranking_to'];
        $hasRestrictions = collect($restrictionFields)->contains(fn ($field) => !empty($restriction->$field));
        $current = [
            'title' => $competition->title, 'slug' => $competition->slug,
            'description' => $competition->content, 'rules' => $competition->rules(),
            'game_id' => $competition->game_id, 'game_type' => $competition->type,
            'capacity' => $competition->capacity, 'entry_price' => $competition->entry_price,
            'start_at' => $competition->start_at ? \Carbon\Carbon::parse($competition->start_at)->timestamp : null,
            'registration_deadline' => $competition->registration_deadline ? \Carbon\Carbon::parse($competition->registration_deadline)->timestamp : null,
            'is_private' => !$competition->is_public, 'is_presence' => !$competition->is_online,
            'want_send_sms' => $competition->want_send_sms, 'third_place' => $competition->third_place,
            'is_fake' => $competition->is_fake, 'elimination_mode' => $competition->elimination_mode,
            'address' => $competition->address, 'province' => $competition->province_id, 'city' => $competition->city_id,
            'latitude' => $meta['latitude'] ?? null, 'longitude' => $meta['longitude'] ?? null,
            'platforms' => $competition->consoles()->pluck('consoles.id')->all(),
            'awards' => array_map(fn ($prize) => is_array($prize) ? ($prize['amount'] ?? null) : $prize, $prizes),
            'hasRetryChances' => !empty($chances), 'retryChances' => $chances,
            'have_restrictions' => $hasRestrictions,
            'restric_province' => $restriction->province ?? null, 'restric_city' => $restriction->city ?? null,
            'gender' => $restriction->gender ?? 0, 'min_age' => $restriction->min_age ?? null,
            'max_age' => $restriction->max_age ?? null, 'ranking_from' => $restriction->ranking_from ?? null,
            'ranking_to' => $restriction->ranking_to ?? null,
            'count_of_group' => $group['count_of_group'] ?? null,
            'count_of_each_group_members' => $group['count_of_each_group_members'] ?? null,
            'count_of_each_group_goNext' => $group['count_of_each_group_goNext'] ?? null,
            'goal_difference' => $winnerRules['goal_difference'] ?? null,
            'face_to_face_game' => $winnerRules['face_to_face_game'] ?? null,
        ];
        $labels = [
            'title' => 'عنوان', 'slug' => 'آدرس مسابقه', 'description' => 'توضیحات', 'rules' => 'قوانین',
            'game_id' => 'بازی', 'game_type' => 'نوع مسابقه', 'capacity' => 'ظرفیت', 'entry_price' => 'هزینه ورودی',
            'start_at' => 'زمان شروع', 'registration_deadline' => 'مهلت ثبت‌نام', 'is_private' => 'دسترسی خصوصی',
            'is_presence' => 'مسابقه حضوری', 'want_send_sms' => 'ارسال پیامک', 'third_place' => 'رده سوم',
            'is_fake' => 'مسابقه آزمایشی', 'elimination_mode' => 'نوع حذف', 'address' => 'آدرس',
            'province' => 'استان', 'city' => 'شهر', 'latitude' => 'عرض جغرافیایی', 'longitude' => 'طول جغرافیایی',
            'platforms' => 'پلتفرم‌ها', 'awards' => 'جوایز', 'hasRetryChances' => 'امکان تلاش مجدد',
            'retryChances' => 'هزینه تلاش مجدد', 'have_restrictions' => 'محدودیت شرکت',
            'restric_province' => 'محدودیت استان', 'restric_city' => 'محدودیت شهر', 'gender' => 'جنسیت',
            'min_age' => 'حداقل سن', 'max_age' => 'حداکثر سن', 'ranking_from' => 'حداقل رتبه', 'ranking_to' => 'حداکثر رتبه',
            'count_of_group' => 'تعداد گروه‌ها', 'count_of_each_group_members' => 'تعداد اعضای هر گروه',
            'count_of_each_group_goNext' => 'تعداد صعودکنندگان هر گروه', 'goal_difference' => 'اولویت تفاضل گل',
            'face_to_face_game' => 'اولویت بازی رودررو',
        ];
        $payload = (array) $revision->payload;
        $rows = [];
        foreach ($labels as $key => $label) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }
            if (in_array($key, ['latitude', 'longitude', 'address', 'province', 'city']) && empty($payload['is_presence']) && $competition->is_online) {
                continue;
            }
            if ($key === 'retryChances' && empty($payload['hasRetryChances']) && empty($current['hasRetryChances'])) {
                continue;
            }
            $old = $this->normalizeReviewValue($key, $current[$key]);
            $newValue = $key === 'retryChances' && array_key_exists('hasRetryChances', $payload) && empty($payload['hasRetryChances']) ? [] : $payload[$key];
            $new = $this->normalizeReviewValue($key, $newValue);
            if ($old === $new) {
                continue;
            }
            $rows[] = ['label' => $label, 'current' => $this->formatReviewValue($key, $old), 'proposed' => $this->formatReviewValue($key, $new)];
        }

        return $rows;
    }

    private function normalizeReviewValue(string $key, $value)
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (in_array($key, ['platforms', 'awards', 'retryChances'])) {
            $values = array_values(array_map('strval', array_filter((array) $value, fn ($item) => $item !== null && $item !== '')));
            if ($key === 'platforms') {
                sort($values, SORT_NATURAL);
            }
            return $values;
        }
        if (in_array($key, ['description', 'rules'])) {
            return trim(html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        return $value === null || $value === '' ? '' : (string) $value;
    }

    private function formatReviewValue(string $key, $value): string
    {
        if (is_array($value)) {
            if ($key === 'platforms') {
                $names = \App\Models\Console::whereIn('id', $value)->get()->map(fn ($console) => $console->name())->all();
                return $names ? implode('، ', $names) : 'ندارد';
            }
            return $value ? implode('، ', array_map(fn ($amount) => number_format((int) $amount) . ' تومان', $value)) : 'ندارد';
        }
        if ($value === '') return 'ندارد';
        if (in_array($key, ['start_at', 'registration_deadline']) && is_numeric($value)) return verta(\Carbon\Carbon::createFromTimestamp($value, date_default_timezone_get()))->format('Y/m/d H:i');
        if (in_array($key, ['is_private', 'is_presence', 'want_send_sms', 'third_place', 'is_fake', 'hasRetryChances', 'have_restrictions'])) return $value == '1' ? 'بله' : 'خیر';
        if ($key === 'gender') return ['0' => 'بدون محدودیت', '1' => 'مرد', '2' => 'زن'][$value] ?? $value;
        if ($key === 'game_type') return ['1' => 'حذفی', '2' => 'لیگ', '3' => 'گروهی'][$value] ?? $value;
        if ($key === 'elimination_mode') return ['single' => 'تک حذفی', 'double' => 'دو حذفی'][$value] ?? $value;
        if ($key === 'game_id') return optional(\App\Models\Game::find($value))->name ?? $value;
        if (in_array($key, ['province', 'restric_province'])) return optional(\App\Models\Province::find($value))->name ?? $value;
        if (in_array($key, ['city', 'restric_city'])) return optional(\App\Models\City::find($value))->name ?? $value;
        if ($key === 'entry_price') return number_format((int) $value) . ' تومان';
        return $value;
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
