<?php

namespace App\Observers;

use App\Models\Content\PostCategory;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class PostCategoryObserver
{
    /**
     * Handle the PostCategory "created" event.
     */
    public function created(PostCategory $postCategory): void
    {
        Cache::forget(CacheKeys::POST_CATEGORIES);
    }

    /**
     * Handle the PostCategory "updated" event.
     */
    public function updated(PostCategory $postCategory): void
    {
        Cache::forget(CacheKeys::POST_CATEGORIES);
    }

    /**
     * Handle the PostCategory "deleted" event.
     */
    public function deleted(PostCategory $postCategory): void
    {
        Cache::forget(CacheKeys::POST_CATEGORIES);
    }

    /**
     * Handle the PostCategory "restored" event.
     */
    public function restored(PostCategory $postCategory): void
    {
        Cache::forget(CacheKeys::POST_CATEGORIES);
    }

    /**
     * Handle the PostCategory "force deleted" event.
     */
    public function forceDeleted(PostCategory $postCategory): void
    {
        Cache::forget(CacheKeys::POST_CATEGORIES);
    }
}
