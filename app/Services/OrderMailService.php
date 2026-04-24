<?php

namespace App\Services;

use App\Jobs\SendOrderNotificationMailJob;
use App\Mail\OrderDynamicTemplateMail;
use App\Models\Order;
use App\Models\Shop;
use App\Models\ShopMailTemplate;
use Illuminate\Support\Facades\Mail;

class OrderMailService
{
    private const TEMPLATE_LOCALE = 'nl';

    public const EVENT_ORDER_PLACED = 'order_placed';
    public const EVENT_ORDER_STATUS_UPDATED = 'order_status_updated';

    public function queueOrderPlaced(int $orderId): void
    {
        SendOrderNotificationMailJob::dispatch($orderId, self::EVENT_ORDER_PLACED);
    }

    public function queueOrderStatusUpdated(int $orderId, string $oldStatus, string $newStatus): void
    {
        SendOrderNotificationMailJob::dispatch(
            $orderId,
            self::EVENT_ORDER_STATUS_UPDATED,
            $oldStatus,
            $newStatus
        );
    }

    public function send(int $orderId, string $eventType, ?string $oldStatus = null, ?string $newStatus = null): void
    {
        /** @var Order|null $order */
        $order = Order::query()
            ->with(['shop', 'items.options'])
            ->find($orderId);

        if (! $order) {
            return;
        }

        $recipient = trim((string) $order->customer_email);
        if ($recipient === '') {
            return;
        }

        [$subject, $html] = $this->buildMessage($order, $eventType, $oldStatus, $newStatus);

        Mail::to($recipient)->send(new OrderDynamicTemplateMail($subject, $html));
    }

    private function buildMessage(Order $order, string $eventType, ?string $oldStatus, ?string $newStatus): array
    {
        $shop = $order->shop;
        $template = $shop ? $this->resolveTemplate($shop, $eventType, $newStatus) : null;
        $fallbackSubject = $this->fallbackSubject($order, $eventType, $newStatus);
        $fallbackHtml = $this->fallbackHtml($order, $eventType, $oldStatus, $newStatus);

        $subjectTemplate = trim($this->getTemplateFieldForLocale($template, 'subject')) ?: $fallbackSubject;
        $htmlTemplate = trim($this->getTemplateFieldForLocale($template, 'html_content')) ?: $fallbackHtml;

        $subject = $this->replacePlaceholders(
            $subjectTemplate,
            $this->buildPlaceholderMap($order, $oldStatus, $newStatus, false)
        );
        $html = $this->replacePlaceholders(
            $htmlTemplate,
            $this->buildPlaceholderMap($order, $oldStatus, $newStatus, true)
        );

        return [
            trim($subject) !== '' ? $subject : $fallbackSubject,
            trim($html) !== '' ? $html : $fallbackHtml,
        ];
    }

    private function resolveTemplate(Shop $shop, string $eventType, ?string $newStatus): ?ShopMailTemplate
    {
        $candidateTypes = [];

        if ($eventType === self::EVENT_ORDER_PLACED) {
            $candidateTypes[] = self::EVENT_ORDER_PLACED;
        }

        if ($eventType === self::EVENT_ORDER_STATUS_UPDATED) {
            $statusKey = strtolower(trim((string) $newStatus));
            if ($statusKey !== '') {
                $candidateTypes[] = 'order_status_' . $statusKey;
            }
            $candidateTypes[] = self::EVENT_ORDER_STATUS_UPDATED;
        }

        $candidateTypes[] = strtolower(trim($eventType));
        $candidateTypes = array_values(array_unique(array_filter($candidateTypes)));

        foreach ($candidateTypes as $type) {
            $template = ShopMailTemplate::query()
                ->where('shop_id', $shop->id)
                ->where('is_active', true)
                ->where('type', $type)
                ->latest('id')
                ->first();

            if ($template) {
                return $template;
            }
        }

        return null;
    }

