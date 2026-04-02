<?php

namespace App\Services;

use App\Interfaces\ShopRepositoryInterface;
use App\Models\Shop;
use App\Models\User;
use App\Utils\Constants;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ShopService
{
    public function __construct(
        private readonly ShopRepositoryInterface $shopRepository
    ) {
    }

    public function create(array $data): Shop
    {
        return DB::transaction(function () use ($data) {
            $attributes = $this->prepareAttributes($data);

            return $this->shopRepository->create($attributes);
        });
    }

    public function update(Shop $shop, array $data, User $actor): Shop
    {
        return DB::transaction(function () use ($shop, $data, $actor) {
            $attributes = $this->prepareAttributes($data, $shop);

            if ($actor->role !== Constants::USER_TYPE_SUPER_ADMIN) {
                unset($attributes['is_active']);
            }

            return $this->shopRepository->update($shop, $attributes);
        });
    }

    public function delete(Shop $shop): void
    {
        DB::transaction(function () use ($shop) {
            if ($shop->hero_banner && Storage::disk('public')->exists($shop->hero_banner)) {
                Storage::disk('public')->delete($shop->hero_banner);
            }

            $this->shopRepository->delete($shop);
        });
    }

    private function prepareAttributes(array $data, ?Shop $shop = null): array
    {
        if (isset($data['hero_banner']) && $data['hero_banner'] instanceof UploadedFile) {
            if ($shop?->hero_banner && Storage::disk('public')->exists($shop->hero_banner)) {
                Storage::disk('public')->delete($shop->hero_banner);
            }

            $data['hero_banner'] = $data['hero_banner']->store('shops', 'public');
        } else {
            unset($data['hero_banner']);
        }

        return $data;
    }
}
