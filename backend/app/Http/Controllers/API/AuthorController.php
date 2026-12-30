<?php

namespace App\Http\Controllers\API;

use App\Exceptions\ConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAuthorRequest;
use App\Http\Requests\UpdateAuthorRequest;
use App\Http\Resources\AuthorResource;
use App\Models\Author;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AuthorController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Author::class);

        $query = Author::query()
            ->withCount('books')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $query->where('full_name', 'like', '%'.$request->string('search').'%');
            })
            ->orderBy('full_name')
            ->orderBy('author_id');

        return AuthorResource::collection($query->paginate(min($request->integer('per_page', 15), 100)));
    }

    public function store(StoreAuthorRequest $request): JsonResponse
    {
        $author = Author::create($request->validated());

        return AuthorResource::make($author->loadCount('books'))->response()->setStatusCode(201);
    }

    public function show(Author $author): AuthorResource
    {
        $this->authorize('view', $author);

        return AuthorResource::make($author->loadCount('books'));
    }

    public function update(UpdateAuthorRequest $request, Author $author): AuthorResource
    {
        $author->update($request->validated());

        return AuthorResource::make($author->loadCount('books'));
    }

    public function destroy(Author $author): Response
    {
        $this->authorize('delete', $author);

        if ($author->books()->exists()) {
            throw new ConflictException('Cannot delete an author that still has books.');
        }

        $author->delete();

        return response()->noContent();
    }
}
