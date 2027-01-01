<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCopyTest extends TestCase
{
    use RefreshDatabase;

    public function test_librarian_can_create_copy_201(): void
    {
        $this->seedRoles();
        $book = Book::factory()->create();

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->postJson('/api/v1/book-copies', [
                'book_id' => $book->book_id,
                'barcode' => 'BC-12345678',
                'shelf_location' => 'A1',
            ])
            ->assertCreated()
            ->assertJsonPath('data.barcode', 'BC-12345678')
            ->assertJsonPath('data.status', BookCopy::STATUS_AVAILABLE);

        $this->assertDatabaseHas('book_copies', ['barcode' => 'BC-12345678', 'book_id' => $book->book_id]);
    }

    public function test_cannot_mark_copy_with_active_loan_as_available_409(): void
    {
        $this->seedRoles();
        $copy = BookCopy::factory()->borrowed()->create();
        Loan::factory()->create(['copy_id' => $copy->copy_id]);

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->patchJson('/api/v1/book-copies/'.$copy->copy_id, ['status' => BookCopy::STATUS_AVAILABLE])
            ->assertConflict()
            ->assertJsonPath('message', 'Cannot mark a copy with an active loan as available.');

        $this->assertDatabaseHas('book_copies', ['copy_id' => $copy->copy_id, 'status' => BookCopy::STATUS_BORROWED]);
    }

    public function test_cannot_delete_copy_with_active_loan_409(): void
    {
        $this->seedRoles();
        $copy = BookCopy::factory()->borrowed()->create();
        Loan::factory()->create(['copy_id' => $copy->copy_id]);

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->deleteJson('/api/v1/book-copies/'.$copy->copy_id)
            ->assertConflict();

        $this->assertModelExists($copy);
    }

    public function test_copies_index_filters_by_book_status_and_availability(): void
    {
        $this->seedRoles();
        $book = Book::factory()->create();
        $available = BookCopy::factory()->create(['book_id' => $book->book_id]);
        BookCopy::factory()->borrowed()->create(['book_id' => $book->book_id]);

        $this->withApiToken($this->userWithRole(Role::MEMBER))
            ->getJson('/api/v1/book-copies?book_id='.$book->book_id.'&available=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $available->copy_id);
    }

    public function test_copy_status_must_be_valid_422(): void
    {
        $this->seedRoles();
        $copy = BookCopy::factory()->create();

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->patchJson('/api/v1/book-copies/'.$copy->copy_id, ['status' => 'unknown'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_cannot_delete_copy_with_loan_history_409(): void
    {
        $this->seedRoles();
        $copy = BookCopy::factory()->create();
        Loan::factory()->returned()->create(['copy_id' => $copy->copy_id]);

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->deleteJson('/api/v1/book-copies/'.$copy->copy_id)
            ->assertConflict()
            ->assertJsonPath('message', 'Cannot delete a copy that has a loan history.');

        $this->assertModelExists($copy);
    }
}