    private function buildPlaceholderMap(Order $order, ?string $oldStatus, ?string $newStatus, bool $forHtml): array
    {
        $itemsText = $this->buildOrderItemsText($order);
        $itemsHtml = $this->buildOrderItemsHtml($order);
        $statusLabel = ucfirst((string) ($newStatus ?: $order->status));
        $previousStatusLabel = $oldStatus ? ucfirst($oldStatus) : '';
        $shopName = (string) ($order->shop?->name ?? '');
        $customerName = (string) $order->customer_name;
        $firstName = trim(strtok(trim($customerName), ' '));
        if ($firstName === '') {
            $firstName = $customerName;
        }
        $pickupDate = (string) ($order->pickup_date ?? '');
        $pickupTime = (string) ($order->pickup_time ?? '');
        $pickupInfo = (string) ($order->pickup_info ?? '');
        $currency = $this->formatCurrency((float) $order->total_price);
        $createdAt = $order->created_at?->format('d M Y H:i') ?? '';

        $baseMap = [
            '{{shop_name}}' => $forHtml ? e($shopName) : $shopName,
            '{{customer_name}}' => $forHtml ? e($customerName) : $customerName,
            '{{customer_email}}' => $forHtml ? e((string) $order->customer_email) : (string) $order->customer_email,
            '{{customer_phone}}' => $forHtml ? e((string) $order->customer_phone) : (string) $order->customer_phone,
            '{{order_number}}' => $forHtml ? e((string) $order->order_number) : (string) $order->order_number,
            '{{order_status}}' => $forHtml ? e($statusLabel) : $statusLabel,
            '{{previous_order_status}}' => $forHtml ? e($previousStatusLabel) : $previousStatusLabel,
            '{{pickup_date}}' => $forHtml ? e($pickupDate) : $pickupDate,
            '{{pickup_time}}' => $forHtml ? e($pickupTime) : $pickupTime,
            '{{pickup_info}}' => $forHtml ? e($pickupInfo) : $pickupInfo,
            '{{order_total}}' => $forHtml ? e($currency) : $currency,
            '{{order_created_at}}' => $forHtml ? e($createdAt) : $createdAt,
            '{{payment_status}}' => $forHtml ? e((string) $order->payment_status) : (string) $order->payment_status,
            '{{order_items_text}}' => $forHtml ? nl2br(e($itemsText)) : $itemsText,
            '{{order_items_html}}' => $forHtml ? $itemsHtml : strip_tags($itemsHtml),
            '{{current_year}}' => (string) now()->year,
        ];

        $spaceWrappedMap = [];
        $squareBracketMap = [];
        foreach ($baseMap as $key => $value) {
            $tokenName = trim($key, '{}');
            $spaceWrappedMap['{{ ' . $tokenName . ' }}'] = $value;
            $squareBracketMap['[' . $tokenName . ']'] = $value;
        }

        $legacyAliases = [
            '[first_name]' => $forHtml ? e($firstName) : $firstName,
            '[user_name]' => $forHtml ? e($customerName) : $customerName,
        ];

        return array_merge($baseMap, $spaceWrappedMap, $squareBracketMap, $legacyAliases);
    }

    private function replacePlaceholders(string $content, array $map): string
    {
        return strtr($content, $map);
    }

    private function getTemplateFieldForLocale(?ShopMailTemplate $template, string $field): string
    {
        if (! $template) {
            return '';
        }

        $translated = (string) $template->getTranslation($field, self::TEMPLATE_LOCALE, false);
        if (trim($translated) !== '') {
            return $translated;
        }

        $rawValue = $template->getRawOriginal($field);
        if (! is_string($rawValue) || $rawValue === '') {
            return '';
        }

        $decoded = json_decode($rawValue, true);
        if (is_array($decoded) && isset($decoded[self::TEMPLATE_LOCALE]) && is_string($decoded[self::TEMPLATE_LOCALE])) {
            return $decoded[self::TEMPLATE_LOCALE];
        }

        return $rawValue;
    }

    private function fallbackSubject(Order $order, string $eventType, ?string $newStatus): string
    {
        return match ($eventType) {
            self::EVENT_ORDER_PLACED => 'Je bestelling is geplaatst - ' . $order->order_number,
            self::EVENT_ORDER_STATUS_UPDATED => 'Update bestelling ' . $order->order_number . ': ' . ucfirst((string) ($newStatus ?: $order->status)),
            default => 'Bestelling update - ' . $order->order_number,
        };
    }

