<?php

namespace App\Http\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ProductFilter
{
    public function __construct(private Request $request) {}

    public function apply(Builder $query): Builder
    {
        return $query
            ->when($this->category(), fn ($q) => $q->whereHas(
                'category', fn ($c) => $c->where('name', $this->category())
            ))
            ->when($this->search(), function ($q) {
                $term = '%'.$this->search().'%';
                $q->where(function ($w) use ($term) {
                    $w->where('name', 'like', $term)
                        ->orWhere('brand', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->when($this->brands(), fn ($q) => $q->whereIn('brand', $this->brands()))
            ->when($this->maxPrice(), fn ($q) => $q->where('price', '<=', $this->maxPrice()))
            ->when($this->minPrice(), fn ($q) => $q->where('price', '>=', $this->minPrice()))
            ->when($this->featured(), fn ($q) => $q->where('featured', true))
            ->when($this->inStock(), fn ($q) => $q->where('in_stock', true))
            ->when($this->sort(), fn ($q) => $this->applySort($q));
    }

    private function category(): ?string
    {
        $c = $this->request->input('category');

        return $c && $c !== 'All' ? $c : null;
    }

    private function search(): ?string
    {
        $s = $this->request->input('search');

        return $s && trim($s) !== '' ? trim($s) : null;
    }

    private function brands(): array
    {
        $b = $this->request->input('brand');
        if (! $b) {
            return [];
        }

        return is_array($b) ? $b : explode(',', $b);
    }

    private function maxPrice(): ?float
    {
        $v = $this->request->input('max_price');

        return $v !== null && $v !== '' ? (float) $v : null;
    }

    private function minPrice(): ?float
    {
        $v = $this->request->input('min_price');

        return $v !== null && $v !== '' ? (float) $v : null;
    }

    private function featured(): bool
    {
        return $this->request->boolean('featured');
    }

    private function inStock(): bool
    {
        return $this->request->boolean('in_stock');
    }

    private function sort(): string
    {
        return $this->request->input('sort', 'featured');
    }

    private function applySort(Builder $query): void
    {
        match ($this->sort()) {
            'price-asc' => $query->orderBy('price'),
            'price-desc' => $query->orderByDesc('price'),
            'rating' => $query->orderByDesc('rating'),
            'name' => $query->orderBy('name'),
            'newest' => $query->orderByDesc('created_at'),
            default => $query->orderByDesc('featured')->orderByDesc('id'),
        };
    }
}
