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

    public function toggleStatus(Shop $shop, User $actor): Shop
    {
        return DB::transaction(function () use ($shop, $actor) {
            if ($actor->role !== Constants::USER_TYPE_SUPER_ADMIN) {
                throw new RuntimeException('You are not allowed to update this shop status.');
            }

            return $this->shopRepository->update($shop, [
                'is_active' => ! $shop->is_active,
            ]);
        });
    }

    private function prepareAttributes(array $data, ?Shop $shop = null): array
    {
        if (array_key_exists('domain_url', $data)) {
            $domainUrl = trim((string) $data['domain_url']);
            $data['domain_url'] = $domainUrl;
            $data['domain_host'] = $this->extractHostFromDomainUrl($domainUrl);
        }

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

    private function extractHostFromDomainUrl(string $domainUrl): ?string
    {
        $domainUrl = trim($domainUrl);
        if ($domainUrl === '') {
            return null;
        }

        $host = parse_url($domainUrl, PHP_URL_HOST);
        if (! is_string($host) || trim($host) === '') {
            $host = parse_url('//' . ltrim($domainUrl, '/'), PHP_URL_HOST);
        }

        if (! is_string($host) || trim($host) === '') {
            return null;
        }

        return strtolower(trim($host));
    }
}
