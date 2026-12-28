<?php

namespace Tests\Feature;

use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanTest extends TestCase
{
    use RefreshDatabase;

    public function test_librarian_can_borrow_available_copy_201(): void
    {
        $this->seedRoles();
        $member = Member::factory()->create();
        $copy = BookCopy::factory()->create();
        $librarian = $this->userWithRoleSlug('librarian');

        $response = $this->withApiToken($librarian)->postJson('/api/v1/loans', [
            'member_id' => $member->id,
            'book_copy_id' => $copy->id,
            'due_at' => now()->addDays(14)->toDateTimeString(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.member_id', $member->id)
            ->assertJsonPath('data.issued_by', $librarian->id)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.is_overdue', false);

        $this->assertDatabaseHas('loans', [
            'member_id' => $member->id,
            'book_copy_id' => $copy->id,
            'returned_at' => null,
        ]);
        $this->assertDatabaseHas('book_copies', ['id' => $copy->id, 'status' => BookCopy::STATUS_BORROWED]);
    }

    public function test_borrowing_unavailable_copy_returns_409(): void
    {
        $this->seedRoles();
        $member = Member::factory()->create();
        $copy = BookCopy::factory()->borrowed()->create();
        Loan::factory()->create(['book_copy_id' => $copy->id]);

        $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->postJson('/api/v1/loans', [
                'member_id' => $member->id,
                'book_copy_id' => $copy->id,
                'due_at' => now()->addDays(14)->toDateTimeString(),
            ])
            ->assertConflict()
            ->assertJsonPath('message', 'The book copy is not available for borrowing.');

        $this->assertDatabaseCount('loans', 1);
    }

    public function test_borrowing_for_inactive_member_returns_409(): void
    {
        $this->seedRoles();
        $member = Member::factory()->inactive()->create();
        $copy = BookCopy::factory()->create();

        $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->postJson('/api/v1/loans', [
                'member_id' => $member->id,
                'book_copy_id' => $copy->id,
                'due_at' => now()->addDays(14)->toDateTimeString(),
            ])
            ->assertConflict()
            ->assertJsonPath('message', 'The member account is inactive.');

        $this->assertDatabaseCount('loans', 0);
        $this->assertDatabaseHas('book_copies', ['id' => $copy->id, 'status' => BookCopy::STATUS_AVAILABLE]);
    }

    public function test_due_at_must_be_after_borrowed_at_422(): void
    {
        $this->seedRoles();
        $member = Member::factory()->create();
        $copy = BookCopy::factory()->create();

        $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->postJson('/api/v1/loans', [
                'member_id' => $member->id,
                'book_copy_id' => $copy->id,
                'borrowed_at' => now()->toDateTimeString(),
                'due_at' => now()->subDay()->toDateTimeString(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['due_at']);
    }

    public function test_returning_loan_marks_copy_available_and_sets_returned_at(): void
    {
        $this->seedRoles();
        $copy = BookCopy::factory()->borrowed()->create();
        $loan = Loan::factory()->create(['book_copy_id' => $copy->id]);

        $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->postJson('/api/v1/loans/'.$loan->id.'/return')
            ->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.book_copy.status', BookCopy::STATUS_AVAILABLE);

        $this->assertNotNull($loan->fresh()->returned_at);
        $this->assertDatabaseHas('book_copies', ['id' => $copy->id, 'status' => BookCopy::STATUS_AVAILABLE]);
    }

    public function test_returning_already_returned_loan_returns_409(): void
    {
        $this->seedRoles();
        $loan = Loan::factory()->returned()->create();

        $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->postJson('/api/v1/loans/'.$loan->id.'/return')
            ->assertConflict()
            ->assertJsonPath('message', 'The loan has already been returned.');
    }

    public function test_renew_extends_due_date_and_increments_counter(): void
    {
        $this->seedRoles();
        $dueAt = now()->addDays(3)->startOfSecond();
        $loan = Loan::factory()->create(['due_at' => $dueAt]);

        $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->postJson('/api/v1/loans/'.$loan->id.'/renew', ['days' => 10])
            ->assertOk()
            ->assertJsonPath('data.renewed_count', 1);

        $this->assertSame($dueAt->copy()->addDays(10)->toDateTimeString(), $loan->fresh()->due_at->toDateTimeString());
    }

    public function test_loans_index_filters_by_status_and_member(): void
    {
        $this->seedRoles();
        $member = Member::factory()->create();
        $active = Loan::factory()->create(['member_id' => $member->id]);
        Loan::factory()->overdue()->create();
        Loan::factory()->returned()->create();

        $librarian = $this->withApiToken($this->userWithRoleSlug('librarian'));

        $librarian->getJson('/api/v1/loans?status=active&member_id='.$member->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id);

        $librarian->getJson('/api/v1/loans?status=overdue')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_overdue', true);

        $librarian->getJson('/api/v1/loans?status=returned')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_active', false);
    }

    public function test_renewing_overdue_loan_extends_from_today(): void
    {
        $this->seedRoles();
        $loan = Loan::factory()->overdue()->create();

        $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->postJson('/api/v1/loans/'.$loan->id.'/renew', ['days' => 7])
            ->assertOk()
            ->assertJsonPath('data.is_overdue', false)
            ->assertJsonPath('data.renewed_count', 1);

        $this->assertTrue($loan->fresh()->due_at->isSameDay(now()->addDays(7)));
    }

    public function test_member_cannot_access_loans_403(): void
    {
        $this->seedRoles();
        $loan = Loan::factory()->create();

        $this->withApiToken($this->userWithRoleSlug('member'))
            ->getJson('/api/v1/loans')
            ->assertForbidden();

        $this->withApiToken($this->userWithRoleSlug('member'))
            ->getJson('/api/v1/loans/'.$loan->id)
            ->assertForbidden();
    }
}
