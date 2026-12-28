<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Database\Seeder;

class LibraryDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $publisher = Publisher::firstOrCreate(
            ['name' => 'Penguin Classics'],
            ['address' => '80 Strand, London', 'email' => 'contact@penguin.example.com'],
        );

        $authors = [
            Author::firstOrCreate(['name' => 'George Orwell'], ['bio' => 'English novelist and journalist.']),
            Author::firstOrCreate(['name' => 'Jane Austen'], ['bio' => 'English novelist of manners.']),
        ];

        $categories = [
            Category::firstOrCreate(['name' => 'Fiction']),
            Category::firstOrCreate(['name' => 'Classics']),
        ];

        $books = [
            ['title' => 'Nineteen Eighty-Four', 'isbn' => '9780141036144', 'author' => $authors[0], 'category' => $categories[0]],
            ['title' => 'Pride and Prejudice', 'isbn' => '9780141439518', 'author' => $authors[1], 'category' => $categories[1]],
        ];

        $librarian = User::where('email', 'librarian@example.com')->first();
        $member = Member::first();
        $bookCopies = [];

        foreach ($books as $bookData) {
            $book = Book::firstOrCreate(
                ['isbn' => $bookData['isbn']],
                [
                    'title' => $bookData['title'],
                    'publisher_id' => $publisher->id,
                    'publication_year' => 1949,
                    'language' => 'en',
                    'pages' => 320,
                ],
            );

            $book->authors()->syncWithoutDetaching([$bookData['author']->id]);
            $book->categories()->syncWithoutDetaching([$bookData['category']->id]);

            $bookCopies[] = BookCopy::firstOrCreate(
                ['barcode' => 'BC-'.str_replace('-', '', substr($bookData['isbn'], -8))],
                ['book_id' => $book->id, 'status' => BookCopy::STATUS_AVAILABLE, 'location' => 'A1'],
            );
        }

        if ($member !== null && isset($bookCopies[0]) && $librarian !== null) {
            $loanCopy = $bookCopies[0];

            if ($loanCopy->status === BookCopy::STATUS_AVAILABLE) {
                Loan::create([
                    'member_id' => $member->id,
                    'book_copy_id' => $loanCopy->id,
                    'issued_by' => $librarian->id,
                    'borrowed_at' => now()->subDays(5),
                    'due_at' => now()->addDays(9),
                ]);

                $loanCopy->update(['status' => BookCopy::STATUS_BORROWED]);
            }
        }
    }
}
