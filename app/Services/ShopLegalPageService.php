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
    /**
     * @var array<int, string>
     */
    private const ALLOWED_RICH_TEXT_TAGS = [
        'p',
        'br',
        'ul',
        'ol',
        'li',
        'strong',
        'b',
        'em',
        'i',
        'u',
        'a',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'blockquote',
    ];

    /**
     * @var array<string, array<int, string>>
     */
    private const ALLOWED_RICH_TEXT_ATTRIBUTES = [
        'a' => ['href', 'title', 'target', 'rel'],
    ];

    /**
     * @var array<int, string>
     */
    private const ALLOWED_URI_SCHEMES = ['http', 'https', 'mailto', 'tel'];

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
        $input = trim((string) $value);
        if ($input === '') {
            return '';
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previousUseInternalErrors = libxml_use_internal_errors(true);

        $wrappedHtml = '<div>' . $input . '</div>';
        $loaded = $dom->loadHTML(
            '<?xml encoding="utf-8" ?>' . $wrappedHtml,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previousUseInternalErrors);

        if (! $loaded) {
            return $this->fallbackSanitizeRichText($input);
        }

        $container = $dom->getElementsByTagName('div')->item(0);
        if (! $container instanceof \DOMElement) {
            return $this->fallbackSanitizeRichText($input);
        }

        $this->sanitizeRichTextNodeTree($container);

        $sanitized = '';
        foreach ($container->childNodes as $childNode) {
            $sanitized .= $dom->saveHTML($childNode);
        }

        return trim($sanitized);
    }

    private function sanitizeRichTextNodeTree(\DOMNode $node): void
    {
        for ($index = $node->childNodes->length - 1; $index >= 0; $index--) {
            $childNode = $node->childNodes->item($index);
            if (! $childNode instanceof \DOMNode) {
                continue;
            }

            if ($childNode->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($childNode);
                continue;
            }

            if ($childNode->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            if (! $childNode instanceof \DOMElement) {
                $node->removeChild($childNode);
                continue;
            }

            $tagName = strtolower($childNode->tagName);

            if (! in_array($tagName, self::ALLOWED_RICH_TEXT_TAGS, true)) {
                $this->unwrapDomElement($childNode);
                continue;
            }

            $this->sanitizeRichTextAttributes($childNode, $tagName);
            $this->sanitizeRichTextNodeTree($childNode);
        }
    }

    private function sanitizeRichTextAttributes(\DOMElement $element, string $tagName): void
    {
        $allowedAttributes = self::ALLOWED_RICH_TEXT_ATTRIBUTES[$tagName] ?? [];

        for ($index = $element->attributes->length - 1; $index >= 0; $index--) {
            $attribute = $element->attributes->item($index);
            if (! $attribute instanceof \DOMAttr) {
                continue;
            }

            $attributeName = strtolower($attribute->name);
            if (! in_array($attributeName, $allowedAttributes, true)) {
                $element->removeAttributeNode($attribute);
                continue;
            }

            if ($tagName === 'a' && $attributeName === 'href') {
                $sanitizedHref = $this->sanitizeAnchorHref($attribute->value);
                if ($sanitizedHref === null) {
                    $element->removeAttribute('href');
                } else {
                    $element->setAttribute('href', $sanitizedHref);
                }
            }

            if ($tagName === 'a' && $attributeName === 'target') {
                $targetValue = trim(strtolower($attribute->value));
                if (! in_array($targetValue, ['_blank', '_self', '_parent', '_top'], true)) {
                    $element->removeAttribute('target');
                }
            }
        }

        if ($tagName === 'a' && strtolower((string) $element->getAttribute('target')) === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private function sanitizeAnchorHref(string $href): ?string
    {
        $trimmedHref = trim($href);
        if ($trimmedHref === '') {
            return null;
        }

        // Allow in-page anchors and site-relative links.
        if (str_starts_with($trimmedHref, '#') || str_starts_with($trimmedHref, '/')) {
            return $trimmedHref;
        }

        $scheme = parse_url($trimmedHref, PHP_URL_SCHEME);
        if (! is_string($scheme) || trim($scheme) === '') {
            return null;
        }

        $normalizedScheme = strtolower(trim($scheme));
        if (! in_array($normalizedScheme, self::ALLOWED_URI_SCHEMES, true)) {
            return null;
        }

        return $trimmedHref;
    }

    private function unwrapDomElement(\DOMElement $element): void
    {
        $parentNode = $element->parentNode;
        if (! $parentNode instanceof \DOMNode) {
            return;
        }

        while ($element->firstChild) {
            $parentNode->insertBefore($element->firstChild, $element);
        }

        $parentNode->removeChild($element);
    }

    private function fallbackSanitizeRichText(string $input): string
    {
        $allowedTags = '<p><br><ul><ol><li><strong><b><em><i><u><a><h1><h2><h3><h4><h5><h6><blockquote>';
        $cleaned = strip_tags($input, $allowedTags);
        $cleaned = preg_replace('/\son\w+=(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $cleaned);
        $cleaned = preg_replace('/href\s*=\s*("|\')\s*(?:javascript|data):.*?\1/i', 'href="#"', $cleaned);

        return trim((string) $cleaned);
    }
}
