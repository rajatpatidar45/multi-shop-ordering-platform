<?php

namespace App\Http\Resources;

use App\ApiId;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductOptionValueResource extends JsonResource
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
            'raw_id' => $this->id,
            'name' => $this->name,
            'price' => 'EUR ' . $this->price_impact,
            'sort_order' => $this->sort_order,
        ];
    }
}
