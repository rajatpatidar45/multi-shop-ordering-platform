<?php

namespace App\Http\Resources;

use App\ApiId;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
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
            'description' => $this->description,
            'icon' => $this->icon ? asset('storage/' . $this->icon) : null,
            'sort_order' => $this->sort_order,
            'subcategories' => SubCategoryResource::collection($this->whenLoaded('subcategories')),
        ];
    }
}
