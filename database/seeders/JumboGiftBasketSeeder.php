<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use App\Models\ProductOptionValue;
use App\Models\Shop;
use App\Models\SubCategory;
use Illuminate\Database\Seeder;

class JumboGiftBasketSeeder extends Seeder
{
    /**
     * Seed shops, categories, subcategories, and products from the live basket site.
     */
    public function run(): void
    {
        $shops = [
            ['name' => 'Jumbo Lange Leemstraat', 'email' => 'lange-leemstraat@jumbo.local'],
            ['name' => 'Jumbo Deurne Lakborslei', 'email' => 'deurne-lakborslei@jumbo.local'],
            ['name' => 'Jumbo Balen', 'email' => 'balen@jumbo.local'],
            ['name' => 'Jumbo Rumst', 'email' => 'rumst@jumbo.local'],
            ['name' => 'Jumbo Rijkevorsel', 'email' => 'rijkevorsel@jumbo.local'],
        ];

        $catalog = [
            [
                'name' => 'Cadeaumanden',
                'sort_order' => 1,
                'subcategories' => [
                    [
                        'name' => 'Standaard',
                        'sort_order' => 1,
                        'products' => [
                            [
                                'name' => 'Luxe ontbijtmand',
                                'price' => 29.50,
                                'short_description' => 'Een luxueuze cadeaumand met verfijnde producten. Ideaal als extra speciaal cadeau of om samen van te genieten.',
                                'content' => implode("\n", [
                                    '2x verse sinaasappelsap (250ml)',
                                    '1 fles cava',
                                    '2 plastic champagneglazen',
                                    '6 verse koffiekoeken (croissant & chocoladebroodje)',
                                    '4 verse broodjes (tijgerbol & keizerbroodje)',
                                    'Blauwe en witte druiven',
                                    "Mini beleg assortiment: chocopasta, honing, hagelslag & confituur (mini's)",
                                    '4 sneetjes kaas',
                                    '4 sneetjes parmaham',
                                    '4 sneetjes runderfilet exclusief',
                                    '4 sneetjes zalm',
                                    '6 sneetjes vers afgebakken ontbijtspek',
                                ]),
                                'image' => 'https://aawfnaktmrgbtjcgupam.supabase.co/storage/v1/object/public/basket-images/ddd6b2cf-351a-47ca-8e74-3c0a99bfa610/1774082997578.jpg?t=1774082997578',
                                'pickup_start_date' => null,
                                'pickup_end_date' => null,
                                'options' => [
                                    ['name' => 'Vers geperst sinaasappelsap (1,5L)', 'price_impact' => 1.99],
                                ],
                            ],
                            [
                                'name' => 'Ontbijtmand',
                                'price' => 24.50,
                                'short_description' => 'Een gezellige ontbijtmand gevuld met lekkere verse producten voor een smakelijk ontbijt of lunch. Perfect om iemand mee te verrassen.',
                                'content' => implode("\n", [
                                    '2x vers sinaasappelsap (250ml)',
                                    '1 flesje cava',
                                    '4 verse koffiekoeken (croissant & chocoladebroodje)',
                                    '4 verse broodjes (tijgerbol & keizerbroodje)',
                                    'Blauwe en witte druiven',
                                    'Mini beleg assortiment: chocopasta, honing, hagelslag & confituur',
                                    '4 sneetjes kaas',
                                    '4 sneetjes parmaham',
                                    '4 sneetjes rundvlees',
                                    '2 eieren',
                                    '2 potjes yoghurt',
                                ]),
                                'image' => 'https://aawfnaktmrgbtjcgupam.supabase.co/storage/v1/object/public/basket-images/fd2177c0-8253-45ad-a0be-5ea96619e091/1774082955920.jpg?t=1774082955920',
                                'pickup_start_date' => null,
                                'pickup_end_date' => null,
                                'options' => [
                                    ['name' => 'Vers geperst sinaasappelsap (1,5L)', 'price_impact' => 1.99],
                                    ['name' => 'Vers afgebakken ontbijtspek', 'price_impact' => 2.00],
                                    ['name' => '4 plakjes zalm', 'price_impact' => 2.00],
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Seizoens',
                        'sort_order' => 2,
                        'products' => [
                            [
                                'name' => 'Ontbijt Paasmand voor volwassenen',
                                'price' => 24.50,
                                'short_description' => 'Paasmand voor volwassenen',
                                'content' => implode("\n", [
                                    '2x vers sinaasappelsap (250ml)',
                                    'Chocolade in teken van Pasen',
                                    '2 gekleurde eieren',
                                    '4 verse koffiekoeken (croissant & chocoladebroodje)',
                                    '4 verse broodjes (tijgerbol & keizerbroodje)',
                                    'Blauwe en witte druiven',
                                    'Mini beleg assortiment: chocopasta, honing, hagelslag & confituur',
                                    '4 sneetjes kaas',
                                    '4 sneetjes parmaham',
                                    '4 sneetjes rundvlees',
                                    '4 plakjes zalm',
                                    '2 potjes yoghurt',
                                    '2 potjes muesli',
                                ]),
                                'image' => 'https://aawfnaktmrgbtjcgupam.supabase.co/storage/v1/object/public/basket-images/6036c83c-3de9-4dac-b3bc-4fd8063e65e0/1774082936952.jpg?t=1774082936952',
                                'pickup_start_date' => '2026-04-04',
                                'pickup_end_date' => '2026-04-06',
                                'options' => [
                                    ['name' => 'Vers geperst sinaasappelsap (1,5L)', 'price_impact' => 1.99],
                                    ['name' => 'Vers afgebakken ontbijtspek', 'price_impact' => 2.00],
                                ],
                            ],
                            [
                                'name' => 'Ontbijt Paasmand voor kinderen',
                                'price' => 24.50,
                                'short_description' => 'Paasmand speciaal voor kinderen',
                                'content' => implode("\n", [
                                    '2x vers sinaasappelsap (250ml)',
                                    '2x plastic champagneglazen',
                                    '1 fles jumbo kinder bubbels',
                                    'Chocolade in teken van Pasen',
                                    '2 gekleurde eieren',
                                    '4 verse koffiekoeken (chocoladebroodje & chocoladepuddingbroodje)',
                                    '2 verse broodjes (sandwich)',
                                    '2 verse croissantjes',
                                    'Blauwe en witte druiven',
                                    'Mini beleg assortiment: chocopasta, honing, hagelslag & confituur',
                                    '4 sneetjes kaas',
                                    '4 sneetjes parmaham',
                                    '4 sneetjes rundvlees',
                                    '2 potjes yoghurt',
                                ]),
                                'image' => 'https://aawfnaktmrgbtjcgupam.supabase.co/storage/v1/object/public/basket-images/70ef84b2-ad7e-4f32-ac5b-833e3aa03ce7/1774082910447.jpg?t=1774082910447',
                                'pickup_start_date' => '2026-04-04',
                                'pickup_end_date' => '2026-04-06',
                                'options' => [
                                    ['name' => 'Vers geperst sinaasappelsap (1,5L)', 'price_impact' => 1.99],
                                    ['name' => 'Vers afgebakken ontbijtspek', 'price_impact' => 2.00],
                                    ['name' => '4 sneetjes zalm', 'price_impact' => 2.00],
                                ],
                            ],
                            [
                                'name' => 'Luxe Paasontbijtmand',
                                'price' => 29.50,
                                'short_description' => 'Een luxueuze paasmand met verfijnde producten.',
                                'content' => implode("\n", [
                                    '2x vers sinaasappelsap (250ml)',
                                    '1 fles cava',
                                    '2x plastic champagneglazen',
                                    '1 chocolade paashaas',
                                    '2 gekleurde eieren',
                                    '4 verse koffiekoeken (croissant & chocoladebroodje)',
                                    '4 verse broodjes (tijgerbol & keizerbroodje)',
                                    'Blauwe en witte druiven',
                                    'Mini beleg assortiment: chocopasta, honing, hagelslag & confituur',
                                    '4 sneetjes kaas',
                                    '4 sneetjes parmaham',
                                    '4 sneetjes rundvlees',
                                    '6 sneetjes vers afgebakken ontbijtspek',
                                    '2 potjes yoghurt',
                                    '2 potjes muesli',
                                ]),
                                'image' => 'https://aawfnaktmrgbtjcgupam.supabase.co/storage/v1/object/public/basket-images/5832ee8b-be78-4b87-ba03-f37627f409d8/1774082947255.jpg?t=1774082947255',
                                'pickup_start_date' => '2026-04-04',
                                'pickup_end_date' => '2026-04-06',
                                'options' => [
                                    ['name' => 'Vers geperst sinaasappelsap (1,5L)', 'price_impact' => 1.99],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($shops as $shopData) {
            $shop = Shop::query()->updateOrCreate(
                ['name' => $shopData['name']],
                [
                    'email' => $shopData['email'],
                    'hero_banner' => 'https://jumbo-dilsen-stokkem.be/og-image.jpg',
                    'hero_heading' => 'Cadeaumanden',
                    'hero_description' => 'Bestel een prachtige cadeaumand en haal op in de winkel.',
                    'hero_button_text' => 'Bestel nu',
                    'is_active' => true,
                ]
            );

            foreach ($catalog as $categoryData) {
                $category = Category::query()->updateOrCreate(
                    [
                        'shop_id' => $shop->id,
                        'name' => $categoryData['name'],
                    ],
                    [
                        'sort_order' => $categoryData['sort_order'],
                        'is_active' => true,
                    ]
                );

                $productSortOrder = 1;

                foreach ($categoryData['subcategories'] as $subcategoryData) {
                    $subcategory = SubCategory::query()->updateOrCreate(
                        [
                            'shop_id' => $shop->id,
                            'category_id' => $category->id,
                            'name' => $subcategoryData['name'],
                        ],
                        [
                            'sort_order' => $subcategoryData['sort_order'],
                            'is_active' => true,
                        ]
                    );

                    foreach ($subcategoryData['products'] as $productData) {
                        $product = Product::query()->updateOrCreate(
                            [
                                'shop_id' => $shop->id,
                                'subcategory_id' => $subcategory->id,
                                'name' => $productData['name'],
                            ],
                            [
                                'price' => $productData['price'],
                                'short_description' => $productData['short_description'],
                                'content' => $productData['content'],
                                'image' => $productData['image'],
                                'pickup_start_date' => $productData['pickup_start_date'],
                                'pickup_end_date' => $productData['pickup_end_date'],
                                'sort_order' => $productSortOrder++,
                                'is_active' => true,
                            ]
                        );

                        $optionGroup = ProductOptionGroup::query()->updateOrCreate(
                            [
                                'shop_id' => $shop->id,
                                'product_id' => $product->id,
                                'name' => 'Extra opties',
                            ],
                            [
                                'type' => 'checkbox',
                                'is_required' => false,
                                'sort_order' => 1,
                            ]
                        );

                        foreach ($productData['options'] as $optionIndex => $optionData) {
                            ProductOptionValue::query()->updateOrCreate(
                                [
                                    'shop_id' => $shop->id,
                                    'option_group_id' => $optionGroup->id,
                                    'name' => $optionData['name'],
                                ],
                                [
                                    'price_impact' => $optionData['price_impact'],
                                    'sort_order' => $optionIndex + 1,
                                ]
                            );
                        }
                    }
                }
            }
        }
    }
}
