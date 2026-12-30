<?php

namespace App\Models;

use Database\Factories\LoanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['copy_id', 'member_id', 'processed_by_user_id', 'issue_date', 'due_date', 'return_date', 'loan_status'])]
class Loan extends Model
{
    public const STATUS_BORROWED = 'Borrowed';

    public const STATUS_RETURNED = 'Returned';

    public const STATUS_OVERDUE = 'Overdue';

    /** @use HasFactory<LoanFactory> */
    use HasFactory;

    protected $primaryKey = 'loan_id';

    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'return_date' => 'date',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'copy_id');
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by_user_id');
    }

    public function isActive(): bool
    {
        return $this->return_date === null;
    }

    public function isOverdue(): bool
    {
        return $this->isActive() && $this->due_date->lt(today());
    }

    /**
     * The status as of today: the stored one does not change when a due date passes.
     */
    public function currentStatus(): string
    {
        if (! $this->isActive()) {
            return self::STATUS_RETURNED;
        }

        return $this->isOverdue() ? self::STATUS_OVERDUE : self::STATUS_BORROWED;
    }

    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->whereNull('return_date');
    }

    #[Scope]
    protected function overdue(Builder $query): Builder
    {
        return $query->active()->where('due_date', '<', today()->toDateString());
    }
}
