<?php


namespace App\Services;

use Carbon\Carbon;
use App\Models\Market\Product;
use Illuminate\Support\Facades\Auth;
use App\Models\Content\Comment;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class ProductService
{
    public function productDetail($product, $request)
    {
        abort_if(
            $product->status !== 'published',
            404
        );

        $productCashKey = "products:detail:{$product->id}";

        $product = Cache::remember($productCashKey, 600, function () use ($product) {
            return Product::withTotalSold()
                ->with([
                    'activeComments',
                    'productCategory' => fn($q) => $q->where('status', 1)->with('parent'),
                    'brand' => fn($q) => $q->where('status', 1),
                    'images',
                    'attributeValues.productAttribute',
                    'variants.warehouseVariants',
                    'variants.activeAmazingSale',
                    'variants.color',
                    'variants.size',
                ])
                ->whereKey($product->getKey())->firstOrFail();
        });
        // برسی اینکه توسط کاربر لایک شده یا خیر        !! بیرون از کش مینویسیم
        $product->is_liked_by_user = Auth::check()
            ? $product->likes()->where('user_id', Auth::id())->exists()
            : false;



        $variantsForJs = $product->variants
            ->map(function ($v) {
                return [
                    'id' => $v->id,
                    'color_id' => $v->color?->id,
                    'color_name' => $v->color?->name,
                    'color_hex' => $v->color?->hex_code,
                    'size_id' => $v->size?->id,
                    'size_name' => $v->size?->name,
                    'price' => (float) $v->price,
                    'final_price' => (float) $v->final_price,
                    'stock' => (int) $v->availableStock(),
                    'percentage' => $v->activeAmazingSale?->percentage,
                    'expire_at' => $v->activeAmazingSale?->end_date ? Carbon::parse($v->activeAmazingSale->end_date)->toIso8601String() : null,
                ];
            })->values()->toArray();


        // پیدا کردن واریانتی ک کاربر دیده است
        $requestedVariantId = $request->query('variant');

        $selectedVariant = null;

        if ($requestedVariantId) {
            $selectedVariant = $product->variants->firstWhere('id', (int) $requestedVariantId);
        }

        if (!$selectedVariant || $selectedVariant->availableStock() <= 0) {
            $selectedVariant = $product->variants->first(fn($v) => $v->availableStock() > 0);
        }

        $selectedVariantId = $selectedVariant?->id;

        // محصول در کل موجود هست یا نه؟
        $hasSellableVariant = $product->variants->contains(fn($v) => $v->availableStock() > 0);

        // کامنت های تایید شده
        $approvedComments = $product->activeComments()
            ->with(['user', 'children.user'])
            ->latest()
            ->paginate(5);


        $relatedProductsCashKey = "products:related:{$product->id}";

        // محصولات مرتبط با محصول فعلی
        $relatedProducts = Cache::remember($relatedProductsCashKey, 600, function () use ($product) {
            return Product::where('status', 'published')
                ->where('published_at', '<=', now())
                ->where('category_id', $product->category_id)
                ->where('id', '!=', $product->id)

                // فقط محصولاتی که حداقل یک واریانت موجود دارند
                ->whereHas('variants', function ($q) {
                    $q->whereHas('warehouseVariants', function ($wq) {
                        $wq->whereColumn('stock', '>', 'reserved');
                    });
                })
                ->with([
                    'productCategory',
                    'variants' => function ($q) {
                        $q->whereHas('warehouseVariants', function ($sub) {
                            $sub->whereColumn('stock', '>', 'reserved');
                        });
                    },
                    'variants.amazingSale',
                    'variants.activeAmazingSale',
                    'variants.orderItems',
                    'variants.warehouseVariants',

                ])
                ->inRandomOrder()
                ->take(8)
                ->get();
        });

        // برسی اینکه توسط کاربر لایک شده یا خیر        !! بیرون از کش مینویسیم
        $relatedProducts->each(function ($p) {
            $p->is_liked_by_user = Auth::check()
                ? $p->likes()->where('user_id', Auth::id())->exists()
                : false;
        });

        // میانگین امتیاز محصول
        $aveRating = $product->activeComments->avg('rating') ?? 0;

        return [
            'product' => $product,
            'variantsForJs' => $variantsForJs,
            'hasSellableVariant' => $hasSellableVariant,
            'approvedComments' => $approvedComments,
            'relatedProducts' => $relatedProducts,
            'aveRating' => $aveRating,
            'selectedVariantId' => $selectedVariantId
        ];
    }


    public function addComment($product, $data)
    {

        return Comment::create([
            'body' => $data['body'],
            'parent_id' => null,
            'author_id' => Auth::id(),
            'commentable_type' => Product::class,
            'commentable_id' => $product->id,
            'rating' => $data['rating'],
        ]);
    }
}
