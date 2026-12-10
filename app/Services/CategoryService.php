<?php

namespace App\Services;

use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class CategoryService
{
    public function __construct(private CategoryRepositoryInterface $categories) {}

    public function list(): Collection
    {
        return $this->categories->all();
    }

    public function get(int $id): Category
    {
        $category = $this->categories->find($id);
        abort_if(! $category, 404, 'Category not found');

        return $category;
    }

    public function create(array $data): Category
    {
        $data['slug'] = Str::slug($data['name']);

        return $this->categories->create($data);
    }

    public function update(Category $category, array $data): Category
    {
        if (isset($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        return $this->categories->update($category, $data);
    }

    public function delete(Category $category): bool
    {
        return $this->categories->delete($category);
    }
}
