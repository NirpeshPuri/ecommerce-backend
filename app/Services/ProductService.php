<?php

namespace App\Services;

use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class ProductService
{
    public function __construct(private ProductRepositoryInterface $products) {}

    public function list(array $filters): Collection
    {
        return $this->products->all($filters);
    }

    public function get(int $id): Product
    {
        $product = $this->products->find($id);
        abort_if(! $product, 404, 'Product not found');

        return $product;
    }

    public function paginate(array $filters, int $perPage = 12)
    {
        return $this->products->paginate($filters, $perPage);
    }

    public function featured(int $limit = 4): Collection
    {
        return $this->products->featured($limit);
    }

    public function deals(int $limit = 4): Collection
    {
        return $this->products->deals($limit);
    }

    public function brands(): array
    {
        return $this->products->brands();
    }

    public function create(array $data): Product
    {
        $data = $this->handleImage($data);
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']).'-'.Str::random(5);
        unset($data['image_file']);

        return $this->products->create($data);
    }

    public function update(Product $product, array $data): Product
    {
        $data = $this->handleImage($data);
        unset($data['image_file']);

        return $this->products->update($product, $data);
    }

    private function handleImage(array $data): array
    {
        if (! empty($data['image_file'])) {
            $file = $data['image_file'];
            $name = Str::uuid().'.'.$file->getClientOriginalExtension();
            $path = $file->storeAs('products', $name, 'public');
            $data['image'] = $path;
        }

        return $data;
    }

    public function delete(Product $product): bool
    {
        return $this->products->delete($product);
    }
}
