<?php

namespace App\Repositories\Contracts;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ProductRepositoryInterface
{
    public function all(array $filters = []): Collection;

    public function find(int $id): ?Product;

    public function create(array $data): Product;

    public function update(Product $product, array $data): Product;

    public function delete(Product $product): bool;

    public function featured(int $limit = 4): Collection;

    public function deals(int $limit = 4): Collection;

    public function brands(): array;

    public function count(): int;

    public function paginate(array $filters = [], int $perPage = 12): LengthAwarePaginator;
}
