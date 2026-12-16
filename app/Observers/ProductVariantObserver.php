<?php

namespace App\Observers;

use App\Exceptions\CartItemActiveGatewayException;
use App\Exceptions\ProductInCartException;
use App\Models\Market\ProductVariant;

class ProductVariantObserver
{
    public function deleting(ProductVariant $variant)
    {
        if ($variant->cartItems()->exists()) {
            throw new  ProductInCartException('The variant is in the users shopping cart and cannot be removed.', 403);
        }
        if ($variant->orderItems()->exists()) {
            throw new ProductInCartException('This variant has been ordered by users and cannot be deleted.', 403);
        }
    }
}
