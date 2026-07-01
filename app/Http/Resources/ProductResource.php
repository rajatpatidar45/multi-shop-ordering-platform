<?php

namespace App\Http\Resources;

use App\ApiId;
use App\Models\Product;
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
        $normalizedProductType = in_array(strtolower((string) $this->product_type), [Product::TYPE_SALE, Product::TYPE_RENT], true)
            ? strtolower((string) $this->product_type)
            : Product::TYPE_SALE;

        return [
            'id' => ApiId::encode($this->id),
            'raw_id' => $this->id,
            'name' => $this->name,
            'price' => 'EUR ' . $this->price,
            // 'base_price' => (float) $this->price,
            'product_type' => $normalizedProductType,
            'always_available' => $normalizedProductType === Product::TYPE_RENT && (bool) $this->always_available ? 1 : 0,
            'stock_quantity' => $this->stock_quantity === null ? null : (int) $this->stock_quantity,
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
