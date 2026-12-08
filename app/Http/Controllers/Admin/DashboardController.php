<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'productCount' => Product::count(),
            'orderCount' => Order::count(),
            'categoryCount' => Category::count(),
            'revenue' => Order::where('status', '!=', 'cancelled')->sum('total'),
            'recentOrders' => Order::latest()->take(5)->get(),
            'lowStock' => Product::where('in_stock', false)->take(5)->get(),
        ]);
    }
}
