<?php

namespace App\Observers;

use App\Models\Market\WarehouseVariant;
use Illuminate\Support\Facades\Cache;

class WarehouseVariantObserver
{
    /**
     * Handle the WarehouseVariant "created" event.
     */
    public function created(WarehouseVariant $warehouseVariant): void
    {
        Cache::forget("products:detail:{$warehouseVariant->productVariant?->product->id}");
    }

    /**
     * Handle the WarehouseVariant "updated" event.
     */
    public function updated(WarehouseVariant $warehouseVariant): void
    {
        Cache::forget("products:detail:{$warehouseVariant->productVariant?->product->id}");
    }

    /**
     * Handle the WarehouseVariant "deleted" event.
     */
    public function deleted(WarehouseVariant $warehouseVariant): void
    {
        Cache::forget("products:detail:{$warehouseVariant->productVariant?->product->id}");
    }
}
