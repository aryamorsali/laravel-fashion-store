<?php


namespace App\Services;

use App\Exceptions\EmptyCartException;
use App\Exceptions\PaymentOrderMismatchException;
use App\Http\Resources\OrderResource;
use App\Services\Infrastructure\Payment\PaymentService;
use App\Models\Market\CommonDiscount;
use App\Models\Market\Order;
use App\Models\Market\Payment;
use App\Models\Market\Address;
use App\Models\Market\CartItem;
use App\Models\Market\Coupon;
use App\Models\Market\CouponUser;
use App\Models\Market\Delivery;
use App\Models\Market\InventoryAllocation;
use App\Models\Market\WarehouseTransaction;
use App\Models\Market\WarehouseVariant;
use App\Models\User;
use App\Notifications\LowStockNotification;
use App\Notifications\NewOrderRegisteredNotification;
use App\Notifications\PaymentFailedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PaymentCalculationService
{
    protected $paymentService;
    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function payment($inputs, $cartCalculator, $couponCode = null)
    {
        $result = DB::transaction(function () use ($inputs, $cartCalculator, $couponCode) {

            $code = $couponCode ?? session('applied_coupon');

            $userId = Auth::user()->id;

            $address = Address::with(['province', 'city'])->where('user_id', $userId)->findOrFail($inputs['address_id']);

            $delivery = Delivery::findOrFail($inputs['delivery_id']);

            // محاسبه سبد
            $cartItems = CartItem::where('user_id', $userId)->orderBy('id')->lockForUpdate()->with([
                'productVariant',
                'productVariant.product',
                'productVariant.amazingSale',
            ])->get();

            if ($cartItems->isEmpty()) {
                throw new EmptyCartException('Your shopping cart is empty.', 422);
            }

            $commonDiscount = CommonDiscount::where('status', 1)->where('start_date', '<=', now())->where('end_date', '>=', now())->first();

            $coupon = null;
            if ($code) {
                $coupon = Coupon::where('code',  $code)->first();
            }
            $totals = $cartCalculator->calculateCartTotals($cartItems, $commonDiscount, $coupon?->code);


            // create order
            $addressSnapshot = [
                'province' => $address->province->name,
                'city' => $address->city->name,
                'address' => $address->address,
                'postal_code' => $address->postal_code,
                'receiver' => $address->recipient_name,
                'mobile' => $address->mobile,
                'unit' => $address->unit,
                'no' => $address->no,
            ];

            $deliverySnapshot = [
                'name' => $delivery->name,
                'delivery_cost' => $delivery->delivery_cost,
                'delivery_days' => $delivery->delivery_days,
            ];

            // ممکن است کوپن در سرویس نامعتبر، منقضی یا قبلا استفاده شده باشد
            $couponApplied = $coupon && $totals['couponDiscount'] > 0;

            if (!$couponApplied) {
                $coupon = null;
                if (session()->has('applied_coupon')) {
                    session()->forget('applied_coupon');
                }
            }

            $couponSnapshot = $coupon ? [
                'code' => $coupon->code,
                'amount' => $coupon->amount,
                'amount_type' => $coupon->amount_type,     // درصدی یا عددی
                'discount_ceiling' => $coupon->discount_ceiling,
                'type' => $coupon->type,    // عمومی یا خصوصی
                'user_id' => $coupon->user_id,
                'status' => $coupon->status,
                'start_date' => $coupon->start_date,
                'end_date' => $coupon->end_date,
            ] : null;

            $commonDiscountSnapshot = $commonDiscount ? [
                'title' => $commonDiscount->title,
                'status' => $commonDiscount->status,
                'start_date' => $commonDiscount->start_date,
                'end_date' => $commonDiscount->end_date,
                'percentage' => $commonDiscount->percentage,
                'discount_ceiling' => $commonDiscount->discount_ceiling,
                'minimal_order_amount' => $commonDiscount->minimal_order_amount,
            ] : null;

            //  order data
            $data = [
                'user_id' => $userId,
                'address_id' => $inputs['address_id'],
                'address_snapshot' => $addressSnapshot,
                'order_final_amount' => $totals['totalCartPrice'] + $delivery->delivery_cost,
                'order_total_products_discount_amount' => $totals['productDiscounts'],
                'order_discount_amount' => $totals['productDiscounts'] + $totals['commonDiscountAmount'] + $totals['couponDiscount'],
                'delivery_id' => $inputs['delivery_id'],
                'delivery_snapshot' => $deliverySnapshot,
                'delivery_amount' => $delivery->delivery_cost,
                'delivery_date' => $delivery->delivery_days ? now()->addDays($delivery->delivery_days) : null,

                'coupon_id' => $coupon ? $coupon->id : null,
                'coupon_snapshot' => $couponSnapshot,
                'order_coupon_discount_amount' => $totals['couponDiscount'],
                'common_discount_id' => $totals['commonDiscountAmount'] > 0 ? $commonDiscount?->id : null,
                'common_discount_snapshot' => $commonDiscountSnapshot,
                'order_common_discount_amount' => $totals['commonDiscountAmount'],
            ];

            $order = Order::where('user_id', $userId)
                ->whereIn('order_status', ['not_checked', 'awaiting_confirmation'])
                ->whereIn('payment_status', ['unpaid', 'failed'])
                ->lockForUpdate()
                ->latest()
                ->first();

            if ($order) {
                $order->load('orderItems.allocations');

                // آزاد سازی تخصیص‌ های قبلی (برگرداندن به حالت اختصاص نیافته در سبد خرید)
                foreach ($order->orderItems as $orderItem) {
                    InventoryAllocation::query()
                        ->where('order_item_id', $orderItem->id)
                        ->update(['order_item_id' => null]);
                }

                // حذف فیزیکی order item
                $order->orderItems()->forceDelete();

                // سفارش قبلی ناتمام وجود داره آپدیتش کن
                $order->update($data);
            } else {
                // سفارش جدید بساز
                $order = Order::create($data);
            }

            // ساختن order items
            foreach ($cartItems as $cartItem) {

                $productSnapshot = [
                    'has_color' => $cartItem->productVariant->product->has_color,
                    'has_size' => $cartItem->productVariant->product->has_size,
                    'name' => $cartItem->productVariant->product->name,
                    'slug' => $cartItem->productVariant->product->slug,
                    'description' => $cartItem->productVariant->product->description ?? null,
                    'image' => $cartItem->productVariant->product->image,
                    'base_price' => $cartItem->productVariant->product->base_price,
                    'brand_id' => $cartItem->productVariant->product->brand_id ?? null,
                    'category_id' => $cartItem->productVariant->product->category_id ?? null,
                    'status' => $cartItem->productVariant->product->status,
                    'published_at' => $cartItem->productVariant->product->published_at ?? null,
                    'created_at' => $cartItem->productVariant->product->created_at ?? null,
                    'updated_at' => $cartItem->productVariant->product->updated_at ?? null,
                    'deleted_at' => $cartItem->productVariant->product->deleted_at ?? null,
                ];

                $amazingSaleSnapshot = $cartItem->productVariant->activeAmazingSale ?  [
                    'product_variant_id' => $cartItem->productVariant->id,
                    'percentage' => $cartItem->productVariant->activeAmazingSale->percentage,
                    'start_date' => $cartItem->productVariant->activeAmazingSale->start_date,
                    'end_date' => $cartItem->productVariant->activeAmazingSale->end_date,
                    'is_active' => $cartItem->productVariant->activeAmazingSale->is_active,
                    'created_at' => $cartItem->productVariant->activeAmazingSale->created_at ?? null,
                    'updated_at' => $cartItem->productVariant->activeAmazingSale->updated_at ?? null,
                    'deleted_at' => $cartItem->productVariant->activeAmazingSale->deleted_at ?? null,
                ] : null;

                $amazingSaleDiscountAmount = $cartItem->productVariant->activeAmazingSale
                    ? ($cartItem->productVariant->price * $cartItem->productVariant->activeAmazingSale->percentage) / 100 : 0;

                // create order item
                $orderItem = $order->orderItems()->create([
                    'product_variant_id' => $cartItem->productVariant->id,
                    'amazing_sale_id' => $cartItem->productVariant->activeAmazingSale?->id,
                    'product_snapshot' => $productSnapshot,
                    'amazing_sale_snapshot' => $amazingSaleSnapshot,
                    'amazing_sale_discount_amount' => $amazingSaleDiscountAmount,
                    'quantity' => $cartItem->quantity,
                    'final_product_price' => $cartItem->productVariant->price - $amazingSaleDiscountAmount,
                    'final_total_price' => $cartItem->quantity * ($cartItem->productVariant->price - $amazingSaleDiscountAmount),
                ]);


                // allocation آپدیت
                $allocations = InventoryAllocation::query()
                    ->where('cart_item_id', $cartItem->id)
                    ->whereNull('order_item_id')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($allocations as $allocation) {
                    $allocation->update([
                        'order_item_id' => $orderItem->id,
                    ]);
                }
            }

            // create payment

            $payment = Payment::where('order_id', $order->id)
                ->whereIn('status', ['unpaid', 'failed'])
                ->lockForUpdate()
                ->latest()
                ->first();

            if ($payment) {
                $payment->update([
                    'amount' => $order->order_final_amount,
                    'gateway' => 'zarinpal',
                    'status' => 'unpaid',
                    'transaction_id' => null,
                    'paid_at' => null,
                ]);
            } else {
                $payment = Payment::create([
                    'user_id' => $userId,
                    'order_id' => $order->id,
                    'amount' => $order->order_final_amount,
                    'gateway' => 'zarinpal',
                    'status' => 'unpaid',
                ]);
            }

            return [
                'order' => $order,
                'payment' => $payment,
            ];
        }, attempts: 3);


        return [
            'order' => $result['order'],
            'payment' => $result['payment'],
        ];
    }

    public function paymentCallBack($order, $payment, $request = null)
    {
        if ($payment->order_id !== $order->id) {
            throw new PaymentOrderMismatchException('Payment information does not match the order.', 403);
        }

        $result = $this->paymentService->zarinpalVerify($request, $payment);


        return DB::transaction(function () use ($order, $payment, $result, $request) {

            // برای تشخیص API اگر $request نال بود یعنی از صف اومده و وب است
            $isApi = $request ? $request->expectsJson() : false;

            $cartItemIds = InventoryAllocation::whereIn('order_item_id', $order->orderItems()->pluck('id'))
                ->pluck('cart_item_id')
                ->unique()
                ->filter()
                ->sort()
                ->values();

            if ($cartItemIds->isNotEmpty()) {
                CartItem::whereIn('id', $cartItemIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
            }

            $order = Order::lockForUpdate()->findOrFail($order->id);
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            $order->load([
                'orderItems',
                'orderItems.allocations.cartItem',
                'orderItems.allocations.warehouseVariant.productVariant.product',
                'orderItems.allocations.warehouseVariant.productVariant.color',
                'orderItems.allocations.warehouseVariant.productVariant.size',
            ]);

            // already_paid
            if ($order->order_status === 'confirmed' && $order->payment_status === 'paid' && $payment->status === 'paid') {
                // قبلا سفارش پردازش شده است
                if ($isApi) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'This order has already been successfully paid and registered.',
                        'data' => [
                            'order' => new OrderResource($order),
                            'transaction_id' => $payment->transaction_id,
                        ],
                    ], 200);
                }
                return redirect()->route('customer.home')->with(
                    'toast-success',
                    $result['message']
                );
            }

            // ----------------------------------
            // اگر پرداخت موفق بود
            // ----------------------------------
            if ($result['status'] === 'success') {

                $orderItemIds = $order->orderItems->pluck('id');

                $allocations = InventoryAllocation::whereIn('order_item_id', $orderItemIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                // بروزرسانی تراکنش پرداخت
                $payment->update([
                    'status' => 'paid',
                    'second_response' => [
                        'reference_id' => $result['reference_id'],
                        'driver'       => $result['driver'],
                        'amount'       => (int) $payment->amount,
                        'details'      => $result['details'],
                    ],
                    'paid_at' => now(),
                ]);

                // پرداخت دیرهنگام: سفارش قبلا کنسل شده(اسکاچول سفارش ها رها شده) و رزروها آزاد شدن
                // پول گرفته شده ولی موجودی تضمین نیست سفارش تایید نمیشه و باید دستی بررسی بشه
                if ($order->order_status === 'canceled' || $allocations->isEmpty()) {

                    $order->update([
                        'payment_status' => 'paid',
                    ]);

                    $message = 'Your payment was received, but the order has expired. Please contact support.';

                    Log::critical('Late payment for canceled order', [
                        'order_id' => $order->id,
                        'payment_id' => $payment->id,
                        'reference_id' => $result['reference_id'],
                    ]);

                    if ($isApi) {
                        return response()->json([
                            'status' => 'late_payment',
                            'message' => $message,
                        ], 200);
                    }
                    return redirect()->route('customer.home')->with('toast-error', $message);
                }

                $warehouseVariants = WarehouseVariant::whereIn(
                    'id',
                    $allocations->pluck('warehouse_variant_id')->unique()->sort()->values()
                )
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');


                // کم کردن موجودی و ثبت تراکنش
                foreach ($allocations as $allocation) {
                    $warehouseVariant = $warehouseVariants->get($allocation->warehouse_variant_id);
                    $orderItem = $order->orderItems->firstWhere('id', $allocation->order_item_id);

                    // درست کردن موجودی انبار و واریانت
                    $warehouseVariant->stock -= $allocation->quantity;
                    $warehouseVariant->reserved = max(0, $warehouseVariant->reserved - $allocation->quantity);
                    $warehouseVariant->sold += $allocation->quantity;

                    // ثبت تراکنش
                    WarehouseTransaction::create([
                        'warehouse_id' => $warehouseVariant->warehouse_id,
                        'product_variant_id' => $orderItem->product_variant_id,
                        'type' => 'out',
                        'quantity' => $allocation->quantity,
                        'unit_price' => $orderItem->final_product_price,
                    ]);
                }
                $warehouseVariants->each->save();

                // حذف تخصیص داده شده ها و آیتم سبد کاربر
                $cartItemIds = $allocations->pluck('cart_item_id')->unique()->filter();

                InventoryAllocation::whereIn('id', $allocations->pluck('id'))->delete();

                if ($cartItemIds->isNotEmpty()) {
                    CartItem::whereIn('id', $cartItemIds)->delete();
                }

                // اگر کاربر از کوپن استفاده کرده بود
                if ($order->coupon_id) {
                    CouponUser::create([
                        'user_id' => $order->user_id,
                        'coupon_id' => $order->coupon_id,
                        'order_id' => $order->id,
                        'used_at' => now(),
                    ]);
                }

                $order->update([
                    'order_status' => 'confirmed',
                    'payment_status' => 'paid',
                ]);

                // ثبت نوتیفیکیشن برای ادمین مورد نظر
                // new order notification
                $orderAdmins = User::where('activation', 1)->get()->filter(function ($u) {
                    return $u->is_owner || $u->hasPermissionTo('manage-orders');
                });

                foreach ($orderAdmins as $admin) {
                    DB::afterCommit(function () use ($admin, $order) {

                        $admin->notify(new NewOrderRegisteredNotification($order->fresh()));
                    });
                }

                // low stock notification
                $lowStockItems = [];
                $seenVariantIds = [];

                // پیدا کردن موجودی واریانت خریداری شده
                // Order -> OrderItems -> InventoryAllocation -> WarehouseVariant -> stock
                foreach ($order->orderItems as $item) {
                    foreach ($item->allocations as $allocation) {
                        $warehouseVariant = $warehouseVariants->get($allocation->warehouse_variant_id);

                        // اگر موجودی زیر 5 تاست و قبلا آن را در لیست اضافه نکرده‌ایم
                        if ($warehouseVariant && $warehouseVariant->stock < 5) {

                            $variantId = $warehouseVariant->productVariant->id ?? null;
                            if ($variantId && in_array($variantId, $seenVariantIds)) {
                                continue;
                            }

                            $seenVariantIds[] = $variantId;

                            $lowStockItems[] = [
                                'warehouse_id' => $warehouseVariant->warehouse_id,
                                'product_variant_id' => $warehouseVariant->productVariant->id ?? null,
                                'name' => $warehouseVariant->productVariant->product->name ?? 'Unspecified product',
                                'color' => $warehouseVariant->productVariant->color?->name ?? null,
                                'size' => $warehouseVariant->productVariant->size?->name ?? null,
                            ];
                        }
                    }
                }

                //  ارسال نوتیفیکیشن فقط در صورت نیاز
                if (!empty($lowStockItems)) {

                    $warehouseAdmins = User::where('activation', 1)->get()->filter(function ($u) {
                        return $u->is_owner || $u->hasPermissionTo('view-inventory') || $u->hasPermissionTo('view-warehouse');
                    });

                    foreach ($warehouseAdmins as $admin) {
                        // نوتیفیکیشن ها بعد از commit و بدون تاثیر روی ثبت پرداخت

                        DB::afterCommit(function () use ($admin, $lowStockItems) {

                            $admin->notify(new LowStockNotification($lowStockItems));
                        });
                    }
                }


                if ($isApi) {
                    return response()->json([
                        'status' => 'success',
                        'message' => $result['message'],
                        'data' => [
                            'order' => new OrderResource($order->fresh()->load('orderItems')),
                            'reference_id' => $result['reference_id'],
                        ],
                    ], 200);
                }

                return redirect()->route('customer.home')->with(
                    'toast-success',
                    $result['message']
                );
            }




            // ----------------------------------
            // اگر پرداخت ناموفق یا کنسل شده بود
            // ---------------------------------

            // invalid_authority
            if (in_array($result['status'], [
                'invalid_authority',
                'mismatched_authority',
            ], true))
            {
                  return $isApi ? response()->json([
                        'status' => $result['status'],
                        'message' => $result['message'],
                    ], 400)
                    : redirect()->route('customer.home')->with('toast-error', $result['message']);
            }

            // شده failed
            if ($result['status'] === 'verification_failed') {
                $payment->update([
                    'status' =>  'failed',
                    'second_response' => $result['payload'],
                ]);
                $order->update([
                    'payment_status' =>  'failed',
                    'order_status'   =>  'awaiting_confirmation',
                    'delivery_status' => 'canceled'
                ]);

                // ثبت نوتیفیکیشن برای ادمین مورد نظر
                $admins = User::where('activation', 1)->get()->filter(function ($u) {
                    return $u->is_owner || $u->hasPermissionTo('manage-orders') || $u->hasPermissionTo('manage-payments');
                });

                foreach ($admins as $admin) {
                    DB::afterCommit(function () use ($admin, $order, $payment) {
                        $admin->notify(new PaymentFailedNotification($order->fresh(), $payment->fresh()));
                    });
                }


                if ($isApi) {
                    return response()->json([
                        'status' => $result['status'],
                        'message' => $result['message'],
                    ], 400);
                }
                return redirect()->route('customer.home')->with('toast-error', $result['message']);
            }

            // کنسل شده توسط کاربر
            if ($result['status'] === 'canceled_by_user') {
                $payment->update([
                    'status' =>  'unpaid',
                    'second_response' => $result['payload'],
                ]);

                $order->update([
                    'payment_status' => 'unpaid',
                    'order_status'   => 'canceled',
                ]);

                // آزاد کردن سبد کاربر برای حذف
                foreach ($order->orderItems as $orderItem) {
                    foreach ($orderItem->allocations as $allocation) {
                        $allocation->update([
                            'order_item_id' => null
                        ]);
                    }
                }
                if ($isApi) {
                    return response()->json([
                        'status' => $result['status'],
                        'message' => $result['message'],
                    ], 200);
                }
                return redirect()->route('customer.home')->with('toast-error', $result['message']);
            }
        }, attempts: 3);
    }
}
