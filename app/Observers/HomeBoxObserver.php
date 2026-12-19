<?php

namespace App\Observers;

use App\Models\Market\HomeBox;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class HomeBoxObserver
{
    /**
     * Handle the HomeBox "created" event.
     */
    public function created(HomeBox $homeBox): void
    {
        Cache::forget(CacheKeys::HOME_BOXES);
    }

    /**
     * Handle the HomeBox "updated" event.
     */
    public function updated(HomeBox $homeBox): void
    {
        Cache::forget(CacheKeys::HOME_BOXES);
    }

    /**
     * Handle the HomeBox "deleted" event.
     */
    public function deleted(HomeBox $homeBox): void
    {
        Cache::forget(CacheKeys::HOME_BOXES);
    }

    /**
     * Handle the HomeBox "restored" event.
     */
    public function restored(HomeBox $homeBox): void
    {
        Cache::forget(CacheKeys::HOME_BOXES);
    }

    /**
     * Handle the HomeBox "force deleted" event.
     */
    public function forceDeleted(HomeBox $homeBox): void
    {
        Cache::forget(CacheKeys::HOME_BOXES);
    }
}
