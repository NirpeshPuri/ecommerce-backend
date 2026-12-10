<?php

namespace App\Repositories\Contracts;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface OrderRepositoryInterface
{
    public function paginate(int $perPage = 12, array $filters = []): LengthAwarePaginator;

    public function find(int $id): ?Order;

    public function create(array $data): Order;

    public function updateStatus(Order $order, string $status): Order;

    public function recent(int $limit = 5): Collection;

    public function count(): int;

    public function totalRevenue(): float;
}
