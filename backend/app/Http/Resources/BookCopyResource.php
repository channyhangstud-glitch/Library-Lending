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
            'id' => $this->copy_id,
            'book_id' => $this->book_id,
            'book' => $this->whenLoaded('book', fn () => new BookResource($this->book)),
            'barcode' => $this->barcode,
            'shelf_location' => $this->shelf_location,
            'status' => $this->status,
            'active_loan' => $this->whenLoaded('activeLoan', fn () => new LoanResource($this->activeLoan)),
        ];
    }
}
