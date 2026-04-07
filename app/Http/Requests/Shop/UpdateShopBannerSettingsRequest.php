<?php

namespace App\Http\Requests\Shop;

use App\Models\Shop;
use App\Utils\Constants;
use Illuminate\Foundation\Http\FormRequest;

class UpdateShopBannerSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Shop|null $shop */
        $shop = $this->route('shop');
        $user = $this->user();

        if (! $shop || ! $user) {
            return false;
        }

        if ($user->role === Constants::USER_TYPE_SUPER_ADMIN) {
            return true;
        }

        return $user->role === Constants::USER_TYPE_SHOP_ADMIN
            && (int) $user->shop_id === (int) $shop->id;
    }

    public function rules(): array
    {
        return [
            'hero_banner' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:20480',
            'hero_heading' => 'required|string|max:255',
            'hero_description' => 'required|string',
            'pickup_lead_days' => 'required|integer|min:0|max:60',
        ];
    }
}
