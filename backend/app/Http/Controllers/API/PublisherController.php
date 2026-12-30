<?php

namespace App\Http\Controllers\API;

use App\Exceptions\ConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePublisherRequest;
use App\Http\Requests\UpdatePublisherRequest;
use App\Http\Resources\PublisherResource;
use App\Models\Publisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class PublisherController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Publisher::class);

        $query = Publisher::query()
            ->withCount('books')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $query->where('publisher_name', 'like', '%'.$request->string('search').'%');
            })
            ->orderBy('publisher_name')
            ->orderBy('publisher_id');

        return PublisherResource::collection($query->paginate(min($request->integer('per_page', 15), 100)));
    }

    public function store(StorePublisherRequest $request): JsonResponse
    {
        $publisher = Publisher::create($request->validated());

        return PublisherResource::make($publisher->loadCount('books'))->response()->setStatusCode(201);
    }

    public function show(Publisher $publisher): PublisherResource
    {
        $this->authorize('view', $publisher);

        return PublisherResource::make($publisher->loadCount('books'));
    }

    public function update(UpdatePublisherRequest $request, Publisher $publisher): PublisherResource
    {
        $publisher->update($request->validated());

        return PublisherResource::make($publisher->loadCount('books'));
    }

    public function destroy(Publisher $publisher): Response
    {
        $this->authorize('delete', $publisher);

        if ($publisher->books()->exists()) {
            throw new ConflictException('Cannot delete a publisher that still has books.');
        }

        $publisher->delete();

        return response()->noContent();
    }
}
