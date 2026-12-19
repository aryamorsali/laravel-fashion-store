<?php

namespace App\Observers;

use App\Models\Content\FAQ;

class FaqObserver
{
    /**
     * Handle the FAQ "created" event.
     */
    public function created(FAQ $fAQ): void
    {
        //
    }

    /**
     * Handle the FAQ "updated" event.
     */
    public function updated(FAQ $fAQ): void
    {
        //
    }

    /**
     * Handle the FAQ "deleted" event.
     */
    public function deleted(FAQ $fAQ): void
    {
        //
    }

    /**
     * Handle the FAQ "restored" event.
     */
    public function restored(FAQ $fAQ): void
    {
        //
    }

    /**
     * Handle the FAQ "force deleted" event.
     */
    public function forceDeleted(FAQ $fAQ): void
    {
        //
    }
}
