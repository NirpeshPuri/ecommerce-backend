<?php

namespace App\Services;

use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;

class DashboardService
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private CategoryRepositoryInterface $categories,
        private OrderRepositoryInterface $orders,
    ) {}

    public function stats(): array
    {
        return [
            'products' => $this->products->count(),
            'categories' => $this->categories->count(),
            'orders' => $this->orders->count(),
            'revenue' => $this->orders->totalRevenue(),
            'recent_orders' => $this->orders->recent(5),
        ];
    }
}
