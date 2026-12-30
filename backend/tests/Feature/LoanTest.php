<?php

namespace Tests\Feature;

use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Role;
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
        $librarian = $this->userWithRole(Role::LIBRARIAN);

        $response = $this->withApiToken($librarian)->postJson('/api/v1/loans', [
            'member_id' => $member->member_id,
            'copy_id' => $copy->copy_id,
            'due_date' => today()->addDays(14)->toDateString(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.member_id', $member->member_id)
            ->assertJsonPath('data.processed_by_user_id', $librarian->user_id)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.is_overdue', false);

        $this->assertDatabaseHas('loans', [
            'member_id' => $member->member_id,
            'copy_id' => $copy->copy_id,
            'return_date' => null,
        ]);
        $this->assertDatabaseHas('book_copies', ['copy_id' => $copy->copy_id, 'status' => BookCopy::STATUS_BORROWED]);
    }

    public function test_borrowing_unavailable_copy_returns_409(): void
    {
        $this->seedRoles();
        $member = Member::factory()->create();
        $copy = BookCopy::factory()->borrowed()->create();
        Loan::factory()->create(['copy_id' => $copy->copy_id]);

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->postJson('/api/v1/loans', [
                'member_id' => $member->member_id,
                'copy_id' => $copy->copy_id,
                'due_date' => today()->addDays(14)->toDateString(),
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

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->postJson('/api/v1/loans', [
                'member_id' => $member->member_id,
                'copy_id' => $copy->copy_id,
                'due_date' => today()->addDays(14)->toDateString(),
            ])
            ->assertConflict()
            ->assertJsonPath('message', 'The member account is inactive.');

        $this->assertDatabaseCount('loans', 0);
        $this->assertDatabaseHas('book_copies', ['copy_id' => $copy->copy_id, 'status' => BookCopy::STATUS_AVAILABLE]);
    }

    public function test_due_date_must_be_after_issue_date_422(): void
    {
        $this->seedRoles();
        $member = Member::factory()->create();
        $copy = BookCopy::factory()->create();

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->postJson('/api/v1/loans', [
                'member_id' => $member->member_id,
                'copy_id' => $copy->copy_id,
                'issue_date' => today()->toDateString(),
                'due_date' => today()->subDay()->toDateString(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['due_date']);
    }

    public function test_returning_loan_marks_copy_available_and_sets_return_date(): void
    {
        $this->seedRoles();
        $copy = BookCopy::factory()->borrowed()->create();
        $loan = Loan::factory()->create(['copy_id' => $copy->copy_id]);

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->postJson('/api/v1/loans/'.$loan->loan_id.'/return')
            ->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.copy.status', BookCopy::STATUS_AVAILABLE);

        $this->assertNotNull($loan->fresh()->return_date);
        $this->assertDatabaseHas('book_copies', ['copy_id' => $copy->copy_id, 'status' => BookCopy::STATUS_AVAILABLE]);
    }

    public function test_returning_already_returned_loan_returns_409(): void
    {
        $this->seedRoles();
        $loan = Loan::factory()->returned()->create();

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->postJson('/api/v1/loans/'.$loan->loan_id.'/return')
            ->assertConflict()
            ->assertJsonPath('message', 'The loan has already been returned.');
    }

    public function test_renew_extends_due_date(): void
    {
        $this->seedRoles();
        $loan = Loan::factory()->create(['due_date' => today()->addDays(3)]);

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->postJson('/api/v1/loans/'.$loan->loan_id.'/renew', ['days' => 10])
            ->assertOk()
            ->assertJsonPath('data.due_date', today()->addDays(13)->toDateString());

        $this->assertTrue($loan->fresh()->due_date->isSameDay(today()->addDays(13)));
    }

    public function test_loans_index_filters_by_status_and_member(): void
    {
        $this->seedRoles();
        $member = Member::factory()->create();
        $active = Loan::factory()->create(['member_id' => $member->member_id]);
        Loan::factory()->overdue()->create();
        Loan::factory()->returned()->create();

        $librarian = $this->withApiToken($this->userWithRole(Role::LIBRARIAN));

        $librarian->getJson('/api/v1/loans?status=active&member_id='.$member->member_id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->loan_id);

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

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->postJson('/api/v1/loans/'.$loan->loan_id.'/renew', ['days' => 7])
            ->assertOk()
            ->assertJsonPath('data.is_overdue', false);

        $this->assertTrue($loan->fresh()->due_date->isSameDay(today()->addDays(7)));
    }

    public function test_member_cannot_access_loans_403(): void
    {
        $this->seedRoles();
        $loan = Loan::factory()->create();

        $this->withApiToken($this->userWithRole(Role::MEMBER))
            ->getJson('/api/v1/loans')
            ->assertForbidden();

        $this->withApiToken($this->userWithRole(Role::MEMBER))
            ->getJson('/api/v1/loans/'.$loan->loan_id)
            ->assertForbidden();
    }

    public function test_loan_due_today_is_not_overdue(): void
    {
        $this->seedRoles();
        $loan = Loan::factory()->create(['due_date' => today()]);
        $librarian = $this->withApiToken($this->userWithRole(Role::LIBRARIAN));

        $librarian->getJson('/api/v1/loans/'.$loan->loan_id)
            ->assertOk()
            ->assertJsonPath('data.is_overdue', false)
            ->assertJsonPath('data.loan_status', Loan::STATUS_BORROWED);

        $librarian->getJson('/api/v1/loans?status=overdue')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_past_due_loan_reports_overdue_status(): void
    {
        $this->seedRoles();
        $loan = Loan::factory()->overdue()->create();

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->getJson('/api/v1/loans/'.$loan->loan_id)
            ->assertOk()
            ->assertJsonPath('data.loan_status', Loan::STATUS_OVERDUE);
    }

    public function test_moving_loan_to_another_copy_frees_the_old_one(): void
    {
        $this->seedRoles();
        $oldCopy = BookCopy::factory()->borrowed()->create();
        $newCopy = BookCopy::factory()->create();
        $loan = Loan::factory()->create(['copy_id' => $oldCopy->copy_id]);

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->patchJson('/api/v1/loans/'.$loan->loan_id, ['copy_id' => $newCopy->copy_id])
            ->assertOk()
            ->assertJsonPath('data.copy_id', $newCopy->copy_id);

        $this->assertSame(BookCopy::STATUS_AVAILABLE, $oldCopy->fresh()->status);
        $this->assertSame(BookCopy::STATUS_BORROWED, $newCopy->fresh()->status);
    }

    public function test_cannot_move_loan_to_unavailable_copy_409(): void
    {
        $this->seedRoles();
        $oldCopy = BookCopy::factory()->borrowed()->create();
        $loan = Loan::factory()->create(['copy_id' => $oldCopy->copy_id]);
        $takenCopy = BookCopy::factory()->borrowed()->create();

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->patchJson('/api/v1/loans/'.$loan->loan_id, ['copy_id' => $takenCopy->copy_id])
            ->assertConflict();

        $this->assertSame($oldCopy->copy_id, $loan->fresh()->copy_id);
        $this->assertSame(BookCopy::STATUS_BORROWED, $oldCopy->fresh()->status);
    }

    public function test_reopening_returned_loan_takes_its_copy_again(): void
    {
        $this->seedRoles();
        $copy = BookCopy::factory()->create();
        $loan = Loan::factory()->returned()->create(['copy_id' => $copy->copy_id]);

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->patchJson('/api/v1/loans/'.$loan->loan_id, ['return_date' => null])
            ->assertOk()
            ->assertJsonPath('data.loan_status', Loan::STATUS_BORROWED);

        $this->assertDatabaseHas('loans', ['loan_id' => $loan->loan_id, 'return_date' => null, 'loan_status' => Loan::STATUS_BORROWED]);
        $this->assertSame(BookCopy::STATUS_BORROWED, $copy->fresh()->status);
    }

    public function test_loan_update_checks_dates_against_stored_ones_422(): void
    {
        $this->seedRoles();
        $loan = Loan::factory()->create();

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->patchJson('/api/v1/loans/'.$loan->loan_id, ['due_date' => $loan->issue_date->subDay()->toDateString()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['due_date']);
    }

    public function test_deleting_active_loan_frees_its_copy(): void
    {
        $this->seedRoles();
        $copy = BookCopy::factory()->borrowed()->create();
        $loan = Loan::factory()->create(['copy_id' => $copy->copy_id]);

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->deleteJson('/api/v1/loans/'.$loan->loan_id)
            ->assertNoContent();

        $this->assertModelMissing($loan);
        $this->assertSame(BookCopy::STATUS_AVAILABLE, $copy->fresh()->status);
    }

    public function test_member_cannot_edit_or_delete_loans_403(): void
    {
        $this->seedRoles();
        $loan = Loan::factory()->create();
        $member = $this->withApiToken($this->userWithRole(Role::MEMBER));

        $member->patchJson('/api/v1/loans/'.$loan->loan_id, [])->assertForbidden();
        $member->deleteJson('/api/v1/loans/'.$loan->loan_id)->assertForbidden();
    }
}
