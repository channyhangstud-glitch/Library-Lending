<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class BookService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Book
    {
        $book = Book::create(Arr::except($data, ['authors', 'categories']));

        $this->syncRelations($book, $data);

        return $book;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Book $book, array $data): Book
    {
        $book->update(Arr::except($data, ['authors', 'categories']));

        $this->syncRelations($book, $data);

        return $book;
    }

    public function delete(Book $book): void
    {
        DB::transaction(function () use ($book): void {
            $book->authors()->detach();
            $book->categories()->detach();
            $book->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncRelations(Book $book, array $data): void
    {
        if (array_key_exists('authors', $data)) {
            $book->authors()->sync($data['authors']);
        }

        if (array_key_exists('categories', $data)) {
            $book->categories()->sync($data['categories']);
        }
    }
}
