<?php

namespace App\Observers;

use App\Models\Market\ProductColor;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class ProductColorObserver
{
    /**
     * Handle the Color "created" event.
     */
    public function created(ProductColor $color): void
    {
        Cache::forget(CacheKeys::PRODUCT_COLORS);
    }

    /**
     * Handle the Color "updated" event.
     */
    public function updated(ProductColor $color): void
    {
        Cache::forget(CacheKeys::PRODUCT_COLORS);
    }

    /**
     * Handle the Color "deleted" event.
     */
    public function deleted(ProductColor $color): void
    {
        Cache::forget(CacheKeys::PRODUCT_COLORS);
    }
}
