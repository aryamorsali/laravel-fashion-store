<?php

namespace App\Observers;

use App\Models\Market\Brand;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class BrandObserver
{
    /**
     * Handle the Brand "created" event.
     */
    public function created(Brand $brand): void
    {
        Cache::forget(CacheKeys::BRANDS);
    }

    /**
     * Handle the Brand "updated" event.
     */
    public function updated(Brand $brand): void
    {
        Cache::forget(CacheKeys::BRANDS);
    }

    /**
     * Handle the Brand "deleted" event.
     */
    public function deleted(Brand $brand): void
    {
        Cache::forget(CacheKeys::BRANDS);
    }

}
