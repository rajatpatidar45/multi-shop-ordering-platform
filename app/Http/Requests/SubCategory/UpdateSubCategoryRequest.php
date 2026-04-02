<?php

namespace App\Http\Requests\SubCategory;

use App\Models\Shop;
use App\Models\SubCategory;
use App\Utils\Constants;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSubCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var SubCategory|null $subcategory */
        $subcategory = $this->route('subcategory');

        return $subcategory ? ($this->user()?->can('update', $subcategory) ?? false) : false;
    }

    public function rules(): array
    {
        $shopIdRule = $this->user()?->role === Constants::USER_TYPE_SUPER_ADMIN
            ? 'required|integer|exists:shops,id'
            : 'nullable';

        return [
            'shop_id' => $shopIdRule,
            'category_id' => 'required|integer|exists:categories,id',
            'name' => 'required|string|max:255',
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
