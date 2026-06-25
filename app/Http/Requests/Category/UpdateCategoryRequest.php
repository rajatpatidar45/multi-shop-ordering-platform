<?php

namespace App\Http\Requests\Category;

use App\Models\Category;
use App\Models\Shop;
use App\Utils\Constants;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Category|null $category */
        $category = $this->route('category');

        return $category ? ($this->user()?->can('update', $category) ?? false) : false;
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
            'icon' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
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
