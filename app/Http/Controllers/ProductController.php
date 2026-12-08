<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('category');

        if ($request->filled('category') && $request->category !== 'All') {
            $query->whereHas('category', fn ($q) => $q->where('name', $request->category));
        }
        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }
        if ($request->filled('brand')) {
            $query->whereIn('brand', explode(',', $request->brand));
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        match ($request->get('sort', 'featured')) {
            'price-asc' => $query->orderBy('price'),
            'price-desc' => $query->orderByDesc('price'),
            'rating' => $query->orderByDesc('rating'),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('featured')->orderByDesc('id'),
        };

        return $query->get()->map(fn ($p) => $this->format($p));
    }

    public function featured()
    {
        return Product::where('featured', true)->take(4)->get()
            ->map(fn ($p) => $this->format($p));
    }

    public function deals()
    {
        return Product::whereNotNull('old_price')->take(4)->get()
            ->map(fn ($p) => $this->format($p));
    }

    public function brands()
    {
        return Product::distinct()->orderBy('brand')->pluck('brand');
    }

    public function show(Product $product)
    {
        return $this->format($product->load('category'));
    }

    private function format(Product $p)
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'brand' => $p->brand,
            'category' => $p->category->name ?? 'Other',
            'category_id' => $p->category_id,
            'description' => $p->description,
            'price' => $p->price,
            'oldPrice' => $p->old_price,
            'rating' => $p->rating,
            'reviews' => $p->reviews,
            'image' => $p->image,
            'badge' => $p->badge,
            'inStock' => $p->in_stock,
            'featured' => $p->featured,
        ];
    }
}
