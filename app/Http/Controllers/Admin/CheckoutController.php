<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FrozenAssetTypes;
use App\Http\Controllers\Controller;
use App\Models\FrozenAssets;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Traits\DateConverter;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Morilog\Jalali\Jalalian;

class CheckoutController extends Controller
{

    use DateConverter ;

    public function index(Request $request)
    {
        [$user_id,$status,$from,$to,$createFrom,$createTo] = $this->getFilteredParams($request);

        // مجموع
        [$orderSumsFiltered , $orderSumsAll ] = $this->getTotalSumByStatus($request);

        $checkouts = $this->getTableRows($request);

        $uniqueUserNames = FrozenAssets::select('user_id')
            ->groupBy('user_id')
            ->pluck('user_id')
            ->map(function ($userId) {
                return['id' => $userId, "name" => User::find($userId)->username];
            });




        return view('admin.checkouts', [
            'checkouts'       => $checkouts,
            'uniqueUserNames' => $uniqueUserNames,
            'orderSumsAll'  => $orderSumsAll,
            'orderSumsFiltered'  => $orderSumsFiltered,
        ]);
    }

    public function action(Request $request)
    {
        $request->validate([
            'id'      => ['required', 'integer'],
            'status'  => ['required', 'integer', 'in:0,2'],
            'details' => ['nullable', 'string'],
        ]);

        $status = (int) $request->input('status');

        [$checkout, $user] = DB::transaction(function () use ($request, $status) {
            $checkout = FrozenAssets::where('type', FrozenAssetTypes::WITHDRAW_REQUEST)
                ->where('status', 1)
                ->lockForUpdate()
                ->findOrFail($request->input('id'));
            $user = $checkout->user()->lockForUpdate()->firstOrFail();

            $checkout->status = $status;
            $checkout->save();
            if ($status == 0) {
                //Failed
                $user->update(['wallet' => $user->wallet + $checkout->amount]);

                WalletTransaction::create([
                    'data' => json_encode(["walletBalance"=>$user->wallet]),
                    'user_id' => $user->id,
                    'amount' => $checkout->amount,
                    'description' => ' بازگشت وجه درخواست تسویه شده به دلیل عدم تسویه ',
                    'type' => WalletTransaction::CREDIT, // کسر به کیف پول
                    'transactionable_id' => $checkout->id,
                    'transactionable_type' => morphName($checkout),
                ]);

            }



            //Save Details
            $result = [];
            if ($request->get('details')) {
                $result['details'] = $request->get('details');
            }
            if ($status == 2) {
                if ($user->bankAccount()) {
                    $result['card'] = $user->bankAccount()->toArray();
                }
            }

            $checkout->meta()->create([
                'key'   => 'result',
                'value' => json_encode($result),
            ]);

            return [$checkout, $user];
        }, 3);

        //ُSend Notification
        if ($status == 0) {
            $user->notify(new \App\Notifications\WithdrawFailed($checkout));
        }
        if ($status == 2) {
            $user->notify(new \App\Notifications\WithdrawSuccess($checkout));
        }
        return back()->with(['success' => 'عملیات با موفقیت انجام شد']);
    }


    private function getFilteredParams($request)
    {// گرفتن پارامترهای جستجو
        $user_id = $request->user_id ?? null;
        $status  = $request->status  ?? -1; // no status filter by default
        $from    = $request->from    ?? null;
        $to      = $request->to      ?? null;
        $createFrom      = $request->createFrom      ?? 0;
        $createTo      = $request->createTo      ?? 0;

        return [$user_id, $status, $from, $to, $createFrom, $createTo];
    }

    private function getTotalSumByStatus(Request $request)
    {
        // گرفتن پارامترهای جستجو
        [$user_id,$status,$from,$to,$createFrom,$createTo] = $this->getFilteredParams($request);

        if(empty($user_id) and $status < 0 and empty($from)  and empty($to) ){
            $orderSumsFiltered = [] ;
        }
        else{
                $orderSumsFiltered = FrozenAssets::query()
                    ->selectRaw('status, SUM(amount) as total')  // مجموع amount بر اساس status
                    ->where('frozen_assets.type', 'withdraw_request')
                    ->when($user_id, function ($query) use ($user_id) {
                        return $query->where('frozen_assets.user_id', $user_id);
                    })
                    ->when($status !== null && $status >= 0, function ($query) use ($status) {
                        return $query->where('frozen_assets.status', $status);
                    })
                    ->when($from && $to, function ($query) use ($from, $to) {
                        $fromDate = $this->convertToGregorianDate($from);
                        $toDate   = $this->convertToGregorianDate($to);
                        $query->whereBetween('frozen_assets.updated_at', [$fromDate, $toDate]);
                    })
                    ->when($createFrom && $createTo, function ($query) use ($createFrom, $createTo) {
                        $fromDate = $this->convertToGregorianDate($createFrom);
                        $toDate   = $this->convertToGregorianDate($createTo);
                        $query->whereBetween('frozen_assets.created_at', [$fromDate, $toDate]);
                    })
                    ->groupBy('status')
                    ->get();

        }


        $orderSumsAll = FrozenAssets::selectRaw('status, SUM(amount) as total')
            ->where('frozen_assets.type', 'withdraw_request')
            ->groupBy('status')
            ->get();

        return [$orderSumsFiltered ,$orderSumsAll ];

    }
    private function getTableRows(Request $request)
    {
        [$user_id,$status,$from,$to,$createFrom,$createTo] = $this->getFilteredParams($request);
        $limit       = config('admin.paginate.limit');

        $presentable = FrozenAssets::where(['frozen_assets.type' => 'withdraw_request'])
            ->join('users', function ($join) {
                $join->on('users.id', '=', 'frozen_assets.user_id');
            })
            ->leftJoin('cards', function ($join) {
                $join->on('users.id', '=', 'cards.user_id');
            })
            ->leftJoin('meta', function ($join) {
                $join->on('meta.metable_id', '=', 'frozen_assets.id')
                    ->where('meta.metable_type', '=', morphName(FrozenAssets::class))
                    ->where('meta.key', '=', 'result');
            })
            ->groupBy('frozen_assets.id')
            ->select('frozen_assets.*', 'meta.value', 'users.username', 'users.fname', 'users.lname', 'users.email', 'users.phone', 'users.displayName', 'cards.name', 'cards.iban', 'cards.account_number')
            ->orderByRaw('frozen_assets.status=1 DESC,frozen_assets.created_at DESC')
            ->when($user_id, function ($query) use ($user_id) {
                return $query->where('frozen_assets.user_id', $user_id);
            })
            ->when($status >= 0, function ($query) use ($status) {
                return $query->where('frozen_assets.status', $status);
            })
            ->when($from && $to, function ($query) use ($from,$to) {
                $fromDate = $this->convertToGregorianDate($from);
                $toDate   = $this->convertToGregorianDate($to);
                $query->whereBetween('frozen_assets.updated_at', [$fromDate, $toDate]);
            })
            ->when($createFrom && $createTo, function ($query) use ($createFrom,$createTo) {
                $fromDate = $this->convertToGregorianDate($createFrom);
                $toDate   = $this->convertToGregorianDate($createTo);
                $query->whereBetween('frozen_assets.created_at', [$fromDate, $toDate]);
            });

        return $presentable->paginate($limit)->withQueryString();

    }





}
