<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $result = $this->orders->place($request->validated());

        $response = [
            'message' => 'Order placed successfully',
            'order' => new OrderResource($result['order']),
            'payment' => $result['payment'],
        ];

        if ($result['payment'] !== null) {
            $response['payment'] = $result['payment'];
        }

        return response()->json($response, 201);
    }

    public function show(int $id)
    {
        return new OrderResource($this->orders->get($id));
    }
}
