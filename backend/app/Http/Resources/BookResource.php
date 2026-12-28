<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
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
            'title' => $this->title,
            'isbn' => $this->isbn,
            'publisher_id' => $this->publisher_id,
            'publisher' => $this->whenLoaded('publisher', fn () => new PublisherResource($this->publisher)),
            'authors' => $this->whenLoaded('authors', fn () => AuthorResource::collection($this->authors)),
            'categories' => $this->whenLoaded('categories', fn () => CategoryResource::collection($this->categories)),
            'publication_year' => $this->publication_year,
            'edition' => $this->edition,
            'language' => $this->language,
            'pages' => $this->pages,
            'description' => $this->description,
            'total_copies' => $this->whenCounted('copies'),
            'available_copies' => $this->whenCounted('availableCopies'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
