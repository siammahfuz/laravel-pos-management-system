<?php

namespace App\Providers;

use App\Models\CashRegister;
use App\Models\Product;
use App\Models\WarehouseStock;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Keep index key lengths compatible with older MySQL/MariaDB WAMP setups.
        Schema::defaultStringLength(191);

        Paginator::useBootstrapFive();

        // Super Admin bypasses every permission check.
        Gate::before(function ($user) {
            return $user->hasRole('Super Admin') ? true : null;
        });

        View::composer('layouts.app', function ($view) {
            $lowStock = 0;
            $openRegister = null;

            try {
                $stock = WarehouseStock::query()
                    ->selectRaw('product_id, SUM(quantity) as total_quantity')
                    ->groupBy('product_id');

                $lowStock = Product::query()
                    ->leftJoinSub($stock, 'stock', fn ($join) => $join->on('stock.product_id', '=', 'products.id'))
                    ->whereRaw('COALESCE(stock.total_quantity, 0) <= products.min_stock')
                    ->count();

                $openRegister = CashRegister::where('user_id', auth()->id())
                    ->where('status', 'open')
                    ->first();
            } catch (\Throwable $e) {
                // Database may not be installed yet.
            }

            $view->with(compact('lowStock', 'openRegister'));
        });
    }
}
