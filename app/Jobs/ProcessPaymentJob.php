<?php

namespace App\Jobs;

use App\Models\Market\Order;
use App\Models\Market\Payment;
use App\Services\PaymentCalculationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessPaymentJob implements ShouldQueue
{
    use Queueable;
    public PaymentCalculationService $paymentCalculationService;
    protected $order;
    protected $payment;

    // پراپرتی های تعداد تلاش و مدت استراحت که در لاراول به صورت خودکار وجود دارند و اتومات هستند
    public $tries = 3;
    public $backoff = 10;

    /**
     * Create a new job instance.
     */
    public function __construct(Order $order, Payment $payment)
    {
        $this->order = $order;
        $this->payment = $payment;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->paymentCalculationService->paymentCallBack(null, $this->order, $this->payment);
    }

    public function failed(\Throwable $exception): void
    {

        $payment = Payment::where('id', $this->payment->id)->findOrFail();
        $order = Order::where('id', $this->order->id)->findOrFail();

        $payment->update([
            'status' => 'needs_review'
        ]);

        $order->update([
            'payment_status' => 'needs_review',
            'order_status' => 'needs_review',
        ]);

        //  لاگ کردن خطای نهایی
        Log::critical("ProcessPaymentJob FAILED permanently", [
            'payment_id' => $this->payment->id,
            'order_id' => $this->order->id,
            'exception' => $exception->getMessage()
        ]);
    }
}
