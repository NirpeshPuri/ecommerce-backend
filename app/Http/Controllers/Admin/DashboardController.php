<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard) {}

    public function index(): JsonResponse
    {
        $stats = $this->dashboard->stats();

        return response()->json([
            'products' => $stats['products'],
            'categories' => $stats['categories'],
            'orders' => $stats['orders'],
            'revenue' => $stats['revenue'],
            'recent_orders' => OrderResource::collection($stats['recent_orders']),
        ]);
    }
}
