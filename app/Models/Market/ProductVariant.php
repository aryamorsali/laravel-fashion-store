<?php

namespace App\Models\Market;

use App\Exceptions\ProductInCartException;
use App\Models\Market\Product;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function color()
    {
        return $this->belongsTo(ProductColor::class);
    }
    public function size()
    {
        return $this->belongsTo(ProductSize::class);
    }

    public function amazingSale()
    {
        return $this->hasOne(AmazingSale::class);
    }
    public function activeAmazingSale()
    {
        return $this->hasOne(AmazingSale::class)
            ->where('is_active', true)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now());
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'product_variant_id');
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class, 'product_variant_id');
    }


    public function warehouseVariants()
    {
        return $this->hasMany(WarehouseVariant::class);
    }

    public function availableStock()
    {
        return $this->warehouseVariants
            ->sum(fn($w) => $w->stock - $w->reserved);
    }



    ////////////////////////////////////////////////////////////////////////////////

    public function getHasAmazingSaleAttribute()
    {
        return $this->activeAmazingSale !== null;
    }

    public function getDiscountPercentageAttribute()
    {
        if (!$this->has_amazing_sale) {
            return 0;
        }

        return $this->activeAmazingSale->percentage;
    }

    public function getFinalPriceAttribute()
    {
        if (!$this->has_amazing_sale) {
            return $this->price;
        }

        return $this->price - (($this->price * $this->discount_percentage) / 100);
    }

    ////////////////////////////////////////////////////////////////////////////////////

    protected static function booted()
    {
        static::deleting((function ($product) {
            if ($product->cartItems()->exists()) {
                throw new  ProductInCartException('The variant is in the users shopping cart and cannot be removed.', 403);
            }
            if ($product->orderItems()->exists()) {
                throw new ProductInCartException('This variant has been ordered by users and cannot be deleted.', 403);
            }
        }));
    }
}
