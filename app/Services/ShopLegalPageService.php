<?php

namespace App\Services;

use App\Interfaces\ShopLegalPageRepositoryInterface;
use App\Models\Shop;
use App\Models\ShopLegalPage;
use App\Models\User;
use App\Utils\Constants;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ShopLegalPageService
{
    public function __construct(
        private readonly ShopLegalPageRepositoryInterface $shopLegalPageRepository
    ) {
    }

    public function findOrCreateForShopAndType(Shop $shop, string $type): ShopLegalPage
    {
        $legalPage = $this->shopLegalPageRepository->findByShopAndType((int) $shop->id, $type);

        if ($legalPage) {
            return $legalPage;
        }

        return $this->shopLegalPageRepository->create([
            'shop_id' => $shop->id,
            'type' => $type,
            'title' => ShopLegalPage::labelForType($type),
            'content' => null,
            'is_active' => true,
        ])->load('sections');
    }

    public function update(ShopLegalPage $legalPage, array $data, User $actor): ShopLegalPage
    {
        return DB::transaction(function () use ($legalPage, $data, $actor) {
            $this->guardAccess($legalPage, $actor);

            $sections = collect($data['sections'] ?? [])
                ->map(function ($section) {
                    return [
                        'heading' => $this->sanitizeText($section['heading'] ?? ''),
                        'content' => $this->sanitizeRichText($section['content'] ?? ''),
                    ];
                })
                ->filter(fn ($section) => $section['heading'] !== '')
                ->values()
                ->all();

            $legalPage = $this->shopLegalPageRepository->update($legalPage, [
                'title' => $this->sanitizeText($data['title'] ?? $legalPage->title),
                'content' => ShopLegalPage::compileSectionsToContent($sections),
                'is_active' => (bool) ($data['is_active'] ?? false),
            ]);

            $legalPage->sections()->delete();

            foreach ($sections as $index => $section) {
                $legalPage->sections()->create([
                    'heading' => $section['heading'],
                    'content' => $section['content'],
                    'sort_order' => $index + 1,
                ]);
            }

            return $legalPage->refresh()->load('sections');
        });
    }

    private function guardAccess(ShopLegalPage $legalPage, User $actor): void
    {
        if ($actor->role === Constants::USER_TYPE_SUPER_ADMIN) {
            return;
        }

        if ($actor->role !== Constants::USER_TYPE_SHOP_ADMIN || (int) $actor->shop_id !== (int) $legalPage->shop_id) {
            throw new RuntimeException('You are not allowed to update this legal page.');
        }
    }

    private function sanitizeText(?string $value): string
    {
        return trim(strip_tags((string) $value));
    }

    private function sanitizeRichText(?string $value): string
    {
        $allowedTags = '<p><br><ul><ol><li><strong><b><em><i><u><a><h1><h2><h3><h4><h5><h6><blockquote>';
        $cleaned = strip_tags((string) $value, $allowedTags);

        $cleaned = preg_replace('/\son\w+="[^"]*"/i', '', $cleaned);
        $cleaned = preg_replace("/\son\w+='[^']*'/i", '', $cleaned);
        $cleaned = preg_replace('/href\s*=\s*"javascript:[^"]*"/i', 'href="#"', $cleaned);
        $cleaned = preg_replace("/href\s*=\s*'javascript:[^']*'/i", "href='#'", $cleaned);
        $cleaned = preg_replace('/href\s*=\s*"data:[^"]*"/i', 'href="#"', $cleaned);
        $cleaned = preg_replace("/href\s*=\s*'data:[^']*'/i", "href='#'", $cleaned);

        return trim($cleaned);
    }
}
