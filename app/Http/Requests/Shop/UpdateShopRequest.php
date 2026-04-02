<?php

namespace App\Http\Requests\Shop;

use App\Models\Shop;
use App\Utils\Constants;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShopRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Shop|null $shop */
        $shop = $this->route('shop');

        return $shop ? ($this->user()?->can('update', $shop) ?? false) : false;
    }

    public function rules(): array
    {
        /** @var Shop|null $shop */
        $shop = $this->route('shop');
        $heroBannerRule = $shop && $shop->hero_banner
            ? 'nullable'
            : 'required';

        return [
            'name' => 'required|string|max:255',
            'hero_banner' => [$heroBannerRule, 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'hero_heading' => 'required|string|max:255',
            'hero_description' => 'required|string',
            'is_active' => [
                'required',
                'boolean',
                Rule::when(
                    $this->user()?->role !== Constants::USER_TYPE_SUPER_ADMIN,
                    ['in:0,1']
                ),
            ],
        ];
    }
}
