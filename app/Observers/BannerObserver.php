<?php

namespace App\Observers;

use App\Models\Content\Banner;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class BannerObserver
{
    /**
     * Handle the Banner "created" event.
     */
    public function created(Banner $banner): void
    {
        Cache::forget(CacheKeys::BANNERS);
    }

    /**
     * Handle the Banner "updated" event.
     */
    public function updated(Banner $banner): void
    {
        Cache::forget(CacheKeys::BANNERS);
    }

    /**
     * Handle the Banner "deleted" event.
     */
    public function deleted(Banner $banner): void
    {
        Cache::forget(CacheKeys::BANNERS);
    }

    /**
     * Handle the Banner "restored" event.
     */
    public function restored(Banner $banner): void
    {
        Cache::forget(CacheKeys::BANNERS);
    }

    /**
     * Handle the Banner "force deleted" event.
     */
    public function forceDeleted(Banner $banner): void
    {
        Cache::forget(CacheKeys::BANNERS);
    }
}
