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
        return [
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:1000',
            'hero_banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'hero_heading' => 'nullable|string|max:255',
            'hero_description' => 'nullable|string',
            'hero_button_text' => 'nullable|string|max:255',
            'is_active' => [
                'nullable',
                'boolean',
                Rule::when(
                    $this->user()?->role !== Constants::USER_TYPE_SUPER_ADMIN,
                    ['in:0,1']
                ),
            ],
        ];
    }
}
