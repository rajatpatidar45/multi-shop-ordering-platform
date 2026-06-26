<?php

namespace App\Http\Requests\Shop;

use App\Models\Shop;
use App\Utils\Constants;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        /** @var Shop|null $shop */
        $shop = $this->route('shop');

        return [
            'hero_banner' => 'nullable|image|mimes:jpg,jpeg,png,webp|dimensions:min_width=1200,min_height=675,ratio=16/9|max:20480',
            'hero_heading' => 'required|string|max:255',
            'hero_description' => 'required|string',
            'order_button_text' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:1000',
            'domain_url' => [
                'required',
                'url',
                'max:255',
                Rule::unique('shops', 'domain_url')->ignore($shop?->id),
            ],
            'pickup_lead_days' => 'required|integer|min:0|max:60',
            'accent_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'button_font_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'shop_add_to_cart_enabled' => 'nullable|boolean',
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
            'stripe_checkout_expires_minutes' => 'nullable|integer|min:30|max:1440',
            'stripe_webhook_secret' => 'nullable|string|max:255',
            'seo_meta_title' => 'nullable|string|max:255',
            'seo_meta_description' => 'nullable|string|max:1000',
            'seo_meta_keywords' => 'nullable|string|max:1000',
            'seo_favicon' => 'nullable|file|mimes:jpg,jpeg,png,webp,svg,ico|max:5120',
            'seo_og_image' => 'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:10240',
            'product_placeholder_image' => 'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:10240',
        ];
    }

    protected function prepareForValidation(): void
    {
        $domainUrl = trim((string) $this->input('domain_url', ''));

        $this->merge([
            'domain_url' => $domainUrl,
            'domain_host' => $this->extractHost($domainUrl),
        ]);
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            /** @var Shop|null $shop */
            $shop = $this->route('shop');
            $domainHost = strtolower(trim((string) $this->input('domain_host', '')));

            if ($domainHost === '') {
                $validator->errors()->add('domain_url', 'Please provide a valid domain URL.');
                return;
            }

            $exists = Shop::query()
                ->where('domain_host', $domainHost)
                ->when($shop?->id, fn ($query) => $query->where('id', '!=', (int) $shop->id))
                ->exists();

            if ($exists) {
                $validator->errors()->add('domain_url', 'This domain host is already assigned to another shop.');
            }
        });
    }

    private function extractHost(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        $host = parse_url($value, PHP_URL_HOST);
        if (! is_string($host) || trim($host) === '') {
            $host = parse_url('//' . ltrim($value, '/'), PHP_URL_HOST);
        }

        if (! is_string($host) || trim($host) === '') {
            return null;
        }

        return strtolower(trim($host));
    }
}
