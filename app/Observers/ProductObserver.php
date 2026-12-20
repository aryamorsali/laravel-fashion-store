<?php

namespace App\Observers;

use App\Exceptions\ProductInCartException;
use App\Models\Market\Product;
use Illuminate\Support\Facades\Cache;

class ProductObserver
{
    /**
     * Handle the Product "created" event.
     */
    public function saving(Product $product): void
    {
        // بررسی اینکه آیا ماهیت سایز یا رنگ دارد
        $hasVariableNature = $product->has_color || $product->has_size;

        // اگر ماهیت متغیر دارد ولی هیچ واریانتی ندارد → draft شود
        if ($hasVariableNature && $product->variants()->doesntExist()) {
            $product->status = 'draft';
        }
    }

    public function saved(Product $product)
    {
        Cache::forget("products:detail:{$product->id}");
        Cache::forget("products:related:{$product->id}");
    }



    public function deleting(Product $product): void
    {
        if ($product->cartItems()->exists()) {
            throw new  ProductInCartException('The product is in the users shopping cart and cannot be removed.', 403);
        }
        if ($product->orderItems()->exists()) {
            throw new ProductInCartException('This product has been ordered by users and cannot be deleted.', 403);
        }
    }

    public function deleted(Product $product)
    {
        Cache::forget("products:detail:{$product->id}");
        Cache::forget("products:related:{$product->id}");
    }
}
