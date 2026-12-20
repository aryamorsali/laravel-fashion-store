<?php

namespace App\Providers;

use App\Models\Content\About;
use App\Models\Content\Banner;
use App\Models\Content\FAQ;
use App\Models\Content\Post;
use App\Models\Content\PostCategory;
use App\Models\Content\Tag;
use App\Models\Market\AmazingSale;
use App\Models\Market\Brand;
use App\Models\Market\CartItem;
use App\Models\Market\HomeBox;
use App\Models\Market\Product;
use App\Models\Market\ProductCategory;
use App\Models\Market\ProductColor;
use App\Models\Market\ProductSize;
use App\Models\Market\ProductVariant;
use App\Models\Market\WarehouseVariant;
use App\Models\Setting\Setting;
use App\Models\User;
use App\Models\User\Permission;
use App\Observers\AboutObserver;
use App\Observers\AmazingSaleObserver;
use App\Observers\BannerObserver;
use App\Observers\BrandObserver;
use App\Observers\ColorObserver;
use App\Observers\FaqObserver;
use App\Observers\HomeBoxObserver;
use App\Observers\PostCategoryObserver;
use App\Observers\PostObserver;
use App\Observers\ProductCategoryObserver;
use App\Observers\ProductColorObserver;
use App\Observers\ProductObserver;
use App\Observers\ProductSizeObserver;
use App\Observers\ProductVariantObserver;
use App\Observers\SettingObserver;
use App\Observers\TagObserver;
use App\Observers\WarehouseVariantObserver;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Schema;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login-register-limiter', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('login-confirm-limiter', function (Request $request) {
            return Limit::perMinute(4)->by($request->ip());
        });

        RateLimiter::for('login-resend-otp-limiter', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip());
        });

        RateLimiter::for('add-comment', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('cart', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('coupon', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('address', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('payment', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('like', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('payment-callback', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        RateLimiter::for('contactMessage', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip());
        });

        // dashboard notifications
        Gate::define('view-notifications', function (User $user) {
            return $user->hasPermissionTo('manage-orders') || $user->hasPermissionTo('manage-payments')
                || $user->hasPermissionTo('manage-tickets') || $user->hasPermissionTo('view-inventory') || $user->is_owner;
        });

        if (!app()->runningInConsole()) {
            // برای هدر این مقادیر ارسال میشود
            view()->composer('customer.layouts.header', function ($view) {
                if (Auth::check()) {
                    $view->with('cartItems', CartItem::where('user_id', Auth::id())->with([
                        'productVariant',
                        'productVariant.product',
                        'productVariant.activeAmazingSale',
                    ])->get());
                }
            });

            view()->composer('admin.layouts.header', function ($view) {
                $view->with(
                    'notifications',
                    Auth::user()->notifications()->whereNull('read_at')->take(8)->get()
                );
            });

            if (Schema::hasTable('permissions')) {
                $permissions = Permission::all()->pluck('name');

                foreach ($permissions as $permission) {
                    Gate::define($permission, function (User $user) use ($permission) {
                        return $user->hasPermissionTo($permission) || $user->is_owner;
                    });
                }
            }


            // این متغیرها فقط و فقط به فایل layouts.app و فایل‌های داخل پوشه customer فرستاده می‌شوند
            View::composer(['customer.layouts.app', 'customer.content', 'customer.content.contact'], function ($view) {

                /// rememberForever
                $settings = Cache::rememberForever(CacheKeys::SETTINGS,  function () {

                    // array
                    return Setting::where('status', 1)->pluck('value', 'key')->toArray();
                });

                $categories = Cache::rememberForever(CacheKeys::PRODUCT_CATEGORIES,  function () {
                    return ProductCategory::where('parent_id', null)->where('status', 1)->get();
                });

                $view->with([
                    'settings' => $settings,
                    'categories' => $categories,
                ]);
            });


            //  Observers
            Setting::observe(SettingObserver::class);
            ProductCategory::observe(ProductCategoryObserver::class);
            Product::observe(ProductObserver::class);
            ProductVariant::observe(ProductVariantObserver::class);
            Brand::observe(BrandObserver::class);
            Tag::observe(TagObserver::class);
            ProductColor::observe(ProductColorObserver::class);
            ProductSize::observe(ProductSizeObserver::class);
            Post::observe(PostObserver::class);
            PostCategory::observe(PostCategoryObserver::class);
            About::observe(AboutObserver::class);
            FAQ::observe(FaqObserver::class);
            Banner::observe(BannerObserver::class);
            HomeBox::observe(HomeBoxObserver::class);
            AmazingSale::observe(AmazingSaleObserver::class);
            WarehouseVariant::observe(WarehouseVariantObserver::class);
        }
    }
}
