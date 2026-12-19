<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Content\Banner;
use App\Models\Content\Post;
use App\Models\Market\HomeBox;
use App\Models\Market\Product;
use App\Support\CacheKeys;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function home()
    {
        $banners = Cache::rememberForever(CacheKeys::BANNERS, function () {
            return Banner::where('status', 1)->get();
        });

        $boxes = Cache::rememberForever(CacheKeys::HOME_BOXES, function () {
            return HomeBox::where('status', 1)->with(['category'])->get()->keyBy('position');
        });

        $productRelations = [
            'variants' => function ($q) {
                $q->whereHas('warehouseVariants', function ($sub) {
                    $sub->whereColumn('stock', '>', 'reserved');
                });
            },
            'variants.warehouseVariants',
            'variants.activeAmazingSale',
            'variants.orderItems',
        ];

        $amazingProducts = Cache::remember(CacheKeys::AMAZING_SALE_PRODUCTS, 600, function () use ($productRelations) {
            return Product::where('status', 'published')->where('published_at', '<=', now())
                ->whereHas('variants', function ($q) {
                    // Only variants that HAVE active amazing sales AND have stock
                    $q->whereHas('activeAmazingSale')
                        ->whereHas('warehouseVariants', function ($q) {
                            $q->whereColumn('stock', '>', 'reserved');
                        });
                })
                ->with($productRelations)
                ->withExists(['likes as is_liked_by_user' => function ($q) {
                    $q->where('user_id', Auth::id() ?? 0);
                }])
                ->get()
                ->sortByDesc(function ($product) {
                    return $product->variants->pluck('activeAmazingSale.percentage')->filter()->max() ?? 0;
                })->take(8);
        });


        // top sellers products
        $topProducts = Cache::remember(CacheKeys::TOP_PRODUCTS, 600, function () use ($amazingProducts, $productRelations) {
            return Product::where('status', 'published')->where('published_at', '<=', now())
                ->whereNotIn('id', $amazingProducts->pluck('id'))->bestSellers(30)
                ->whereHas('variants.warehouseVariants', function ($q) {
                    $q->whereColumn('stock', '>', 'reserved');
                })
                ->with($productRelations)
                ->withExists(['likes as is_liked_by_user' => function ($q) {
                    $q->where('user_id', Auth::id() ?? 0);
                }])
                ->take(8)
                ->get();
        });


        $excludeIds = $amazingProducts->pluck('id')->merge($topProducts->pluck('id'))->unique();


        // new products
        $latestProducts = Cache::remember(CacheKeys::LATEST_PRODUCTS, 600, function () use ($excludeIds, $productRelations) {
            return Product::where('status', 'published')->where('published_at', '<=', now())
                ->whereNotIn('id', $excludeIds)
                ->whereHas('variants.warehouseVariants', function ($q) {
                    $q->whereColumn('stock', '>', 'reserved');
                })
                ->with($productRelations)
                ->withExists(['likes as is_liked_by_user' => function ($q) {
                    $q->where('user_id', Auth::id() ?? 0);
                }])
                ->orderBy('published_at', 'desc')
                ->take(8)
                ->get();
        });


        $blogs = Cache::rememberForever(CacheKeys::POSTS,  function () {
            return Post::where('status', 1)->where('published_at', '<=', now())->with(['user'])->orderBy('published_at', 'desc')->take(3)->get();
        });


        return view('customer.home', compact('banners', 'boxes', 'amazingProducts', 'blogs', 'topProducts', 'latestProducts'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
