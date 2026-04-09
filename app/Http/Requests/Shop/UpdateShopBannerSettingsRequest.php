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
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:1000',
            'pickup_lead_days' => 'required|integer|min:0|max:60',
            'accent_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'shop_access_type' => 'required|in:public,restricted',
            'shop_access_pass' => 'nullable|digits:4',
            'payment_modes' => 'required|array|min:1',
            'payment_modes.*' => 'required|string|in:normal,stripe|distinct',
            'payment_mode' => 'nullable|in:normal,stripe,both',
            'stripe_publishable_key' => 'nullable|string|max:255',
            'stripe_secret_key' => 'nullable|string|max:255',
            'stripe_background_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'stripe_button_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'stripe_display_name' => 'nullable|string|max:255',
            'stripe_icon' => 'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:10240',
            'stripe_logo' => 'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:10240',
            'stripe_prefer_logo_over_icon' => 'nullable|boolean',
        ];
    }
}
