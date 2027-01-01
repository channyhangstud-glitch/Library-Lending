<?php

namespace App\Http\Controllers\API;

use App\Exceptions\ConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CategoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Category::class);

        $query = Category::query()
            ->withCount('books')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $query->where('category_name', 'like', '%'.$request->string('search').'%');
            })
            ->orderBy('category_name')
            ->orderBy('category_id');

        return CategoryResource::collection($query->paginate(min($request->integer('per_page', 15), 100)));
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return CategoryResource::make($category->loadCount('books'))->response()->setStatusCode(201);
    }

    public function show(Category $category): CategoryResource
    {
        $this->authorize('view', $category);

        return CategoryResource::make($category->loadCount('books'));
    }

    public function update(UpdateCategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->validated());

        return CategoryResource::make($category->loadCount('books'));
    }

    public function destroy(Category $category): Response
    {
        $this->authorize('delete', $category);

        if ($category->books()->exists()) {
            throw new ConflictException('Cannot delete a category that still has books.');
        }

        $category->delete();

        return response()->noContent();
    }
}
