<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;

class InvalidCouponException extends Exception
{
    public function render(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'error',
                'message' => $this->getMessage(),
            ], $this->getCode());
        }

        // اگر درخواست وب بود
        session()->forget('applied_coupon');

        return redirect()->route('customer.sales-process.shoping-cart')->with('toast-error', $this->getMessage());
    }
}
