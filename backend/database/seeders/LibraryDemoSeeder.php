<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Publisher;
use App\Models\Role;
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
            ['publisher_name' => 'Penguin Classics'],
            ['address' => '80 Strand, London'],
        );

        $authors = [
            Author::firstOrCreate(['full_name' => 'George Orwell'], ['biography' => 'English novelist and journalist.']),
            Author::firstOrCreate(['full_name' => 'Jane Austen'], ['biography' => 'English novelist of manners.']),
        ];

        $categories = [
            Category::firstOrCreate(['category_name' => 'Fiction']),
            Category::firstOrCreate(['category_name' => 'Classics']),
        ];

        $books = [
            ['title' => 'Nineteen Eighty-Four', 'isbn' => '9780141036144', 'year' => 1949, 'author' => $authors[0], 'category' => $categories[0]],
            ['title' => 'Pride and Prejudice', 'isbn' => '9780141439518', 'year' => 1813, 'author' => $authors[1], 'category' => $categories[1]],
        ];

        $librarian = User::firstOrCreate(
            ['email' => 'librarian@example.com'],
            ['username' => 'librarian', 'password_hash' => config('app.seed_password'), 'role_id' => Role::where('role_name', Role::LIBRARIAN)->value('role_id')],
        );
        $memberUser = User::firstOrCreate(
            ['email' => 'member@example.com'],
            ['username' => 'jane.member', 'password_hash' => config('app.seed_password'), 'role_id' => Role::where('role_name', Role::MEMBER)->value('role_id')],
        );
        $member = Member::firstOrCreate(
            ['user_id' => $memberUser->user_id],
            ['full_name' => 'Jane Member', 'email' => $memberUser->email],
        );
        $bookCopies = [];

        foreach ($books as $bookData) {
            $book = Book::firstOrCreate(
                ['isbn' => $bookData['isbn']],
                [
                    'title' => $bookData['title'],
                    'publisher_id' => $publisher->publisher_id,
                    'publication_year' => $bookData['year'],
                ],
            );

            $book->authors()->syncWithoutDetaching([$bookData['author']->author_id]);
            $book->categories()->syncWithoutDetaching([$bookData['category']->category_id]);

            $bookCopies[] = BookCopy::firstOrCreate(
                ['barcode' => 'BC-'.str_replace('-', '', substr($bookData['isbn'], -8))],
                ['book_id' => $book->book_id, 'status' => BookCopy::STATUS_AVAILABLE, 'shelf_location' => 'A1'],
            );
        }

        $loanCopy = $bookCopies[0];

        if ($loanCopy->status === BookCopy::STATUS_AVAILABLE) {
            Loan::create([
                'copy_id' => $loanCopy->copy_id,
                'member_id' => $member->member_id,
                'processed_by_user_id' => $librarian->user_id,
                'issue_date' => today()->subDays(5),
                'due_date' => today()->addDays(9),
                'loan_status' => Loan::STATUS_BORROWED,
            ]);

            $loanCopy->update(['status' => BookCopy::STATUS_BORROWED]);
        }
    }
}
