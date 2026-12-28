<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookCopyResource extends JsonResource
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
            'book_id' => $this->book_id,
            'book' => $this->whenLoaded('book', fn () => new BookResource($this->book)),
            'barcode' => $this->barcode,
            'status' => $this->status,
            'location' => $this->location,
            'acquired_at' => $this->acquired_at?->toDateString(),
            'active_loan' => $this->whenLoaded('activeLoan', fn () => new LoanResource($this->activeLoan)),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
