<?php

namespace App\Services;

use App\Interfaces\ProductRepositoryInterface;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use App\Models\SubCategory;
use App\Models\User;
use App\Utils\Constants;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProductPersistService
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository
    ) {
    }

    public function create(array $data, User $actor): Product
    {
        return DB::transaction(function () use ($data, $actor) {
            $attributes = $this->resolveAttributes($data, $actor);
            $optionGroups = $this->normalizeOptionGroups($attributes['option_groups'] ?? []);
            unset($attributes['option_groups']);

            $attributes['sort_order'] = $this->productRepository->nextSortOrder((int) $attributes['shop_id']);
            $product = $this->productRepository->create($attributes);

            $this->syncOptionGroups($product, $optionGroups);

            return $product->load('optionGroups.values', 'subCategory.category', 'shop');
        });
    }

    public function update(Product $product, array $data, User $actor): Product
    {
        return DB::transaction(function () use ($product, $data, $actor) {
            $attributes = $this->resolveAttributes($data, $actor, $product);
            $optionGroups = $this->normalizeOptionGroups($attributes['option_groups'] ?? []);
            unset($attributes['option_groups']);

            if ((int) $product->shop_id !== (int) $attributes['shop_id']) {
                $attributes['sort_order'] = $this->productRepository->nextSortOrder((int) $attributes['shop_id']);
            }

            $product = $this->productRepository->update($product, $attributes);
            $this->syncOptionGroups($product, $optionGroups);

            return $product->load('optionGroups.values', 'subCategory.category', 'shop');
        });
    }

    public function delete(Product $product): void
    {
        DB::transaction(function () use ($product) {
            if ($product->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }

            $this->productRepository->delete($product);
        });
    }

    public function toggleStatus(Product $product, User $actor): Product
    {
        return DB::transaction(function () use ($product, $actor) {
            if ($actor->role === Constants::USER_TYPE_SHOP_ADMIN && (int) $actor->shop_id !== (int) $product->shop_id) {
                throw new RuntimeException('You are not allowed to update this product status.');
            }

            return $this->productRepository->update($product, [
                'is_active' => ! $product->is_active,
            ]);
        });
    }

    private function resolveAttributes(array $data, User $actor, ?Product $product = null): array
    {
        $subcategory = SubCategory::query()->with('category')->findOrFail($data['subcategory_id'] ?? $product?->subcategory_id);

        if ($actor->role === Constants::USER_TYPE_SHOP_ADMIN) {
            if (! $actor->shop_id || (int) $actor->shop_id !== (int) $subcategory->shop_id) {
                throw new RuntimeException('Selected subcategory does not belong to your shop.');
            }

            $data['shop_id'] = (int) $actor->shop_id;
        } else {
            $data['shop_id'] = (int) ($data['shop_id'] ?? $product?->shop_id ?? $subcategory->shop_id);
        }

        if ((int) $subcategory->shop_id !== (int) $data['shop_id']) {
            throw new RuntimeException('Selected subcategory does not belong to the selected shop.');
        }

        $productType = strtolower(trim((string) ($data['product_type'] ?? $product?->product_type ?? Product::TYPE_SALE)));
        if (! in_array($productType, [Product::TYPE_SALE, Product::TYPE_RENT], true)) {
            $productType = Product::TYPE_SALE;
        }
        $data['product_type'] = $productType;
        $isAlwaysAvailable = filter_var($data['always_available'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $data['always_available'] = $productType === Product::TYPE_RENT && $isAlwaysAvailable;

        if ($productType === Product::TYPE_RENT) {
            if ($isAlwaysAvailable) {
                $data['stock_quantity'] = null;
            } else {
                $stockQuantity = array_key_exists('stock_quantity', $data)
                    ? $data['stock_quantity']
                    : ($product?->stock_quantity ?? null);
                $data['stock_quantity'] = $stockQuantity === null || $stockQuantity === ''
                    ? null
                    : (int) $stockQuantity;
            }
        } else {
            $data['stock_quantity'] = null;
        }

        $data['name'] = $this->sanitizeText($data['name'] ?? '');
        $price = array_key_exists('price', $data) ? $data['price'] : ($product?->price ?? 0);
        $data['price'] = (float) ($price ?? 0);
        $data['short_description'] = $this->sanitizeText($data['short_description'] ?? null);
        $data['content'] = $this->sanitizeRichText($data['content'] ?? null);
        $data['option_groups'] = $this->sanitizeOptionGroups($data['option_groups'] ?? []);

        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            if ($product?->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }

            $data['image'] = $data['image']->store('products', 'public');
        } else {
            unset($data['image']);
        }

        return $data;
    }

    private function normalizeOptionGroups(array $groups): array
    {
        return collect($groups)
            ->map(function ($group) {
                $name = trim((string) ($group['name'] ?? ''));
                $type = $group['type'] ?? null;
                $values = collect($group['values'] ?? [])
                    ->map(function ($value) {
                        $name = trim((string) ($value['name'] ?? ''));
                        $priceImpact = $value['price_impact'] ?? 0;

                        if ($name === '') {
                            return null;
                        }

                        return [
                            'name' => $name,
                            'price_impact' => (float) ($priceImpact === '' ? 0 : $priceImpact),
                        ];
                    })
                    ->filter()
                    ->values()
                    ->all();

                if ($name === '' || empty($type) || ($type !== 'text' && empty($values))) {
                    return null;
                }

                return [
                    'name' => $name,
                    'type' => $type,
                    'is_required' => ! empty($group['is_required']),
                    'values' => $values,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function sanitizeOptionGroups(array $groups): array
    {
        return collect($groups)
            ->map(function ($group) {
                $group['name'] = $this->sanitizeText($group['name'] ?? null);
                $group['values'] = collect($group['values'] ?? [])
                    ->map(function ($value) {
                        $value['name'] = $this->sanitizeText($value['name'] ?? null);

                        return $value;
                    })
                    ->all();

                return $group;
            })
            ->all();
    }

    private function sanitizeText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return trim(strip_tags($value));
    }

    private function sanitizeRichText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $allowedTags = '<p><br><ul><ol><li><strong><b><em><i><u><a><h1><h2><h3><h4><h5><h6><blockquote>';
        $cleaned = strip_tags($value, $allowedTags);

        // Drop inline event handlers and javascript/data URLs from links.
        $cleaned = preg_replace('/\son\w+="[^"]*"/i', '', $cleaned);
        $cleaned = preg_replace("/\son\w+='[^']*'/i", '', $cleaned);
        $cleaned = preg_replace('/href\s*=\s*"javascript:[^"]*"/i', 'href="#"', $cleaned);
        $cleaned = preg_replace("/href\s*=\s*'javascript:[^']*'/i", "href='#'", $cleaned);
        $cleaned = preg_replace('/href\s*=\s*"data:[^"]*"/i', 'href="#"', $cleaned);
        $cleaned = preg_replace("/href\s*=\s*'data:[^']*'/i", "href='#'", $cleaned);

        return trim($cleaned);
    }

    private function syncOptionGroups(Product $product, array $groups): void
    {
        $product->optionGroups()->delete();

        foreach (array_values($groups) as $groupIndex => $groupData) {
            $group = ProductOptionGroup::query()->create([
                'shop_id' => $product->shop_id,
                'product_id' => $product->id,
                'name' => $groupData['name'],
                'type' => $groupData['type'],
                'is_required' => (bool) $groupData['is_required'],
                'sort_order' => $groupIndex + 1,
            ]);

            foreach (array_values($groupData['values']) as $valueIndex => $valueData) {
                $group->values()->create([
                    'shop_id' => $product->shop_id,
                    'name' => $valueData['name'],
                    'price_impact' => $valueData['price_impact'],
                    'sort_order' => $valueIndex + 1,
                ]);
            }
        }
    }
}
