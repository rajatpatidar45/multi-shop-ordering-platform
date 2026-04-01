<?php

namespace App\Http\Resources;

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
            'id' => encrypt($this->id),
            'name' => $this->name,
            'price' => '€'.$this->price,
            'short_description' => $this->short_description,
            'content' => $this->content,
            'image' => $this->image,
            'pickup_start_date' => $this->pickup_start_date,
            'pickup_end_date' => $this->pickup_end_date,
            'sort_order' => $this->sort_order,
            'option_groups' => ProductOptionGroupResource::collection($this->whenLoaded('optionGroups')),
        ];
    }
}
