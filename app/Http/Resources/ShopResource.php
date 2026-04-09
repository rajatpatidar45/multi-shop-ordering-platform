<?php

namespace App\Http\Resources;

use App\ApiId;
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
            'id' => ApiId::encode($this->id),
            'name' => $this->name,
            'hero_banner' => 'storage/' . $this->hero_banner,
            'hero_heading' => $this->hero_heading,
            'hero_description' => $this->hero_description,
            'hero_button_text' => $this->hero_button_text,
            'pickup_lead_days' => $this->pickupLeadDays(),
            'accent_color' => $this->accentColor(),
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
        ];
    }
}
