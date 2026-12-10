<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(private OrderRepositoryInterface $orders) {}

    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->orders->paginate($perPage, $filters);
    }

    public function get(int $id): Order
    {
        $order = $this->orders->find($id);
        abort_if(! $order, 404, 'Order not found');

        return $order;
    }

    public function place(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $order = $this->orders->create([
                'order_number' => 'VM-'.strtoupper(Str::random(8)),
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'shipping_address' => $data['shipping_address'],
                'total' => 0,
                'status' => 'pending',
            ]);

            $total = 0;
            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['id']);
                $total += $product->price * $item['qty'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $item['qty'],
                ]);
            }

            $order->update(['total' => $total]);

            return $order->load('items');
        });
    }

    public function updateStatus(Order $order, string $status): Order
    {
        return $this->orders->updateStatus($order, $status);
    }
}
