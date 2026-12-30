<?php

namespace App\Services;

use App\Exceptions\ConflictException;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LoanService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function borrow(array $data, User $processedBy): Loan
    {
        return DB::transaction(function () use ($data, $processedBy): Loan {
            $member = Member::query()->lockForUpdate()->findOrFail($data['member_id']);

            if (! $member->isActive()) {
                throw new ConflictException('The member account is inactive.');
            }

            $copy = BookCopy::query()->lockForUpdate()->findOrFail($data['copy_id']);

            if ($copy->status !== BookCopy::STATUS_AVAILABLE || $copy->activeLoan()->exists()) {
                throw new ConflictException('The book copy is not available for borrowing.');
            }

            $loan = Loan::create([
                'member_id' => $member->member_id,
                'copy_id' => $copy->copy_id,
                'processed_by_user_id' => $processedBy->user_id,
                'issue_date' => $data['issue_date'] ?? today(),
                'due_date' => $data['due_date'],
                'loan_status' => Loan::STATUS_BORROWED,
            ]);

            $copy->update(['status' => BookCopy::STATUS_BORROWED]);

            return $loan;
        });
    }

    public function returnLoan(Loan $loan): Loan
    {
        return DB::transaction(function () use ($loan): Loan {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->loan_id);

            if (! $lockedLoan->isActive()) {
                throw new ConflictException('The loan has already been returned.');
            }

            $lockedLoan->update(['return_date' => today(), 'loan_status' => Loan::STATUS_RETURNED]);

            BookCopy::query()->lockForUpdate()->findOrFail($lockedLoan->copy_id)
                ->update(['status' => BookCopy::STATUS_AVAILABLE]);

            return $lockedLoan;
        });
    }

    public function renew(Loan $loan, int $days = 14): Loan
    {
        return DB::transaction(function () use ($loan, $days): Loan {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->loan_id);

            if (! $lockedLoan->isActive()) {
                throw new ConflictException('Only active loans can be renewed.');
            }

            $baseDate = $lockedLoan->isOverdue() ? today() : $lockedLoan->due_date;

            $lockedLoan->update([
                'due_date' => $baseDate->copy()->addDays($days),
                'loan_status' => Loan::STATUS_BORROWED,
            ]);

            return $lockedLoan;
        });
    }

    /**
     * Correct a loan's details, keeping the status of the copies involved in step.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Loan $loan, array $data): Loan
    {
        return DB::transaction(function () use ($loan, $data): Loan {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->loan_id);
            $heldCopyId = $lockedLoan->isActive() ? $lockedLoan->copy_id : null;

            $lockedLoan->fill($data);

            if ($lockedLoan->isDirty('member_id') && ! Member::query()->findOrFail($lockedLoan->member_id)->isActive()) {
                throw new ConflictException('The member account is inactive.');
            }

            $neededCopyId = $lockedLoan->isActive() ? $lockedLoan->copy_id : null;

            if ($neededCopyId !== $heldCopyId) {
                $this->moveCopy($heldCopyId, $neededCopyId);
            }

            $lockedLoan->loan_status = $lockedLoan->currentStatus();
            $lockedLoan->save();

            return $lockedLoan;
        });
    }

    public function delete(Loan $loan): void
    {
        DB::transaction(function () use ($loan): void {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->loan_id);

            if ($lockedLoan->isActive()) {
                $this->moveCopy($lockedLoan->copy_id, null);
            }

            $lockedLoan->delete();
        });
    }

    private function moveCopy(?int $releasedCopyId, ?int $takenCopyId): void
    {
        if ($takenCopyId !== null) {
            $copy = BookCopy::query()->lockForUpdate()->findOrFail($takenCopyId);

            if ($copy->status !== BookCopy::STATUS_AVAILABLE || $copy->activeLoan()->exists()) {
                throw new ConflictException('The book copy is not available for borrowing.');
            }

            $copy->update(['status' => BookCopy::STATUS_BORROWED]);
        }

        if ($releasedCopyId !== null) {
            BookCopy::query()->lockForUpdate()->findOrFail($releasedCopyId)
                ->update(['status' => BookCopy::STATUS_AVAILABLE]);
        }
    }
}
