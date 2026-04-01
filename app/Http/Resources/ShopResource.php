<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShopResource extends JsonResource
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
            'hero_banner' => $this->hero_banner,
            'hero_heading' => $this->hero_heading,
            'hero_description' => $this->hero_description,
            'hero_button_text' => $this->hero_button_text,
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
        ];
    }
}
