<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use App\Models\ProductOptionValue;
use App\Models\Shop;
use App\Models\ShopLegalPage;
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
            ['name' => 'Jumbo Lange Leemstraat', 'email' => 'lange-leemstraat@jumbo.local', 'domain_url' => 'https://jumbo-lange-leemstraat.local'],
            ['name' => 'Jumbo Deurne Lakborslei', 'email' => 'deurne-lakborslei@jumbo.local', 'domain_url' => 'https://jumbo-deurne-lakborslei.local'],
            ['name' => 'Jumbo Balen', 'email' => 'balen@jumbo.local', 'domain_url' => 'https://jumbo-balen.local'],
            ['name' => 'Jumbo Rumst', 'email' => 'rumst@jumbo.local', 'domain_url' => 'https://jumbo-rumst.local'],
            ['name' => 'Jumbo Rijkevorsel', 'email' => 'rijkevorsel@jumbo.local', 'domain_url' => 'https://jumbo-rijkevorsel.local'],
        ];

        $defaultLegalPages = [
            [
                'type' => ShopLegalPage::TYPE_PRIVACY,
                'title' => 'Privacybeleid',
                'content' => implode("\n\n", [
                    implode("\n", [
                        '1. Wie zijn wij?',
                        'Dit privacybeleid is van toepassing op de website en diensten van Jumbo Dilsen-Stokkem, gevestigd aan de Rijksweg 525, Dilsen-Stokkem. Wij zijn verantwoordelijk voor de verwerking van persoonsgegevens zoals beschreven in dit privacybeleid.',
                    ]),
                    implode("\n", [
                        '2. Welke gegevens verzamelen wij?',
                        'Bij het plaatsen van een bestelling verzamelen wij de volgende persoonsgegevens:',
                        '- Volledige naam',
                        '- E-mailadres',
                        '- Telefoonnummer (optioneel)',
                        '- Bestelgegevens (gekozen producten, opties, afhaalmoment)',
                        '- Betalingsstatus (via Stripe – wij slaan geen betaalkaartgegevens op)',
                    ]),
                    implode("\n", [
                        '3. Waarvoor gebruiken wij uw gegevens?',
                        '- Het verwerken en beheren van uw bestelling',
                        '- Het verzenden van een bevestigingsmail',
                        '- Contact opnemen bij vragen over uw bestelling',
                        '- Het verbeteren van onze dienstverlening',
                    ]),
                    implode("\n", [
                        '4. Hoe lang bewaren wij uw gegevens?',
                        'Wij bewaren uw persoonsgegevens niet langer dan strikt noodzakelijk is voor de doeleinden waarvoor ze zijn verzameld. Bestelgegevens worden maximaal 12 maanden na de ophaaldatum bewaard, tenzij een langere bewaartermijn wettelijk vereist is (bijv. voor boekhoudkundige doeleinden).',
                    ]),
                    implode("\n", [
                        '5. Delen wij uw gegevens met derden?',
                        'Wij delen uw gegevens enkel met derden wanneer dit noodzakelijk is voor de uitvoering van onze dienstverlening, zoals met Stripe voor de verwerking van betalingen. Wij verkopen uw gegevens nooit aan derden.',
                    ]),
                    implode("\n", [
                        '6. Uw rechten',
                        'U heeft het recht om uw persoonsgegevens in te kijken, te corrigeren of te laten verwijderen. U kunt ook bezwaar maken tegen het gebruik van uw gegevens of een beperking van de verwerking vragen.',
                    ]),
                    implode("\n", [
                        '7. Contact',
                        'Voor vragen over dit privacybeleid of over de verwerking van uw persoonsgegevens kunt u contact opnemen met de winkel.',
                    ]),
                ]),
            ],
            [
                'type' => ShopLegalPage::TYPE_TERMS,
                'title' => 'Algemene Voorwaarden',
                'content' => implode("\n\n", [
                    implode("\n", [
                        '1. Toepasselijkheid',
                        'Deze algemene voorwaarden zijn van toepassing op alle bestellingen die worden geplaatst via de website van Jumbo Dilsen-Stokkem, gevestigd aan de Rijksweg 525, Dilsen-Stokkem. Door het plaatsen van een bestelling gaat u akkoord met deze voorwaarden.',
                    ]),
                    implode("\n", [
                        '2. Aanbod en producten',
                        '- Ons aanbod omvat cadeaumanden en donutboxen die online besteld en in de winkel opgehaald kunnen worden.',
                        '- De inhoud van cadeaumanden kan licht variëren afhankelijk van beschikbaarheid. In dat geval wordt een gelijkwaardig alternatief aangeboden.',
                        '- Afbeeldingen op de website zijn indicatief en kunnen afwijken van het uiteindelijke product.',
                        '- Prijzen zijn inclusief BTW, tenzij anders vermeld.',
                    ]),
                    implode("\n", [
                        '3. Bestellen en betalen',
                        '- Een bestelling is definitief na ontvangst van de betaling via Stripe of na bevestiging van betaling in de winkel.',
                        '- Na succesvolle betaling ontvangt u een bevestigingsmail met de details van uw bestelling.',
                        '- Betaling geschiedt online via een beveiligde betaalomgeving (Stripe) of rechtstreeks in de winkel.',
                        '- Wij slaan geen betaalkaartgegevens op. Alle betalingen worden veilig verwerkt door Stripe.',
                    ]),
                    implode("\n", [
                        '4. Ophalen van bestellingen',
                        '- Bestellingen dienen opgehaald te worden op het gekozen moment of binnen het aangegeven afhaalvenster.',
                        '- Bij laattijdige ophaling kan de kwaliteit van verse producten niet worden gegarandeerd.',
                        '- Indien u verhinderd bent, vragen wij om zo snel mogelijk contact op te nemen met de winkel.',
                    ]),
                    implode("\n", [
                        '5. Annulatie en wijzigingen',
                        '- Bestellingen kunnen enkel gewijzigd of geannuleerd worden zolang de winkel de bestelling nog niet in verwerking heeft genomen.',
                        '- Voor maatwerk of verse producten kan annulatie worden geweigerd zodra de voorbereiding gestart is.',
                    ]),
                    implode("\n", [
                        '6. Aansprakelijkheid',
                        'Jumbo Dilsen-Stokkem is niet aansprakelijk voor indirecte schade, gevolgschade of schade die voortvloeit uit foutief gebruik van de website. Onze aansprakelijkheid blijft in elk geval beperkt tot het bedrag van de betreffende bestelling.',
                    ]),
                    implode("\n", [
                        '7. Contact',
                        'Voor vragen over uw bestelling of over deze algemene voorwaarden kunt u contact opnemen met de winkel.',
                    ]),
                ]),
            ],
        ];

        $defaultLegalPages = array_map(function (array $legalPageData) {
            $normalizedContent = str_replace(
                ['â€“', 'variÃ«ren'],
                ['-', 'variëren'],
                (string) $legalPageData['content']
            );

            $sections = ShopLegalPage::parseContentToSections($normalizedContent);

            return [
                ...$legalPageData,
                'content' => ShopLegalPage::compileSectionsToContent($sections),
                'sections' => $sections,
            ];
        }, $defaultLegalPages);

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
                    'domain_url' => $shopData['domain_url'],
                    'domain_host' => strtolower((string) parse_url($shopData['domain_url'], PHP_URL_HOST)),
                    'hero_banner' => 'https://jumbo-dilsen-stokkem.be/og-image.jpg',
                    'hero_heading' => 'Cadeaumanden',
                    'hero_description' => 'Bestel een prachtige cadeaumand en haal op in de winkel.',
                    'hero_button_text' => 'Bestel nu',
                    'is_active' => true,
                ]
            );

            foreach ($defaultLegalPages as $legalPageData) {
                $legalPage = ShopLegalPage::query()->updateOrCreate(
                    [
                        'shop_id' => $shop->id,
                        'type' => $legalPageData['type'],
                    ],
                    [
                        'title' => $legalPageData['title'],
                        'content' => $legalPageData['content'],
                        'is_active' => true,
                    ]
                );

                $legalPage->sections()->delete();

                foreach ($legalPageData['sections'] as $sectionIndex => $sectionData) {
                    $legalPage->sections()->create([
                        'heading' => $sectionData['heading'],
                        'content' => $sectionData['content'],
                        'sort_order' => $sectionIndex + 1,
                    ]);
                }
            }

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
