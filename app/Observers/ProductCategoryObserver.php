<?php

namespace App\Observers;

use App\Models\Market\ProductCategory;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class ProductCategoryObserver
{
    /**
     * Handle the ProductCategory "created" event.
     */
    public function created(ProductCategory $productCategory): void
    {
        Cache::forget(CacheKeys::PRODUCT_CATEGORIES);
    }

    /**
     * Handle the ProductCategory "updated" event.
     */
    public function updated(ProductCategory $productCategory): void
    {
        Cache::forget(CacheKeys::PRODUCT_CATEGORIES);
    }

    /**
     * Handle the ProductCategory "deleted" event.
     */
    public function deleted(ProductCategory $productCategory): void
    {
        Cache::forget(CacheKeys::PRODUCT_CATEGORIES);
    }

    /**
     * Handle the ProductCategory "restored" event.
     */
    public function restored(ProductCategory $productCategory): void
    {
        Cache::forget(CacheKeys::PRODUCT_CATEGORIES);
    }

    /**
     * Handle the ProductCategory "force deleted" event.
     */
    public function forceDeleted(ProductCategory $productCategory): void
    {
        Cache::forget(CacheKeys::PRODUCT_CATEGORIES);
    }
}
