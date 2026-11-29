<?php

namespace App\Providers;

use App\Support\ShoppingCart;
use App\Support\StorefrontCategories;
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
        View::composer('layouts.bookverse', function ($view): void {
            $view->with('cartCount', ShoppingCart::count(request()));
            if (! isset($view->getData()['categories'])) {
                $view->with('categories', StorefrontCategories::active());
            }
        });
    }
}