    private function fallbackHtml(Order $order, string $eventType, ?string $oldStatus, ?string $newStatus): string
    {
        $shopName = e((string) ($order->shop?->name ?? 'Onze shop'));
        $orderNumber = e((string) $order->order_number);
        $customerName = e((string) $order->customer_name);
        $pickupInfo = e((string) ($order->pickup_info ?? '-'));
        $total = e($this->formatCurrency((float) $order->total_price));
        $itemsHtml = $this->buildOrderItemsHtml($order);

        $statusBlock = '';
        if ($eventType === self::EVENT_ORDER_STATUS_UPDATED) {
            $from = e(ucfirst((string) ($oldStatus ?: '')));
            $to = e(ucfirst((string) ($newStatus ?: $order->status)));
            $statusBlock = "<p style=\"margin:0 0 12px;\">Status wijziging: <strong>{$from}</strong> naar <strong>{$to}</strong>.</p>";
        }

        $heading = $eventType === self::EVENT_ORDER_PLACED
            ? 'Je bestelling is ontvangen'
            : 'Update over je bestelling';

        return <<<HTML
<!doctype html>
<html>
<body style="margin:0;padding:20px;background:#f5f7fb;font-family:Arial,sans-serif;color:#1f2937;">
  <div style="max-width:680px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:10px;padding:20px;">
    <h2 style="margin:0 0 12px;color:#111827;">{$heading}</h2>
    <p style="margin:0 0 6px;">Hallo {$customerName},</p>
    <p style="margin:0 0 14px;">Bedankt voor je bestelling bij <strong>{$shopName}</strong>.</p>
    {$statusBlock}
    <p style="margin:0 0 6px;">Bestelnummer: <strong>{$orderNumber}</strong></p>
    <p style="margin:0 0 6px;">Pickup info: <strong>{$pickupInfo}</strong></p>
    <p style="margin:0 0 14px;">Totaal: <strong>{$total}</strong></p>
    <h3 style="margin:0 0 8px;font-size:16px;">Samenvatting</h3>
    {$itemsHtml}
  </div>
</body>
</html>
HTML;
    }

    private function buildOrderItemsHtml(Order $order): string
    {
        if ($order->items->isEmpty()) {
            return '<p style="margin:0;">Geen order items gevonden.</p>';
        }

        $rows = '';

        foreach ($order->items as $item) {
            $itemName = e((string) $item->product_name_snapshot);
            $qty = (int) $item->quantity;
            $lineTotal = e($this->formatCurrency((float) $item->line_total));
            $rows .= "<tr><td style=\"padding:8px;border-bottom:1px solid #e5e7eb;\">{$itemName} (x{$qty})</td><td style=\"padding:8px;text-align:right;border-bottom:1px solid #e5e7eb;\">{$lineTotal}</td></tr>";

            foreach ($item->options as $option) {
                $optName = e((string) ($option->option_value_name_snapshot ?: $option->text_value ?: '-'));
                $optPrice = e($this->formatCurrency((float) $option->price_impact));
                $rows .= "<tr><td style=\"padding:8px 8px 8px 24px;color:#4b5563;\">+ {$optName}</td><td style=\"padding:8px;text-align:right;color:#4b5563;\">{$optPrice}</td></tr>";
            }
        }

        return "<table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"border-collapse:collapse;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;\"><tbody>{$rows}</tbody></table>";
    }

    private function buildOrderItemsText(Order $order): string
    {
        if ($order->items->isEmpty()) {
            return 'Geen order items gevonden.';
        }

        $lines = [];
        foreach ($order->items as $item) {
            $lines[] = sprintf(
                '%s x%d - %s',
                (string) $item->product_name_snapshot,
                (int) $item->quantity,
                $this->formatCurrency((float) $item->line_total)
            );

            foreach ($item->options as $option) {
                $lines[] = sprintf(
                    '  + %s (%s)',
                    (string) ($option->option_value_name_snapshot ?: $option->text_value ?: '-'),
                    $this->formatCurrency((float) $option->price_impact)
                );
            }
        }

        return implode("\n", $lines);
    }

    private function formatCurrency(float $amount): string
    {
        return 'EUR ' . number_format($amount, 2);
    }
}
