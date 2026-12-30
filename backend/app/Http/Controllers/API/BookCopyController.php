<?php

namespace App\Http\Controllers\API;

use App\Exceptions\ConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookCopyRequest;
use App\Http\Requests\UpdateBookCopyRequest;
use App\Http\Resources\BookCopyResource;
use App\Models\BookCopy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BookCopyController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', BookCopy::class);

        $query = BookCopy::query()
            ->with('book')
            ->when($request->filled('book_id'), fn ($query) => $query->where('book_id', $request->integer('book_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->has('available'), fn ($query) => $request->boolean('available')
                ? $query->available()
                : $query->where('status', '!=', BookCopy::STATUS_AVAILABLE))
            ->orderBy('barcode')
            ->orderBy('copy_id');

        return BookCopyResource::collection($query->paginate(min($request->integer('per_page', 15), 100)));
    }

    public function store(StoreBookCopyRequest $request): JsonResponse
    {
        $copy = BookCopy::create($request->validated());

        return BookCopyResource::make($copy->load('book'))->response()->setStatusCode(201);
    }

    public function show(BookCopy $bookCopy): BookCopyResource
    {
        $this->authorize('view', $bookCopy);

        return BookCopyResource::make($bookCopy->load(['book', 'activeLoan']));
    }

    public function update(UpdateBookCopyRequest $request, BookCopy $bookCopy): BookCopyResource
    {
        $data = $request->validated();

        if (($data['status'] ?? null) === BookCopy::STATUS_AVAILABLE && $bookCopy->activeLoan()->exists()) {
            throw new ConflictException('Cannot mark a copy with an active loan as available.');
        }

        $bookCopy->update($data);

        return BookCopyResource::make($bookCopy->load(['book', 'activeLoan']));
    }

    public function destroy(BookCopy $bookCopy): Response
    {
        $this->authorize('delete', $bookCopy);

        if ($bookCopy->activeLoan()->exists()) {
            throw new ConflictException('Cannot delete a copy with an active loan.');
        }

        if ($bookCopy->loans()->exists()) {
            throw new ConflictException('Cannot delete a copy that has a loan history.');
        }

        $bookCopy->delete();

        return response()->noContent();
    }
}
