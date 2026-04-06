<?php

namespace App\Http\Resources;

use App\ApiId;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => ApiId::encode($this->id),
            'name' => $this->name,
            'price' => 'EUR ' . $this->price,
            'short_description' => $this->short_description,
            'content' => $this->content,
            'image' => 'storage/' . $this->image,
            'pickup_start_date' => $this->pickup_start_date,
            'pickup_end_date' => $this->pickup_end_date,
            'sort_order' => $this->sort_order,
            'option_groups' => ProductOptionGroupResource::collection($this->whenLoaded('optionGroups')),
        ];
    }
}
