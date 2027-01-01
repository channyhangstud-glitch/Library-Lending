<?php

namespace App\Models;

use Database\Factories\PublisherFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['publisher_name', 'address', 'phone'])]
class Publisher extends Model
{
    /** @use HasFactory<PublisherFactory> */
    use HasFactory;

    protected $primaryKey = 'publisher_id';

    public $timestamps = false;

    public function books(): HasMany
    {
        return $this->hasMany(Book::class, 'publisher_id');
    }
}
