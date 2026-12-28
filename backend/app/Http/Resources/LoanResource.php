<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'member' => $this->whenLoaded('member', fn () => new MemberResource($this->member)),
            'book_copy_id' => $this->book_copy_id,
            'book_copy' => $this->whenLoaded('bookCopy', fn () => new BookCopyResource($this->bookCopy)),
            'issued_by' => $this->issued_by,
            'issued_by_user' => $this->whenLoaded('issuedBy', fn () => new UserResource($this->issuedBy)),
            'borrowed_at' => $this->borrowed_at,
            'due_at' => $this->due_at,
            'returned_at' => $this->returned_at,
            'is_active' => $this->isActive(),
            'is_overdue' => $this->isOverdue(),
            'renewed_count' => $this->renewed_count,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
