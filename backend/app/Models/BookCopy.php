<?php

namespace App\Models;

use Database\Factories\BookCopyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['book_id', 'barcode', 'shelf_location', 'status'])]
class BookCopy extends Model
{
    public const STATUS_AVAILABLE = 'Available';

    public const STATUS_BORROWED = 'On Loan';

    public const STATUS_RESERVED = 'Reserved';

    public const STATUS_LOST = 'Lost';

    public const STATUS_DAMAGED = 'Damaged';

    /** @use HasFactory<BookCopyFactory> */
    use HasFactory;

    protected $primaryKey = 'copy_id';

    public $timestamps = false;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => self::STATUS_AVAILABLE,
    ];

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_AVAILABLE,
            self::STATUS_BORROWED,
            self::STATUS_RESERVED,
            self::STATUS_LOST,
            self::STATUS_DAMAGED,
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'book_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class, 'copy_id');
    }

    public function activeLoan(): HasOne
    {
        return $this->hasOne(Loan::class, 'copy_id')->whereNull('return_date');
    }

    #[Scope]
    protected function available(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_AVAILABLE);
    }
}
