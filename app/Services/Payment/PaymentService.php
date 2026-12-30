<?php

namespace App\Services\Payment;

use App\Models\Competition\Competition;
use App\Models\FrozenAssets;
use App\Models\Order;
use App\Enums\PaymentStatuses;
use App\Models\User;
use App\Services\Order\BuyCompetitionTicketHandler;
use App\Services\Order\OrderService;
use Dflydev\DotAccessData\Data;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    // Order::getThePayedForName() titles (payed_for null = wallet charge)
    private const ORDER_TITLES = [
        'User'         => 'ارتقاء حساب کاربری',
        'Competitions' => 'خرید بلیط',
        'wallet'       => 'شارژ کیف پول',
    ];

    // gateway labels shown in the "نوع" column (fin-table-scripts Fin.gateways)
    private const GATEWAY_LABELS = [
        'wallet'      => 'کیف پول',
        'zarinpal'    => 'زرین پال',
        'payping'     => 'پی‌پینگ پی پینگ',
        'zibal'       => 'زیبال',
        'idpay'       => 'آیدی پی',
        'nextpay'     => 'نکست پی',
        'sadad'       => 'سداد',
        'saman'       => 'سامان',
        'behpardakht' => 'به‌پرداخت ملت',
    ];

    public const PAYMENTS_PER_PAGE = 10;
    public const GIFT_LIST_TYPE    = 3;

    public function __construct(
        protected OrderService $orderService
    )
    {
    }


    public function pay(PaymentStrategy $paymentStrategy, Request $request, User $user)
    {
        return $paymentStrategy->pay($request, $user);
    }

    public function getPaymentStrategy(Request $request): PaymentStrategy
    {
        if ($this->isWalletPayment($request)) {
            $user   = auth()->user();
            $amount = (int) $request->get('amount');
            // only the gift money that may be spent on this order counts towards the balance
            $balance = $user ? $user->wallet + $user->usableGiftAmount($this->orderService->getOrderable($request), $amount) : 0;
            if ($balance > 0 && $balance < $amount) {
                return resolve(CombinedPayment::class);
            }
            return resolve(WalletPayment::class);
        }
        return resolve(GatewayPayment::class);
    }

    public function isWalletPayment(Request $request)
    {
        return (bool)$request->get('wallet');

    }

    public function showList(Request $request, User $user){

        return $this->getPayments($request, $user);
    }

    public function getPayments(Request $request, User $user)
    {
        if ((int) $request->get('ListType') === self::GIFT_LIST_TYPE) {
            return $this->getGiftPayments($request, $user);
        }

        $queryObject =  $this->manageFetchingModelObject($request, $user);


        $financials = $queryObject->orderBy('id', 'desc')->paginate(self::PAYMENTS_PER_PAGE);



        $result['payments'] = ($financials->map(function ($financial) {
            return $this->buildTransactionData($financial);
            })->filter()
            ->values()
            ->toArray());


        $result['countAll'] = $financials->total(); // تعداد کل رکوردها
        $result['currentPage'] = $financials->currentPage();
        $result['perPage'] = $financials->perPage();

        return $result;


        //TODO : can using lazy
        // ->lazy();
        /* $financials->each(function ($financial) use (&$result) {
             $data = $this->buildTransactionData($financial);
             if ($data !== null) {
                 $result['payments'][] = $data;
             }
         });*/

    }

    /** Read-only merge of authoritative journal events and verifiable legacy order history. */
    private function getGiftPayments(Request $request, User $user): array
    {
        // Use a single consistent read transaction: the order and journal may change together.
        return DB::transaction(function () use ($request, $user) {
            $journal = DB::table('gift_wallet_transactions')->where('user_id', $user->id)
                ->orderByDesc('id')->get();
            $byReference = $journal->groupBy('reference');
            $entries = $journal->map(fn ($row) => new GiftLedgerHistoryEntry($row))->values();

            // Outgoing gifts debit cash, not the recipient's gift journal.
            // Read only the authenticated sender's explicitly recorded gift debits.
            $sent = $user->wallTransactions()
                ->where('type', \App\Models\WalletTransaction::DEBIT)
                ->where('description', 'کسر مبلغ   برای شارژ هدیه')
                ->where('amount', '>', 0)->orderByDesc('id')->get();
            foreach ($sent as $transfer) {
                $entries->push(new GiftLedgerHistoryEntry((object) [
                    'id' => $transfer->id, 'user_id' => $user->id,
                    'kind' => 'transfer_sent', 'delta' => -(int) $transfer->amount,
                    'reference' => $transfer->transactionable_type === morphName($user)
                        ? 'receiver:'.$transfer->transactionable_id : '',
                    'created_at' => $transfer->created_at,
                ]));
            }

            // Include legacy failed orders only when a recorded return proves the original debit.
            // Raw status avoids Order's status accessor, which can expire and refund an order.
            $orderIds = $journal->filter(fn ($row) => $row->kind === 'failed_refund'
                && preg_match('/\\Aorder:[0-9]+\\z/', $row->reference))
                ->map(fn ($row) => (int) substr($row->reference, 6))->unique()->values();
            $orders = $user->orders()->where(function ($query) use ($orderIds) {
                $query->where(function ($legacy) {
                    $legacy->where('gift_withdraw', '>', 0)
                        ->whereIn('status', [PaymentStatuses::PENDING->value, PaymentStatuses::CONFIRMED->value, PaymentStatuses::REFUNDED->value]);
                })->orWhereIn('id', $orderIds);
            })->orderByDesc('id')->get();

            foreach ($orders as $order) {
                $events = $byReference->get('order:'.$order->id, collect());
                if ($events->contains('kind', 'ticket_spend')) {
                    continue; // Journal is authoritative for this order.
                }

                $failedRefund = $events->firstWhere('kind', 'failed_refund');
                if ($failedRefund) {
                    $entries->push(new GiftTransactionEntry($order, false, (int) $failedRefund->delta));
                    continue;
                }

                $refunds = $events->where('kind', 'ticket_refund');
                $status = (int) $order->getRawOriginal('status');
                $amount = (int) $order->gift_withdraw;
                if ($refunds->isNotEmpty()) {
                    // The first recorded refund key contains the pre-refund gift amount.
                    // Do not guess any earlier unrecorded partial refund.
                    $first = $refunds->sortBy('id')->first();
                    $prefix = 'order:'.$order->id.':refund:';
                    if (str_starts_with($first->operation_key, $prefix)
                        && ctype_digit(substr($first->operation_key, strlen($prefix)))) {
                        $amount = (int) substr($first->operation_key, strlen($prefix));
                    } else {
                        // Unknown provenance: retain only real journal events.
                        continue;
                    }
                }

                if ($amount > 0) {
                    $entries->push(new GiftTransactionEntry($order, false, $amount));
                    if ($status === PaymentStatuses::REFUNDED->value && $refunds->isEmpty()) {
                        $entries->push(new GiftTransactionEntry($order, true));
                    }
                }
            }

            // Stable ties preserve journal id order and legacy order order.
            $entries = $entries->sortByDesc(fn ($entry) => $entry->occurredAt()->getTimestamp())->values();
            $search = trim((string) $request->get('s', ''));
            if ($search !== '') {
                $search = strtr($search, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
                    '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
                $entries = $entries->filter(fn ($entry) =>
                    Str::contains($entry->generateTitleForPaymentList(), $search)
                    || Str::contains(str_replace(',', '', $entry->amount()), str_replace(',', '', $search))
                    || Str::contains((string) $entry->id, $search))->values();
            }

            $page = max(1, (int) $request->get('page', 1));
            $perPage = self::PAYMENTS_PER_PAGE;

            $pageEntries = $entries->slice(($page - 1) * $perPage, $perPage);
            $ids = $pageEntries->filter(fn ($entry) => $entry instanceof GiftLedgerHistoryEntry)
                ->map(fn ($entry) => $entry->counterpartId())->filter()->unique()->values();
            $counterparts = User::query()->whereIn('id', $ids)
                ->get(['id', 'displayName', 'username', 'profile_visibility'])->keyBy('id');

            return [
                'payments' => $pageEntries
                    ->map(function ($entry) use ($counterparts) {
                        $dto = $this->buildTransactionData($entry);
                        if (!$dto || !$entry instanceof GiftLedgerHistoryEntry || !$entry->counterpartRole()) {
                            return $dto;
                        }
                        $person = $counterparts->get($entry->counterpartId());
                        $dto->giftCounterpart = [
                            'role' => $entry->counterpartRole(),
                            'name' => $person ? ($person->displayName ?: $person->username ?: 'نامشخص') : 'نامشخص',
                            'url' => $person && filled($person->username)
                                && (int) $person->profile_visibility !== User::PRIVATE_PROFILE
                                ? route('users.profile', $person->username) : null,
                        ];
                        return $dto;
                    })
                    ->filter()->values()->toArray(),
                'countAll' => $entries->count(),
                'currentPage' => $page,
                'perPage' => $perPage,
            ];
        });
    }

    private function buildTransactionData($financial)
    {
        try {

            return new PaymentDTO($financial,$this->orderService);

        } catch (Exception $e) {

            // مدیریت خطاها در اینجا
            Log::channel('debug')->error('Error processing financialable: ' . $e->getMessage(), [
                'id'   => $financial->id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return null;
        }
    }

    private function getPaymentId($financialable)
    {
        // بررسی نوع financialable و بازگرداندن id مرتبط
        if ($financialable instanceof Order) {
            return $financialable->transaction_id();
        }

        if ($financialable instanceof FrozenAssets) {
            return $financialable->transactionID();
        }

        return '';
    }
    private function getPaginationData(Request $request)
    {
        $page = $request->get('page', 1); // اگر صفحه ارسال نشده بود، مقدار پیش‌فرض 1
        $perPage = self::PAYMENTS_PER_PAGE;
        $skip = ($page - 1) * $perPage;

        return compact('page', 'perPage', 'skip');
    }

    public function manageFetchingModelObject(Request $request, User $user)
    {
        $typeOfList = $request->get("ListType") ?? 0 ;
        switch ($typeOfList){
            case "1";
                   return $this->getWalletTransactionsQueryObject($request, $user);
            case "2";
                return $this->getFrozenAssetsTransactionsQueryObject($request, $user);

            default:
                return $this->getOrderTransactionsQueryObject($request, $user);
        }

    }

    public function getWalletTransactionsQueryObject(Request $request, User $user)
    {
       return $user->wallTransactions()
            ->where(function ($query) use($request){
                if ($request->filled('status')) {
                    $status =(int)$request->get('status');
                    if($status > 0 ){
                        $query->where('type', '=', ( $status-1));

                    }
                }
                if ($search = $this->searchTerm($request)) {
                    $query->where(function ($query) use ($search) {
                        $query->where('description', 'LIKE', "%$search%")
                            ->orWhere('amount', 'LIKE', '%' . $this->searchNumber($search) . '%')
                            ->orWhere('transactionable_id', 'LIKE', "%$search%")
                            // title link: the competition name
                            ->orWhere(function ($query) use ($search) {
                                $query->where('transactionable_type', 'Competitions')
                                    ->whereIn('transactionable_id', $this->competitionIdsMatching($search));
                            });
                    });
                }
            });
       ;

    }

    public function getFrozenAssetsTransactionsQueryObject(Request $request, User $user)
    {
        return $user->FrozenAssets()
            ->with("meta")
            ->where('type', '=', 'withdraw_request')
            ->where(function ($query) use($request){
                if ($request->get('status') > 0) {
                    $status =(int)$request->get('status');
                    $status = $status==3  ? 0 : $status;
                    $query->where('status', '=', $status);
                }
                // انتخاب تاریخ: last N days
                if ((int) $request->get('period') > 0) {
                    $query->where('created_at', '>=', now()->subDays((int) $request->get('period'))->startOfDay());
                }
                if ($search = $this->searchTerm($request)) {
                    $query->where(function ($query) use ($search) {
                        $query->where('id', 'LIKE', "%$search%")
                            ->orWhere('amount', 'LIKE', '%' . $this->searchNumber($search) . '%');
                    });
                }
            });
    }

    private function getOrderTransactionsQueryObject(Request $request, User $user)
    {
          return
              $user->orders()
                    ->where(function ($query) use($request){
                        if ($request->filled('status')) {
                            $status =(int)$request->get('status');

                            $query->where('status', '=', $status);
                        }
                        if ($search = $this->searchTerm($request)) {
                            $query->where(function ($query) use ($search) {
                                $query->where('id', 'LIKE', "%$search%")
                                    ->orWhere('payed', 'LIKE', '%' . $this->searchNumber($search) . '%')
                                    ->orWhere('payment_id', 'LIKE', "%$search%")
                                    ->orWhere('transaction_id', 'LIKE', "%$search%")
                                    ->orWhere('driver', 'LIKE', "%$search%")
                                    // competition name shown after "خرید بلیط - "
                                    ->orWhere(function ($query) use ($search) {
                                        $query->where('payed_for', 'Competitions')
                                            ->whereIn('payed_for_id', $this->competitionIdsMatching($search));
                                    });

                                // row titles and gateway labels as shown in the table
                                foreach (self::ORDER_TITLES as $payedFor => $label) {
                                    if (Str::contains($label, $search)) {
                                        $payedFor === 'wallet'
                                            ? $query->orWhereNull('payed_for')->orWhere('payed_for', 'wallet')
                                            : $query->orWhere('payed_for', $payedFor);
                                    }
                                }
                                foreach (self::GATEWAY_LABELS as $driver => $label) {
                                    if (Str::contains($label, $search)) {
                                        $query->orWhere('driver', $driver);
                                    }
                                }
                            });
                        }
                });
    }

    // Search box value: trimmed, Persian/Arabic digits → Latin, LIKE wildcards escaped
    private function searchTerm(Request $request): string
    {
        $search = trim((string) $request->input('s', ''));
        $search = strtr($search, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', 'ي' => 'ی', 'ك' => 'ک']);

        return str_replace(['%', '_'], ['\%', '\_'], $search);
    }

    // "400,000" → "400000" for amount columns
    private function searchNumber(string $search): string
    {
        return preg_match('/^[\d,.\s]+$/', $search) ? preg_replace('/[,.\s]/', '', $search) : $search;
    }

    private function competitionIdsMatching(string $search)
    {
        return Competition::query()->where('title', 'LIKE', "%$search%")->select('id');
    }


}