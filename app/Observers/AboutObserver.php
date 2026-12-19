<?php

namespace App\Observers;

use App\Models\Content\About;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class AboutObserver
{
    /**
     * Handle the About "updated" event.
     */
    public function updated(About $about): void
    {
        Cache::forget(CacheKeys::ABOUT);
    }
}
