<?php

namespace App\Observers;

use App\Exceptions\CartItemActiveGatewayException;
use App\Exceptions\ProductInCartException;
use App\Models\Market\ProductVariant;
use Illuminate\Support\Facades\Cache;

class ProductVariantObserver
{

    public function saved(ProductVariant $variant)
    {
        Cache::forget("products:detail:{$variant->product_id}");
    }

    public function deleting(ProductVariant $variant)
    {
        if ($variant->cartItems()->exists()) {
            throw new  ProductInCartException('The variant is in the users shopping cart and cannot be removed.', 403);
        }
        if ($variant->orderItems()->exists()) {
            throw new ProductInCartException('This variant has been ordered by users and cannot be deleted.', 403);
        }
    }

    public function deleted(ProductVariant $variant)
    {
        Cache::forget("products:detail:{$variant->product->id}");
    }
}
