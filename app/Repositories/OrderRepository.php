<?php

namespace App\Repositories;

use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class OrderRepository implements OrderRepositoryInterface
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return Order::query()
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['search'] ?? null, function ($q, $s) {
                $q->where(function ($w) use ($s) {
                    $w->where('order_number', 'like', "%$s%")
                        ->orWhere('customer_name', 'like', "%$s%")
                        ->orWhere('customer_email', 'like', "%$s%");
                });
            })
            ->latest()
            ->paginate($perPage);
    }

    public function find(int $id): ?Order
    {
        return Order::with('items')->find($id);
    }

    public function create(array $data): Order
    {
        return Order::create($data);
    }

    public function updateStatus(Order $order, string $status): Order
    {
        $order->update(['status' => $status]);

        return $order->fresh('items');
    }

    public function recent(int $limit = 5): Collection
    {
        return Order::latest()->take($limit)->get();
    }

    public function count(): int
    {
        return Order::count();
    }

    public function totalRevenue(): float
    {
        return (float) Order::where('status', '!=', 'cancelled')->sum('total');
    }
}
