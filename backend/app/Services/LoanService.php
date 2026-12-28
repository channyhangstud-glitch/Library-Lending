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
    public function borrow(array $data, ?User $issuedBy = null): Loan
    {
        return DB::transaction(function () use ($data, $issuedBy): Loan {
            $member = Member::query()->lockForUpdate()->findOrFail($data['member_id']);

            if (! $member->is_active) {
                throw new ConflictException('The member account is inactive.');
            }

            $copy = BookCopy::query()->lockForUpdate()->findOrFail($data['book_copy_id']);

            if ($copy->status !== BookCopy::STATUS_AVAILABLE || $copy->activeLoan()->exists()) {
                throw new ConflictException('The book copy is not available for borrowing.');
            }

            $loan = Loan::create([
                'member_id' => $member->id,
                'book_copy_id' => $copy->id,
                'issued_by' => $issuedBy?->id,
                'borrowed_at' => $data['borrowed_at'] ?? now(),
                'due_at' => $data['due_at'],
                'notes' => $data['notes'] ?? null,
            ]);

            $copy->update(['status' => BookCopy::STATUS_BORROWED]);

            return $loan;
        });
    }

    public function returnLoan(Loan $loan): Loan
    {
        return DB::transaction(function () use ($loan): Loan {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->id);

            if (! $lockedLoan->isActive()) {
                throw new ConflictException('The loan has already been returned.');
            }

            $lockedLoan->update(['returned_at' => now()]);

            BookCopy::query()->lockForUpdate()->findOrFail($lockedLoan->book_copy_id)
                ->update(['status' => BookCopy::STATUS_AVAILABLE]);

            return $lockedLoan;
        });
    }

    public function renew(Loan $loan, int $days = 14): Loan
    {
        return DB::transaction(function () use ($loan, $days): Loan {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->id);

            if (! $lockedLoan->isActive()) {
                throw new ConflictException('Only active loans can be renewed.');
            }

            $baseDate = $lockedLoan->due_at->isPast() ? now() : $lockedLoan->due_at;

            $lockedLoan->update([
                'due_at' => $baseDate->copy()->addDays($days),
                'renewed_count' => $lockedLoan->renewed_count + 1,
            ]);

            return $lockedLoan;
        });
    }
}
