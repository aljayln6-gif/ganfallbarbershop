<?php

namespace App\Filament\Widgets;

use App\Models\Booking;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class IncomeByMethodChart extends ChartWidget
{
    use InteractsWithPageFilters;

    // PERBAIKAN: Hapus kata 'static' di sini
    protected ?string $heading = 'Pemasukan Berdasarkan Metode Pembayaran';

    // Untuk urutan sorting, biarkan tetap static karena bawaan Filament memang static
    protected static ?int $sort = 3;

    protected ?string $maxHeight = '275px';

    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $startDate = $this->filters['startDate'] ?? null;
        $endDate = $this->filters['endDate'] ?? null;

        if ($startDate) {
            $startDate = \Carbon\Carbon::parse($startDate)->format('Y-m-d');
        }
        if ($endDate) {
            $endDate = \Carbon\Carbon::parse($endDate)->format('Y-m-d');
        }

        $paymentMethodsData = Booking::where('payment_status', 'paid')
            ->selectRaw('payment_method, SUM(total_price) as total')
            ->when($startDate, fn ($q) => $q->whereDate('booking_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('booking_date', '<=', $endDate))
            ->groupBy('payment_method')
            ->orderBy('total', 'desc')
            ->get();

        $labels = [];
        $data = [];
        $backgroundColors = [];

        // Palet warna standar untuk metode pembayaran utama
        $colorPalette = [
            'cash' => '#10B981',           // Hijau untuk Cash
            'qris' => '#F59E0B',           // Amber untuk QRIS Kasir
            'qris (online)' => '#EF4444',  // Merah untuk QRIS Online
            'doku' => '#8B5CF6',           // Ungu
        ];

        // Warna cadangan jika metode pembayarannya dinamis banyak tipe
        $fallbackColors = [
            '#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6',
            '#EC4899', '#6366F1', '#14B8A6', '#F43F5E', '#06B6D4',
        ];

        foreach ($paymentMethodsData as $index => $item) {
            $method = $item->payment_method ?? 'Unknown';
            $methodKey = strtolower($method);

            $formattedLabel = match ($methodKey) {
                'cash' => 'Cash (Tunai)',
                'qris' => 'QRIS Kasir',
                default => ucwords(str_replace(['_', '-'], ' ', $method)),
            };

            $total = $item->total;
            $labels[] = $formattedLabel.' : Rp '.number_format($total, 0, ',', '.');
            $data[] = $total;

            $backgroundColors[] = $colorPalette[$methodKey] ?? ($fallbackColors[$index % count($fallbackColors)]);
        }

        if (empty($data)) {
            return [
                'datasets' => [
                    [
                        'label' => 'Total Saldo (Rp)',
                        'data' => [0],
                        'backgroundColor' => ['#D1D5DB'],
                    ],
                ],
                'labels' => ['Tidak Ada Data Pemasukan'],
            ];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total Saldo (Rp)',
                    'data' => $data,
                    'backgroundColor' => $backgroundColors,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }
}
