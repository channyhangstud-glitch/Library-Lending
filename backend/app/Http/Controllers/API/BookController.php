<?php

namespace App\Http\Controllers\API;

use App\Exceptions\ConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Services\BookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BookController extends Controller
{
    private const RELATIONS = ['publisher', 'authors', 'categories'];

    public function __construct(private readonly BookService $books) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Book::class);

        $query = Book::query()
            ->with(self::RELATIONS)
            ->withCount(['copies', 'availableCopies'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = '%'.$request->string('search').'%';
                $query->where(fn ($query) => $query->where('title', 'like', $search)->orWhere('isbn', 'like', $search));
            })
            ->when($request->filled('publisher_id'), fn ($query) => $query->where('publisher_id', $request->integer('publisher_id')))
            ->when($request->filled('author_id'), fn ($query) => $query->whereHas('authors', fn ($query) => $query->whereKey($request->integer('author_id'))))
            ->when($request->filled('category_id'), fn ($query) => $query->whereHas('categories', fn ($query) => $query->whereKey($request->integer('category_id'))))
            ->when($request->has('available'), function ($query) use ($request): void {
                $request->boolean('available')
                    ? $query->available()
                    : $query->whereDoesntHave('availableCopies');
            })
            ->orderBy('title')
            ->orderBy('book_id');

        return BookResource::collection($query->paginate(min($request->integer('per_page', 15), 100)));
    }

    public function store(StoreBookRequest $request): JsonResponse
    {
        $book = $this->books->create($request->validated());

        return BookResource::make($book->load(self::RELATIONS)->loadCount(['copies', 'availableCopies']))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Book $book): BookResource
    {
        $this->authorize('view', $book);

        return BookResource::make($book->load(self::RELATIONS)->loadCount(['copies', 'availableCopies']));
    }

    public function update(UpdateBookRequest $request, Book $book): BookResource
    {
        $this->books->update($book, $request->validated());

        return BookResource::make($book->load(self::RELATIONS)->loadCount(['copies', 'availableCopies']));
    }

    public function destroy(Book $book): Response
    {
        $this->authorize('delete', $book);

        if ($book->copies()->whereHas('activeLoan')->exists()) {
            throw new ConflictException('Cannot delete a book with currently borrowed copies.');
        }

        if ($book->copies()->exists()) {
            throw new ConflictException('Cannot delete a book that still has copies.');
        }

        $this->books->delete($book);

        return response()->noContent();
    }
}
