<?php

namespace App\Http\Controllers\Customer\SalesProcess;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\Payment\PaymentCallbackRequest;
use App\Http\Requests\Customer\Payment\PaymentRequest;
use App\Jobs\ProcessPaymentJob;
use App\Services\Infrastructure\Payment\PaymentService;
use App\Models\Market\Order;
use App\Models\Market\Payment;
use App\Services\CartCalculator;
use App\Services\PaymentCalculationService;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    protected $paymentService, $paymentCalculationService;
    public function __construct(PaymentService $paymentService, PaymentCalculationService $paymentCalculationService)
    {
        $this->paymentService = $paymentService;
        $this->paymentCalculationService = $paymentCalculationService;
    }


    public function payment(PaymentRequest $request, CartCalculator $cartCalculator)
    {
        $inputs = $request->validated();

        $result = $this->paymentCalculationService->payment($inputs, $cartCalculator);

        return $this->paymentService->zarinpal($result['order']->order_final_amount, $result['order'], $result['payment']);
    }


    public function paymentCallBack(PaymentCallbackRequest $request, Order $order, Payment $payment)
    {
        try {
            return $this->paymentCalculationService->paymentCallBack($request, $order, $payment);
        } catch (\Exception $e) {
            Log::error('Problem with order with unclear status (callback payment): ' . $e->getMessage());

            ProcessPaymentJob::dispatch($order, $payment);

            return redirect()->route('customer.home')->with(
                'alert-section-error',
                'Your payment status has been received, but due to system congestion, the order is being processed. Your order status will be updated in a few minutes.'
            );
        }
    }
}
