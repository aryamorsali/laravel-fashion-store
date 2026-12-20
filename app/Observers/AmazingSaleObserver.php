<?php

namespace App\Observers;

use App\Models\Market\AmazingSale;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class AmazingSaleObserver
{
    /**
     * Handle the AmazingSale "created" event.
     */
    public function created(AmazingSale $amazingSale): void
    {
        Cache::forget(CacheKeys::AMAZING_SALE_PRODUCTS);
        Cache::forget("products:detail:{$amazingSale->productVariant?->product->id}");
    }

    /**
     * Handle the AmazingSale "updated" event.
     */
    public function updated(AmazingSale $amazingSale): void
    {
        Cache::forget(CacheKeys::AMAZING_SALE_PRODUCTS);
        Cache::forget("products:detail:{$amazingSale->productVariant?->product->id}");
    }

    /**
     * Handle the AmazingSale "deleted" event.
     */
    public function deleted(AmazingSale $amazingSale): void
    {
        Cache::forget(CacheKeys::AMAZING_SALE_PRODUCTS);
        Cache::forget("products:detail:{$amazingSale->productVariant?->product->id}");
    }
}
