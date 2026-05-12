<?php

namespace App\Services;

use App\Jobs\SendOrderNotificationMailJob;
use App\Mail\OrderDynamicTemplateMail;
use App\Models\Order;
use App\Models\Shop;
use App\Models\ShopMailTemplate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderMailService
{
    private const TEMPLATE_LOCALE = 'nl';

    public const EVENT_ORDER_PLACED = 'order_placed';
    public const EVENT_ORDER_STATUS_UPDATED = 'order_status_updated';

    public function queueOrderPlaced(int $orderId): void
    {
        Log::info('Queueing order placed mail', [
            'order_id' => $orderId,
            'event_type' => self::EVENT_ORDER_PLACED,
        ]);
        SendOrderNotificationMailJob::dispatch($orderId, self::EVENT_ORDER_PLACED)
            ->onQueue('mail');
    }

    public function queueOrderStatusUpdated(int $orderId, string $oldStatus, string $newStatus): void
    {
        Log::info('Queueing order status updated mail', [
            'order_id' => $orderId,
            'event_type' => self::EVENT_ORDER_STATUS_UPDATED,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
        ]);
        SendOrderNotificationMailJob::dispatch(
            $orderId,
            self::EVENT_ORDER_STATUS_UPDATED,
            $oldStatus,
            $newStatus
        )->onQueue('mail');
    }

    public function send(int $orderId, string $eventType, ?string $oldStatus = null, ?string $newStatus = null): void
    {
        /** @var Order|null $order */
        $order = Order::query()
            ->with(['shop.shopAdmin', 'items.options'])
            ->find($orderId);

        if (! $order) {
            return;
        }

        $customerRecipient = trim((string) $order->customer_email);
        if ($customerRecipient !== '') {
            [$subject, $html] = $this->buildMessage($order, $eventType, $oldStatus, $newStatus);
            $resolvedTemplate = $this->resolveTemplate($order->shop, $eventType, $newStatus);

            Log::info('Order mail template resolved', [
                'order_id' => (int) $order->id,
                'order_number' => (string) $order->order_number,
                'shop_id' => (int) $order->shop_id,
                'recipient' => $customerRecipient,
                'event_type' => $eventType,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'resolved_template_id' => $resolvedTemplate?->id,
                'resolved_template_type' => $resolvedTemplate?->type,
                'subject_preview' => mb_substr((string) $subject, 0, 120),
            ]);

            Mail::to($customerRecipient)->send(new OrderDynamicTemplateMail($subject, $html));
        }

        if ($eventType !== self::EVENT_ORDER_PLACED || ! $order->shop) {
            return;
        }

        $adminRecipient = $this->shopAdminRecipientForShop($order->shop);
        if (! $adminRecipient) {
            return;
        }

        [$adminSubject, $adminHtml] = $this->buildMessage(
            $order,
            $eventType,
            $oldStatus,
            $newStatus,
            'admin_new_order_mail'
        );
        $adminTemplate = $this->resolveTemplate($order->shop, $eventType, $newStatus, 'admin_new_order_mail');

        Log::info('Admin order mail template resolved', [
            'order_id' => (int) $order->id,
            'order_number' => (string) $order->order_number,
            'shop_id' => (int) $order->shop_id,
            'recipient' => $adminRecipient,
            'event_type' => $eventType,
            'resolved_template_id' => $adminTemplate?->id,
            'resolved_template_type' => $adminTemplate?->type,
            'subject_preview' => mb_substr((string) $adminSubject, 0, 120),
        ]);

        Mail::to($adminRecipient)->send(new OrderDynamicTemplateMail($adminSubject, $adminHtml));
    }

    private function buildMessage(
        Order $order,
        string $eventType,
        ?string $oldStatus,
        ?string $newStatus,
        ?string $forcedTemplateType = null
    ): array
    {
        $shop = $order->shop;
        $template = $shop ? $this->resolveTemplate($shop, $eventType, $newStatus, $forcedTemplateType) : null;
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

    private function resolveTemplate(
        Shop $shop,
        string $eventType,
        ?string $newStatus,
        ?string $forcedTemplateType = null
    ): ?ShopMailTemplate
    {
        $candidateTypes = [];

        $forcedTemplateType = strtolower(trim((string) $forcedTemplateType));
        if ($forcedTemplateType !== '') {
            $candidateTypes[] = $forcedTemplateType;
        }

        if ($eventType === self::EVENT_ORDER_PLACED) {
            $candidateTypes[] = self::EVENT_ORDER_PLACED;
            $candidateTypes[] = 'order_status_' . \App\Enums\OrderStatus::PENDING->value;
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

    private function shopAdminRecipientForShop(Shop $shop): ?string
    {
        $shop->loadMissing('shopAdmin');
        $shopAdminEmail = trim((string) data_get($shop, 'shopAdmin.email', ''));
        if ($shopAdminEmail !== '' && filter_var($shopAdminEmail, FILTER_VALIDATE_EMAIL)) {
            return strtolower($shopAdminEmail);
        }

        $shopEmail = trim((string) data_get($shop, 'email', ''));
        if ($shopEmail !== '' && filter_var($shopEmail, FILTER_VALIDATE_EMAIL)) {
            return strtolower($shopEmail);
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
        $pickupDateTime = $this->formatPickupDateTime($pickupDate, $pickupTime);
        $pickupInfo = (string) ($order->pickup_info ?? '');
        $currency = $this->formatCurrency((float) $order->total_price);
        $createdAt = $order->created_at?->format('d M Y H:i') ?? '';
        $shopPhone = (string) ($order->shop?->phone ?? '');
        $shopEmail = (string) ($order->shop?->email ?? '');
        $shopAddress = (string) ($order->shop?->address ?? '');
        $detailedItemsHtml = $this->buildOrderItemsDetailedHtml($order);
        $detailedItemsText = $this->buildOrderItemsDetailedText($order);

        $baseMap = [
            '{{shop_name}}' => $forHtml ? e($shopName) : $shopName,
            '{{shop_phone}}' => $forHtml ? e($shopPhone) : $shopPhone,
            '{{shop_email}}' => $forHtml ? e($shopEmail) : $shopEmail,
            '{{shop_address}}' => $forHtml ? e($shopAddress) : $shopAddress,
            '{{customer_name}}' => $forHtml ? e($customerName) : $customerName,
            '{{customer_email}}' => $forHtml ? e((string) $order->customer_email) : (string) $order->customer_email,
            '{{customer_phone}}' => $forHtml ? e((string) $order->customer_phone) : (string) $order->customer_phone,
            '{{order_number}}' => $forHtml ? e('# ' . (string) $order->order_number) : '# ' . (string) $order->order_number,
            '{{order_status}}' => $forHtml ? e($statusLabel) : $statusLabel,
            '{{previous_order_status}}' => $forHtml ? e($previousStatusLabel) : $previousStatusLabel,
            '{{pickup_date}}' => $forHtml ? e($pickupDate) : $pickupDate,
            '{{pickup_time}}' => $forHtml ? e($pickupTime) : $pickupTime,
            '{{pickup_datetime}}' => $forHtml ? e($pickupDateTime) : $pickupDateTime,
            '{{pickup_info}}' => $forHtml ? e($pickupInfo) : $pickupInfo,
            '{{order_total}}' => $forHtml ? e($currency) : $currency,
            '{{order_created_at}}' => $forHtml ? e($createdAt) : $createdAt,
            '{{payment_status}}' => $forHtml ? e((string) $order->payment_status) : (string) $order->payment_status,
            '{{order_items_text}}' => $forHtml ? nl2br(e($itemsText)) : $itemsText,
            '{{order_items_html}}' => $forHtml ? $itemsHtml : strip_tags($itemsHtml),
            '{{order_items_detailed_text}}' => $forHtml ? nl2br(e($detailedItemsText)) : $detailedItemsText,
            '{{order_items_detailed_html}}' => $forHtml ? $detailedItemsHtml : strip_tags($detailedItemsHtml),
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

    private function buildOrderItemsDetailedHtml(Order $order): string
    {
        if ($order->items->isEmpty()) {
            return '<p style="margin:0;">No order items found.</p>';
        }

        $blocks = '';
        foreach ($order->items as $item) {
            $itemName = e((string) $item->product_name_snapshot);
            $qty = max(1, (int) $item->quantity);
            $qtyLabel = str_pad((string) $qty, 2, '0', STR_PAD_LEFT);
            $basePrice = (float) $item->base_price;
            $baseTotal = $basePrice * $qty;
            $itemTotal = (float) $item->line_total;
            $extrasPerItem = (float) $item->options->sum('price_impact');
            $extrasTotal = $extrasPerItem * $qty;
            $productType = strtolower((string) $item->product_type_snapshot) === 'rent' ? 'Rent' : 'Sale';
            $scheduleLabel = $productType === 'Rent'
                ? trim((string) optional($item->rent_start_date)->format('Y-m-d') . ' - ' . (string) optional($item->rent_end_date)->format('Y-m-d'), ' -')
                : $this->formatPickupDateTime((string) ($order->pickup_date ?? ''), (string) ($order->pickup_time ?? ''));

            $optionLines = '';
            foreach ($item->options as $option) {
                $optionLabel = (string) ($option->option_value_name_snapshot ?: $option->text_value ?: '-');
                $optionLines .= '
                    <tr>
                        <td style="padding:0 16px 8px;color:#111827;font-size:12px;line-height:1.45;">
                            <strong>+ ' . e($optionLabel) . ' : </strong> ' . e($this->formatCurrency((float) $option->price_impact)) . '
                        </td>
                    </tr>
                ';
            }

            $blocks .= '
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:0 0 0px;background:#ffffff;">
                    <tbody>
                        <tr><td style="padding:14px 16px 8px;font-weight:700;color:#111827;font-size:16px;font-family:Arial,Helvetica,sans-serif;">' . $itemName . '</td></tr>
                        <tr><td style="padding:0 16px 8px;color:#111827;font-size:12px;line-height:1.45;"><strong>Qty : </strong> ' . $qtyLabel . '</td></tr>
                        <tr><td style="padding:0 16px 8px;color:#111827;font-size:12px;line-height:1.45;"><strong>Type : </strong> ' . e($productType) . '</td></tr>
                        <tr><td style="padding:0 16px 8px;color:#111827;font-size:12px;line-height:1.45;"><strong>Base price : </strong> ' . e($this->formatCurrency($basePrice)) . '</td></tr>
                        <tr><td style="padding:0 16px 8px;color:#111827;font-size:12px;line-height:1.45;"><strong>' . ($productType === 'Rent' ? 'Rental period' : 'Pickup') . ' : </strong> ' . e($scheduleLabel !== '' ? $scheduleLabel : '-') . '</td></tr>
                        ' . $optionLines . '
                        <tr><td style="padding:0 16px 10px;color:#111827;font-size:12px;line-height:1.45;"><strong>Extras per item : </strong> ' . e($this->formatCurrency($extrasPerItem)) . '</td></tr>
                        <tr><td style="border-top:1px dashed #b8c0cc;padding:10px 16px 8px;color:#111827;font-size:12px;line-height:1.45;"><strong>Base total (' . $qty . ' x ' . e($this->formatCurrency($basePrice)) . ') : </strong> ' . e($this->formatCurrency($baseTotal)) . '</td></tr>
                        <tr><td style="padding:0 16px 10px;color:#111827;font-size:12px;line-height:1.45;"><strong>Extras total (' . $qty . ' x ' . e($this->formatCurrency($extrasPerItem)) . ') : </strong> ' . e($this->formatCurrency($extrasTotal)) . '</td></tr>
                        <tr><td style="background:#5f7fbd;color:#ffffff;padding:9px 16px;font-size:11px;line-height:1.4;">item total : ' . e($this->formatCurrency($itemTotal)) . '</td></tr>
                    </tbody>
                </table>
            ';
        }

        return $blocks;
    }

    private function buildOrderItemsDetailedText(Order $order): string
    {
        if ($order->items->isEmpty()) {
            return 'No order items found.';
        }

        $lines = [];
        foreach ($order->items as $item) {
            $qty = max(1, (int) $item->quantity);
            $basePrice = (float) $item->base_price;
            $baseTotal = $basePrice * $qty;
            $itemTotal = (float) $item->line_total;
            $extrasPerItem = (float) $item->options->sum('price_impact');
            $extrasTotal = $extrasPerItem * $qty;
            $productType = strtolower((string) $item->product_type_snapshot) === 'rent' ? 'Rent' : 'Sale';
            $scheduleLabel = $productType === 'Rent'
                ? trim((string) optional($item->rent_start_date)->format('Y-m-d') . ' - ' . (string) optional($item->rent_end_date)->format('Y-m-d'), ' -')
                : $this->formatPickupDateTime((string) ($order->pickup_date ?? ''), (string) ($order->pickup_time ?? ''));

            $lines[] = (string) $item->product_name_snapshot;
            $lines[] = 'Qty: ' . $qty;
            $lines[] = 'Type: ' . $productType;
            $lines[] = 'Base price: ' . $this->formatCurrency($basePrice);
            $lines[] = ($productType === 'Rent' ? 'Rental period: ' : 'Pickup: ') . ($scheduleLabel !== '' ? $scheduleLabel : '-');

            foreach ($item->options as $option) {
                $optionLabel = (string) ($option->option_value_name_snapshot ?: $option->text_value ?: '-');
                $lines[] = '+ ' . $optionLabel . ': ' . $this->formatCurrency((float) $option->price_impact);
            }

            $lines[] = 'Base total: ' . $this->formatCurrency($baseTotal);
            $lines[] = 'Extras total: ' . $this->formatCurrency($extrasTotal);
            $lines[] = 'Item total: ' . $this->formatCurrency($itemTotal);
            $lines[] = '';
        }

        return trim(implode("\n", $lines));
    }

    private function formatCurrency(float $amount): string
    {
        return '€ ' . number_format($amount, 2, '.', '');
    }

    private function formatPickupDateTime(?string $date, ?string $time): string
    {
        $date = trim((string) $date);
        $time = trim((string) $time);

        if ($date === '' && $time === '') {
            return '';
        }

        if ($time !== '') {
            try {
                $time = Carbon::createFromFormat('H:i', $time)->format('H:i');
            } catch (\Throwable) {
            }
        }

        return trim($date . ' ' . $time);
    }
}
