<?php

namespace App\Observers;

use App\Models\Content\Tag;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class TagObserver
{
    /**
     * Handle the Tag "created" event.
     */
    public function created(Tag $tag): void
    {
        Cache::forget(CacheKeys::TAGS);
        Cache::forget(CacheKeys::POST_TAGS);
    }

    /**
     * Handle the Tag "updated" event.
     */
    public function updated(Tag $tag): void
    {
        Cache::forget(CacheKeys::TAGS);
        Cache::forget(CacheKeys::POST_TAGS);
    }

    /**
     * Handle the Tag "deleted" event.
     */
    public function deleted(Tag $tag): void
    {
        Cache::forget(CacheKeys::TAGS);
        Cache::forget(CacheKeys::POST_TAGS);
    }
}
