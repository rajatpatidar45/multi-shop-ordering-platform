<?php

namespace App\Http\Requests\Product;

use App\Models\Product;
use App\Models\Shop;
use App\Utils\Constants;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return $product ? ($this->user()?->can('update', $product) ?? false) : false;
    }

    public function rules(): array
    {
        $shopIdRule = $this->user()?->role === Constants::USER_TYPE_SUPER_ADMIN
            ? 'required|integer|exists:shops,id'
            : 'nullable';

        return [
            'shop_id' => $shopIdRule,
            'subcategory_id' => 'required|integer|exists:subcategories,id',
            'name' => 'required|string|max:255',
            'price' => 'nullable|numeric|min:0',
            'product_type' => 'required|string|in:sale,rent',
            'always_available' => 'nullable|boolean',
            'stock_quantity' => 'nullable|integer|min:1',
            'short_description' => 'nullable|string',
            'content' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|dimensions:ratio=1/1|max:20480',
            'pickup_start_date' => [
                'nullable',
                'date',
            ],
            'pickup_end_date' => [
                'nullable',
                'date',
            ],
            'is_active' => 'required|boolean',
            'option_groups' => 'nullable|array',
            'option_groups.*.name' => 'nullable|string|max:255',
            'option_groups.*.type' => 'nullable|in:radio,checkbox,dropdown,text',
            'option_groups.*.is_required' => 'nullable|boolean',
            'option_groups.*.values' => 'nullable|array',
            'option_groups.*.values.*.name' => 'nullable|string|max:255',
            'option_groups.*.values.*.price_impact' => 'nullable|numeric|min:0',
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

        if (! $this->has('always_available')) {
            $this->merge([
                'always_available' => false,
            ]);
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $productType = strtolower(trim((string) $this->input('product_type', Product::TYPE_SALE)));
            $isAlwaysAvailable = filter_var($this->input('always_available', false), FILTER_VALIDATE_BOOLEAN);
            $stockQuantity = $this->input('stock_quantity');

            if ($productType === Product::TYPE_RENT && ! $isAlwaysAvailable && ($stockQuantity === null || $stockQuantity === '')) {
                $validator->errors()->add('stock_quantity', 'Stock quantity is required unless the product is always available.');
            }

            foreach ((array) $this->input('option_groups', []) as $groupIndex => $group) {
                $hasGroupName = filled($group['name'] ?? null);
                $hasType = filled($group['type'] ?? null);
                $namedValues = collect($group['values'] ?? [])
                    ->filter(fn ($value) => filled($value['name'] ?? null));

                $hasAnyValue = $namedValues->isNotEmpty();

                if (! $hasGroupName && ! $hasAnyValue) {
                    continue;
                }

                if (! $hasGroupName) {
                    $validator->errors()->add("option_groups.$groupIndex.name", 'Option group name is required.');
                }

                if (! $hasType) {
                    $validator->errors()->add("option_groups.$groupIndex.type", 'Option group type is required.');
                    continue;
                }

                if (($group['type'] ?? null) !== 'text' && ! $hasAnyValue) {
                    $validator->errors()->add("option_groups.$groupIndex.values", 'At least one option value is required.');
                }
            }
        });
    }
}
