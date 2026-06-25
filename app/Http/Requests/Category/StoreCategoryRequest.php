<?php

namespace App\Http\Requests\Category;

use App\Models\Category;
use App\Models\Shop;
use App\Utils\Constants;
use Illuminate\Foundation\Http\FormRequest;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Category::class) ?? false;
    }

    public function rules(): array
    {
        $shopIdRule = $this->user()?->role === Constants::USER_TYPE_SUPER_ADMIN
            ? 'required|integer|exists:shops,id'
            : 'nullable';

        return [
            'shop_id' => $shopIdRule,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'is_active' => 'required|boolean',
        ];
    }

    protected function prepareForValidation(): void
    {
        $routeShop = $this->route('shop');

        if ($routeShop instanceof Shop) {
            $this->merge([
                'shop_id' => $routeShop->id,
            ]);
        }
    }
}
