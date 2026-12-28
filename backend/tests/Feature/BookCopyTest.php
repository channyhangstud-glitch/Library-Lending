<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCopyTest extends TestCase
{
    use RefreshDatabase;

    public function test_librarian_can_create_copy_201(): void
    {
        $this->seedRoles();
        $book = Book::factory()->create();

        $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->postJson('/api/v1/book-copies', [
                'book_id' => $book->id,
                'barcode' => 'BC-12345678',
                'location' => 'A1',
            ])
            ->assertCreated()
            ->assertJsonPath('data.barcode', 'BC-12345678')
            ->assertJsonPath('data.status', BookCopy::STATUS_AVAILABLE);

        $this->assertDatabaseHas('book_copies', ['barcode' => 'BC-12345678', 'book_id' => $book->id]);
    }

    public function test_cannot_mark_copy_with_active_loan_as_available_409(): void
    {
        $this->seedRoles();
        $copy = BookCopy::factory()->borrowed()->create();
        Loan::factory()->create(['book_copy_id' => $copy->id]);

        $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->patchJson('/api/v1/book-copies/'.$copy->id, ['status' => BookCopy::STATUS_AVAILABLE])
            ->assertConflict()
            ->assertJsonPath('message', 'Cannot mark a copy with an active loan as available.');

        $this->assertDatabaseHas('book_copies', ['id' => $copy->id, 'status' => BookCopy::STATUS_BORROWED]);
    }

    public function test_cannot_delete_copy_with_active_loan_409(): void
    {
        $this->seedRoles();
        $copy = BookCopy::factory()->borrowed()->create();
        Loan::factory()->create(['book_copy_id' => $copy->id]);

        $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->deleteJson('/api/v1/book-copies/'.$copy->id)
            ->assertConflict();

        $this->assertModelExists($copy);
    }

    public function test_copies_index_filters_by_book_status_and_availability(): void
    {
        $this->seedRoles();
        $book = Book::factory()->create();
        $available = BookCopy::factory()->create(['book_id' => $book->id]);
        BookCopy::factory()->borrowed()->create(['book_id' => $book->id]);

        $this->withApiToken($this->userWithRoleSlug('member'))
            ->getJson('/api/v1/book-copies?book_id='.$book->id.'&available=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $available->id);
    }

    public function test_copy_status_must_be_valid_422(): void
    {
        $this->seedRoles();
        $copy = BookCopy::factory()->create();

        $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->patchJson('/api/v1/book-copies/'.$copy->id, ['status' => 'unknown'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }
}
