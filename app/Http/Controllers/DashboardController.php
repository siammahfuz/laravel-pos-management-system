<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard)
    {
    }

    public function index(): View
    {
        return view('dashboard.index', [
            'stats' => $this->dashboard->stats(),
            'recentSales' => $this->dashboard->recentSales(),
            'recentPurchases' => $this->dashboard->recentPurchases(),
            'topProducts' => $this->dashboard->topProducts(),
            'monthly' => $this->dashboard->monthlySales(),
            'yearly' => $this->dashboard->yearlyRevenue(),
            'paymentStats' => $this->dashboard->paymentMethodStats(),
            'categoryStats' => $this->dashboard->salesCategoryStats(),
        ]);
    }
}
