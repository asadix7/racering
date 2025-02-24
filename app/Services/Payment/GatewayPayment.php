<?php

namespace App\Services\Payment;

use App\Http\Controllers\Frontend\CallbackController;
use App\Models\User;
use App\Services\Order\OrderService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Payment\Facade\Payment;

class GatewayPayment extends BasePaymentStrategy implements PaymentStrategy
{
    protected string $defaultDriver;

    public function __construct(OrderService $orderService)
    {
        parent::__construct($orderService);

        $this->defaultDriver = config('payment.default');
    }


    public function pay(Request $request, User $user): array | RedirectionForm
    {
        try {

            $result = $this->processGatewayPayment($request, $user);
            // اطمینان
            // از بازگشت نتیجه
            return $result ?: []; // اگر result null باشد، یک آرایه خالی برگردانید
        } catch (\Exception $e) {
            Log::channel('debug')->error('Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            throw $e; // با رها کردن استثنا، خطا را گزارش می‌دهید
        }
    }


    private function processGatewayPayment(Request $request, User $user)
    {
        $orderable = $this->orderService->getOrderable($request);

        $mustPaid = (int) $request->get('amount');

        $mustPaid += $this->orderService->set_site_earn_for_each_transaction($mustPaid);

        $order = $this->createOrder($request, $user, $orderable, $this->defaultDriver, $mustPaid);


        if ($mustPaid <= 0) {
            return   $this->completeOrderGatewayPayment($order, $request);
        }

        $invoice = $this->createInvoice($mustPaid);



        return $this->execPayment($this->defaultDriver, $invoice, $order);
    }





    private function completeOrderGatewayPayment( $order, Request $request)
    {
        try {

            $discountCode = $this->orderService->processHaveDiscount($request);

            /** @var CallbackController $invoice */
            $invoice = app()->make(CallbackController::class);

            $result  = $invoice->Do_action_after_payed($order, "پرداخت با کد تخفیف " . $discountCode, $request);
            $result['action'] = route('dashboard.payments');


            return $result ?: []; // اگر result null باشد، یک آرایه خالی برگردانید

        } catch (\Exception $e) {
            Log::channel('debug')->error('Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            throw $e; // با رها کردن استثنا، خطا را گزارش می‌دهید
        }



    }

    protected function execPayment($driver, $invoice, $order)
    {
        try {
            return Payment::via($driver)
                ->callbackUrl(route('gateway.callback', ['payment_id' => $order->payment_id]))
                ->purchase($invoice, function ($driver, $transactionId) use ($order) {
                    $order->transaction_id = $transactionId;
                    $order->save();
                })
                ->pay();

        }
        catch (PurchaseFailedException $e) {
            $order->transaction_result = $e->getMessage();
            Log::channel('Payment')
                ->error('Error: ' . $e->getMessage(), [
                    'file' => $e->getFile(),
                    'data' => $e->getMessage(),
                    'line' => $e->getLine(),
            ]);

            $order->status = 0;
            $order->save();
            throw new \Exception($e->getMessage());
        }
    }


}
