<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request)
    {
        $paginated = $this->orders->paginate(
            (int) $request->input('per_page', 15),
            [
                'status' => $request->input('status'),
                'search' => $request->input('search'),
            ]
        );

        return OrderResource::collection($paginated)->additional([
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    public function show(Order $order)
    {
        return new OrderResource($this->orders->get($order->id));
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,processing,shipped,delivered,cancelled'],
        ]);

        $updated = $this->orders->updateStatus($order, $data['status']);

        return response()->json([
            'message' => 'Order status updated',
            'order' => new OrderResource($updated),
        ]);
    }
}
