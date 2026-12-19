<?php

namespace App\Observers;

use App\Models\Content\Post;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class PostObserver
{
    /**
     * Handle the Post "created" event.
     */
    public function created(Post $post): void
    {
        Cache::forget(CacheKeys::POSTS);
    }

    /**
     * Handle the Post "updated" event.
     */
    public function updated(Post $post): void
    {
        Cache::forget(CacheKeys::POSTS);
    }

    /**
     * Handle the Post "deleted" event.
     */
    public function deleted(Post $post): void
    {
        Cache::forget(CacheKeys::POSTS);
    }

    /**
     * Handle the Post "restored" event.
     */
    public function restored(Post $post): void
    {
        Cache::forget(CacheKeys::POSTS);
    }

    /**
     * Handle the Post "force deleted" event.
     */
    public function forceDeleted(Post $post): void
    {
        Cache::forget(CacheKeys::POSTS);
    }
}
