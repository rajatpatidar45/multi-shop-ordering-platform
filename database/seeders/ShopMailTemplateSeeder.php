<?php

namespace Database\Seeders;

use App\Models\Shop;
use App\Models\ShopMailTemplate;
use Illuminate\Database\Seeder;

class ShopMailTemplateSeeder extends Seeder
{
    /**
     * Seed default mail templates for each shop.
     */
    public function run(): void
    {
        $shops = Shop::query()->select(['id'])->get();

        foreach ($shops as $shop) {
            foreach ($this->buildTemplates() as $template) {
                ShopMailTemplate::query()->firstOrCreate(
                    [
                        'shop_id' => (int) $shop->id,
                        'type' => $template['type'],
                    ],
                    [
                        'name' => $template['name'],
                        'subject' => $template['subject'],
                        'content' => $template['content'],
                        'html_content' => $template['html_content'],
                        'gp_data' => '{}',
                        'is_active' => true,
                    ]
                );
            }
        }
    }

    /**
     * @return array<int, array{name: string, type: string, subject: string, content: string, html_content: string}>
     */
    private function buildTemplates(): array
    {
        $templates = [
            [
                'name' => 'Order Placed',
                'type' => 'order_placed',
                'subject' => 'Bestelling ontvangen - {{order_number}}',
                'heading' => 'Je bestelling is ontvangen',
                'message' => 'Bedankt voor je bestelling bij {{shop_name}}.',
            ],
            [
                'name' => 'Order Status Updated',
                'type' => 'order_status_updated',
                'subject' => 'Update bestelling {{order_number}} - {{order_status}}',
                'heading' => 'Update over je bestelling',
                'message' => 'De status van je bestelling is bijgewerkt.',
            ],
        ];

        $statusTemplates = [
            'pending' => 'Je bestelling staat in de wachtrij',
            'confirmed' => 'Je bestelling is bevestigd',
            'processing' => 'Je bestelling wordt verwerkt',
            'preparing' => 'Je bestelling wordt voorbereid',
            'ready' => 'Je bestelling staat klaar',
            'completed' => 'Je bestelling is afgerond',
            'cancelled' => 'Je bestelling is geannuleerd',
        ];

        foreach ($statusTemplates as $status => $statusHeading) {
            $templates[] = [
                'name' => 'Order Status ' . ucfirst($status),
                'type' => 'order_status_' . $status,
                'subject' => 'Bestelling {{order_number}} - ' . ucfirst($status),
                'heading' => $statusHeading,
                'message' => 'Dit is een update over je bestelling met nummer {{order_number}}.',
            ];
        }

        return array_map(function (array $template): array {
            return [
                'name' => $template['name'],
                'type' => $template['type'],
                'subject' => $template['subject'],
                'content' => $this->buildMjmlContent($template['heading'], $template['message']),
                'html_content' => $this->buildHtmlContent($template['heading'], $template['message']),
            ];
        }, $templates);
    }

    private function buildMjmlContent(string $heading, string $message): string
    {
        return <<<MJML
<mjml>
  <mj-body background-color="#f5f7fb">
    <mj-section padding="20px">
      <mj-column background-color="#ffffff" border-radius="8px" padding="20px">
        <mj-text font-size="22px" font-weight="700" color="#111827">{$heading}</mj-text>
        <mj-text color="#1f2937" font-size="15px">Hallo {{customer_name}},</mj-text>
        <mj-text color="#374151" font-size="14px">{$message}</mj-text>
        <mj-text color="#374151" font-size="14px">Bestelnummer: <strong>{{order_number}}</strong></mj-text>
        <mj-text color="#374151" font-size="14px">Status: <strong>{{order_status}}</strong></mj-text>
        <mj-text color="#374151" font-size="14px">Afhaalinfo: <strong>{{pickup_info}}</strong></mj-text>
        <mj-text color="#374151" font-size="14px">Totaal: <strong>{{order_total}}</strong></mj-text>
        <mj-divider border-color="#e5e7eb" />
        <mj-text color="#111827" font-size="16px" font-weight="600">Besteloverzicht</mj-text>
        <mj-raw>{{order_items_html}}</mj-raw>
      </mj-column>
    </mj-section>
  </mj-body>
</mjml>
MJML;
    }

    private function buildHtmlContent(string $heading, string $message): string
    {
        return <<<HTML
<!doctype html>
<html>
<body style="margin:0;padding:20px;background:#f5f7fb;font-family:Arial,sans-serif;color:#1f2937;">
  <div style="max-width:680px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:10px;padding:20px;">
    <h2 style="margin:0 0 12px;color:#111827;">{$heading}</h2>
    <p style="margin:0 0 8px;">Hallo {{customer_name}},</p>
    <p style="margin:0 0 12px;">{$message}</p>
    <p style="margin:0 0 6px;">Bestelnummer: <strong>{{order_number}}</strong></p>
    <p style="margin:0 0 6px;">Status: <strong>{{order_status}}</strong></p>
    <p style="margin:0 0 6px;">Afhaalinfo: <strong>{{pickup_info}}</strong></p>
    <p style="margin:0 0 12px;">Totaal: <strong>{{order_total}}</strong></p>
    <h3 style="margin:0 0 8px;font-size:16px;">Besteloverzicht</h3>
    {{order_items_html}}
  </div>
</body>
</html>
HTML;
    }
}

