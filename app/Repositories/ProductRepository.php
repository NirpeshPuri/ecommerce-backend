<?php

namespace App\Repositories;

use App\Http\Filters\ProductFilter;
use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class ProductRepository implements ProductRepositoryInterface
{
    public function all(array $filters = []): Collection
    {
        $request = new Request($filters);
        $query = Product::with('category');

        return (new ProductFilter($request))->apply($query)->get();
    }

    public function find(int $id): ?Product
    {
        return Product::with('category')->find($id);
    }

    public function create(array $data): Product
    {
        return Product::create($data)->load('category');
    }

    public function update(Product $product, array $data): Product
    {
        $product->update($data);

        return $product->fresh('category');
    }

    public function delete(Product $product): bool
    {
        return (bool) $product->delete();
    }

    public function featured(int $limit = 4): Collection
    {
        return Product::with('category')->where('featured', true)->take($limit)->get();
    }

    public function deals(int $limit = 4): Collection
    {
        return Product::with('category')->whereNotNull('old_price')->take($limit)->get();
    }

    public function brands(): array
    {
        return Product::query()->distinct()->orderBy('brand')->pluck('brand')->toArray();
    }

    public function count(): int
    {
        return Product::count();
    }

    public function paginate(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $request = new Request($filters);
        $query = Product::with('category');
        $query = (new ProductFilter($request))->apply($query);

        return $query->latest()->paginate($perPage);
    }
}
