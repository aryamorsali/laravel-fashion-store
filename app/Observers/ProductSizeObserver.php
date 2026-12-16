<?php

namespace App\Observers;

use App\Models\Market\ProductSize;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class ProductSizeObserver
{
    /**
     * Handle the Size "created" event.
     */
    public function created(ProductSize $size): void
    {
        Cache::forget(CacheKeys::PRODUCT_SIZES);
    }

    /**
     * Handle the Size "updated" event.
     */
    public function updated(ProductSize $size): void
    {
        Cache::forget(CacheKeys::PRODUCT_SIZES);
    }

    /**
     * Handle the Size "deleted" event.
     */
    public function deleted(ProductSize $size): void
    {
        Cache::forget(CacheKeys::PRODUCT_SIZES);
    }
}
