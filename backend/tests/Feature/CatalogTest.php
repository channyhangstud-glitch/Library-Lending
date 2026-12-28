<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Publisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_browse_and_filter_books(): void
    {
        $this->seedRoles();

        $author = Author::factory()->create();
        $category = Category::factory()->create();
        $publisher = Publisher::factory()->create();

        $availableBook = Book::factory()->create(['title' => 'Available Title', 'publisher_id' => $publisher->id]);
        $availableBook->authors()->attach($author);
        $availableBook->categories()->attach($category);
        BookCopy::factory()->create(['book_id' => $availableBook->id]);

        $borrowedBook = Book::factory()->create(['title' => 'Borrowed Title']);
        BookCopy::factory()->borrowed()->create(['book_id' => $borrowedBook->id]);

        $response = $this->withApiToken($this->userWithRoleSlug('member'))
            ->getJson('/api/v1/books?search=Available&author_id='.$author->id.'&category_id='.$category->id.'&publisher_id='.$publisher->id.'&available=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Available Title')
            ->assertJsonPath('data.0.total_copies', 1)
            ->assertJsonPath('data.0.available_copies', 1);
    }

    public function test_member_cannot_create_book_403(): void
    {
        $this->seedRoles();

        $this->withApiToken($this->userWithRoleSlug('member'))
            ->postJson('/api/v1/books', ['title' => 'Forbidden Book'])
            ->assertForbidden();
    }

    public function test_librarian_can_create_book_with_authors_and_categories_201(): void
    {
        $this->seedRoles();

        $author = Author::factory()->create();
        $category = Category::factory()->create();
        $publisher = Publisher::factory()->create();

        $response = $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->postJson('/api/v1/books', [
                'title' => 'The Library Guide',
                'isbn' => '9780123456789',
                'publisher_id' => $publisher->id,
                'publication_year' => 2024,
                'authors' => [$author->id],
                'categories' => [$category->id],
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'The Library Guide')
            ->assertJsonPath('data.authors.0.id', $author->id)
            ->assertJsonPath('data.categories.0.id', $category->id);

        $book = Book::where('isbn', '9780123456789')->firstOrFail();
        $this->assertDatabaseHas('book_authors', ['book_id' => $book->id, 'author_id' => $author->id]);
        $this->assertDatabaseHas('book_categories', ['book_id' => $book->id, 'category_id' => $category->id]);
    }

    public function test_store_book_rejects_invalid_payload_422(): void
    {
        $this->seedRoles();
        $existing = Book::factory()->create();

        $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->postJson('/api/v1/books', [
                'isbn' => $existing->isbn,
                'authors' => [99999],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'isbn', 'authors.0']);
    }

    public function test_librarian_can_update_and_delete_book(): void
    {
        $this->seedRoles();
        $book = Book::factory()->create(['title' => 'Old Title']);
        $author = Author::factory()->create();
        $librarian = $this->withApiToken($this->userWithRoleSlug('librarian'));

        $librarian->patchJson('/api/v1/books/'.$book->id, [
            'title' => 'New Title',
            'authors' => [$author->id],
        ])->assertOk()->assertJsonPath('data.title', 'New Title');

        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => 'New Title']);
        $this->assertDatabaseHas('book_authors', ['book_id' => $book->id, 'author_id' => $author->id]);

        $librarian->deleteJson('/api/v1/books/'.$book->id)->assertNoContent();
        $this->assertModelMissing($book);
    }

    public function test_cannot_delete_book_with_borrowed_copy_409(): void
    {
        $this->seedRoles();
        $book = Book::factory()->create();
        $copy = BookCopy::factory()->borrowed()->create(['book_id' => $book->id]);
        Loan::factory()->create(['book_copy_id' => $copy->id]);

        $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->deleteJson('/api/v1/books/'.$book->id)
            ->assertConflict()
            ->assertJsonPath('message', 'Cannot delete a book with currently borrowed copies.');

        $this->assertModelExists($book);
    }

    public function test_books_index_can_filter_unavailable_books(): void
    {
        $this->seedRoles();
        $available = Book::factory()->create(['title' => 'Available Book']);
        $unavailable = Book::factory()->create(['title' => 'Unavailable Book']);
        BookCopy::factory()->create(['book_id' => $available->id]);
        BookCopy::factory()->borrowed()->create(['book_id' => $unavailable->id]);

        $this->withApiToken($this->userWithRoleSlug('member'))
            ->getJson('/api/v1/books?available=0')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Unavailable Book');
    }

    public function test_librarian_can_manage_authors_categories_and_publishers(): void
    {
        $this->seedRoles();
        $librarian = $this->withApiToken($this->userWithRoleSlug('librarian'));

        $librarian->postJson('/api/v1/authors', ['name' => 'New Author'])
            ->assertCreated()->assertJsonPath('data.name', 'New Author');

        $librarian->postJson('/api/v1/categories', ['name' => 'New Category'])
            ->assertCreated()->assertJsonPath('data.name', 'New Category');

        $publisher = Publisher::factory()->create();
        $librarian->patchJson('/api/v1/publishers/'.$publisher->id, ['name' => 'Renamed Publisher'])
            ->assertOk()->assertJsonPath('data.name', 'Renamed Publisher');

        $this->assertDatabaseHas('publishers', ['id' => $publisher->id, 'name' => 'Renamed Publisher']);
    }
}
