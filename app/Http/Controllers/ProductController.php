<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Services\ProductService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function index(Request $request)
    {
        return ProductResource::collection(
            $this->products->list($request->all())
        );
    }

    public function featured()
    {
        return ProductResource::collection($this->products->featured());
    }

    public function deals()
    {
        return ProductResource::collection($this->products->deals());
    }

    public function brands()
    {
        return response()->json($this->products->brands());
    }

    public function show(int $id)
    {
        return new ProductResource($this->products->get($id));
    }
}
