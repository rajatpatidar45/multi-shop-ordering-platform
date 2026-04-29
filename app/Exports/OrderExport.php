<?php

namespace App\Exports;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class OrderExport implements FromQuery, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithColumnFormatting
{
    private int $sequence = 0;

    public function __construct(
        private readonly Builder $query
    ) {
    }

    public function query(): Builder
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            '#',
            'Order Number',
            'Shop',
            'Customer Name',
            'Customer Email',
            'Customer Phone',
            'Quantity',
            'Total',
            'Order Type',
            'Payment Status',
            'Order Status',
            'Ordered At',
        ];
    }

    public function map($order): array
    {
        $this->sequence++;

        $paymentProvider = strtolower(trim((string) $order->payment_provider));
        $paymentStatus = PaymentStatus::normalize((string) $order->payment_status) ?? PaymentStatus::UNPAID->value;
        $paymentStatusLabel = match ($paymentStatus) {
            PaymentStatus::PAID->value => 'Paid',
            PaymentStatus::UNPAID->value => 'Unpaid',
            PaymentStatus::FAILED->value => 'Failed',
            PaymentStatus::NOT_REQUIRED->value, '' => 'Not required',
            default => ucfirst($paymentStatus),
        };

        return [
            (string) $this->sequence,
            (string) $order->order_number,
            (string) ($order->shop?->name ?? '-'),
            (string) $order->customer_name,
            (string) $order->customer_email,
            (string) ($order->customer_phone ?? ''),
            (string) ((int) $order->items_count),
            (string) number_format((float) $order->total_price, 2, '.', ''),
            $paymentProvider === 'stripe' ? 'Online' : 'Offline',
            (string) $paymentStatusLabel,
            (string) ucfirst((string) $order->status),
            (string) ($order->created_at?->format('Y-m-d H:i:s') ?? ''),
        ];
    }

    public function styles($sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
            'F' => NumberFormat::FORMAT_TEXT,
            'L' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 8,
            'B' => 22,
            'C' => 28,
            'D' => 24,
            'E' => 34,
            'F' => 20,
            'G' => 12,
            'H' => 12,
            'I' => 14,
            'J' => 18,
            'K' => 16,
            'L' => 24,
        ];
    }
}
