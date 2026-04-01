<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductOptionGroupResource extends JsonResource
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
            'type' => $this->type,
            'sort_order' => $this->sort_order,
            'values' => ProductOptionValueResource::collection($this->whenLoaded('values')),
        ];
    }
}
