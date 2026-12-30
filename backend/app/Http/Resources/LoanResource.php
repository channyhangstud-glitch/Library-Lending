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
            'id' => $this->loan_id,
            'member_id' => $this->member_id,
            'member' => $this->whenLoaded('member', fn () => new MemberResource($this->member)),
            'copy_id' => $this->copy_id,
            'copy' => $this->whenLoaded('copy', fn () => new BookCopyResource($this->copy)),
            'processed_by_user_id' => $this->processed_by_user_id,
            'processed_by' => $this->whenLoaded('processedBy', fn () => new UserResource($this->processedBy)),
            'issue_date' => $this->issue_date->toDateString(),
            'due_date' => $this->due_date->toDateString(),
            'return_date' => $this->return_date?->toDateString(),
            'loan_status' => $this->currentStatus(),
            'is_active' => $this->isActive(),
            'is_overdue' => $this->isOverdue(),
        ];
    }
}
