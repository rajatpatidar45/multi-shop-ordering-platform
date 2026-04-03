<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopLegalPage extends Model
{
    public const TYPE_PRIVACY = 'privacy_policy';
    public const TYPE_TERMS = 'terms_and_conditions';

    protected $table = "shop_legal_pages";
    protected $fillable = [
        'shop_id',
        'type',
        'title',
        'content',
        'is_active',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function sections()
    {
        return $this->hasMany(ShopLegalPageSection::class)->orderBy('sort_order');
    }

    public static function types(): array
    {
        return [
            self::TYPE_PRIVACY,
            self::TYPE_TERMS,
        ];
    }

    public static function labels(): array
    {
        return [
            self::TYPE_PRIVACY => 'Privacy Policy ',
            self::TYPE_TERMS => 'Terms and Conditons',
        ];
    }

    public static function labelForType(string $type): string
    {
        return self::labels()[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    public function resolvedSections(): array
    {
        if ($this->relationLoaded('sections') ? $this->sections->isNotEmpty() : $this->sections()->exists()) {
            return $this->sections
                ->map(fn (ShopLegalPageSection $section) => [
                    'heading' => $section->heading,
                    'content' => $section->content ?? '',
                ])
                ->values()
                ->all();
        }

        return self::parseContentToSections($this->content);
    }

    public static function parseContentToSections(?string $content): array
    {
        $content = trim((string) $content);

        if ($content === '') {
            return [];
        }

        return collect(preg_split("/\r\n\r\n|\n\n/", $content) ?: [])
            ->map(function ($block) {
                $lines = preg_split("/\r\n|\n|\r/", trim((string) $block)) ?: [];
                $lines = array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== ''));

                if (empty($lines)) {
                    return null;
                }

                $heading = array_shift($lines);

                return [
                    'heading' => $heading,
                    'content' => implode("\n", $lines),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    public static function compileSectionsToContent(array $sections): ?string
    {
        $compiled = collect($sections)
            ->map(function ($section) {
                $heading = trim((string) ($section['heading'] ?? ''));
                $content = trim((string) ($section['content'] ?? ''));

                if ($heading === '') {
                    return null;
                }

                return trim($heading . "\n" . $content);
            })
            ->filter()
            ->implode("\n\n");

        return $compiled !== '' ? $compiled : null;
    }
}
