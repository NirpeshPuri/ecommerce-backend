<?php

namespace App\Http\Controllers;

use App\Http\Resources\CategoryResource;
use App\Services\CategoryService;

class CategoryController extends Controller
{
    public function __construct(private CategoryService $categories) {}

    public function index()
    {
        return CategoryResource::collection($this->categories->list());
    }

    public function show(int $id)
    {
        return new CategoryResource($this->categories->get($id));
    }
}
