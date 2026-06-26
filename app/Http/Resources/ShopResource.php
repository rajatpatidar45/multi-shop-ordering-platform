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
        $paymentModes = $this->paymentModes();
        $defaultPaymentMode = in_array('normal', $paymentModes, true)
            ? 'normal'
            : ($paymentModes[0] ?? 'normal');

        return [
            'id' => ApiId::encode($this->id),
            'name' => $this->name,
            'hero_banner' => 'storage/' . $this->hero_banner,
            'hero_heading' => $this->hero_heading,
            'hero_description' => $this->hero_description,
            'hero_button_text' => $this->hero_button_text,
            'order_button_text' => $this->orderButtonText(),
            'pickup_lead_days' => $this->pickupLeadDays(),
            'accent_color' => $this->accentColor(),
            'button_font_color' => $this->buttonFontColor(),
            'is_add_to_cart_enabled' => $this->isAddToCartEnabled() == true ? 1:0,
            'payment_modes' => $paymentModes,
            'default_payment_mode' => $defaultPaymentMode,
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
        ];
    }
}
