<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'brand' => $this->brand,
            'category' => $this->whenLoaded('category', fn () => $this->category->name),
            'category_id' => $this->category_id,
            'description' => $this->description,
            'price' => (float) $this->price,
            'oldPrice' => $this->old_price !== null ? (float) $this->old_price : null,
            'rating' => (float) $this->rating,
            'reviews' => (int) $this->reviews,
            'image' => $this->image
    ? (str_starts_with($this->image, 'http') ? $this->image : asset('storage/'.$this->image))
    : null,
            'badge' => $this->badge,
            'inStock' => (bool) $this->in_stock,
            'featured' => (bool) $this->featured,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
