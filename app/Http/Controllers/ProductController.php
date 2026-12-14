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
        $paginated = $this->products->paginate(
            $request->all(),
            (int) $request->input('per_page', 12)
        );

        return ProductResource::collection($paginated)->additional([
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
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
