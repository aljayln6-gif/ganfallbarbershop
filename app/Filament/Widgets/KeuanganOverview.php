<?php

namespace App\Filament\Widgets;

use App\Models\Booking;
use App\Models\DokuWithdrawal;
use App\Models\Expense;
use App\Models\User;
use Carbon\Carbon;
use Filament\Support\Enums\IconPosition;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class KeuanganOverview extends BaseWidget
{
    use InteractsWithPageFilters;

    protected ?string $pollingInterval = '5s';

    protected function getStats(): array
    {
        $startDate = $this->filters['startDate'] ?? null;
        $endDate = $this->filters['endDate'] ?? null;

        if ($startDate) {
            $startDate = \Carbon\Carbon::parse($startDate)->format('Y-m-d');
        }
        if ($endDate) {
            $endDate = \Carbon\Carbon::parse($endDate)->format('Y-m-d');
        }

        $startMonth = $startDate ? \Carbon\Carbon::parse($startDate)->month : now()->month;
        $startYear = $startDate ? \Carbon\Carbon::parse($startDate)->year : now()->year;

        // A. Perhitungan Saldo & Kas Riil (Bulan Ini / Sesuai Bulan Filter)
        // 1. Kas Nyata: Booking Cash + Booking QRIS + WD Success - Total Expenses (Bulan Ini)
        $omsetOfflineReal = Booking::where('payment_status', 'paid')
            ->whereIn('payment_method', ['cash', 'qris'])
            ->whereMonth('booking_date', $startMonth)
            ->whereYear('booking_date', $startYear)
            ->sum('total_price');

        $wdSuccessReal = DokuWithdrawal::where('status', 'success')
            ->whereMonth('created_at', $startMonth)
            ->whereYear('created_at', $startYear)
            ->selectRaw('SUM(amount - fee) as net_amount')
            ->value('net_amount') ?? 0;

        $totalPengeluaranReal = Expense::whereMonth('expense_date', $startMonth)
            ->whereYear('expense_date', $startYear)
            ->sum('amount');

        $kasNyataReal = $omsetOfflineReal + $wdSuccessReal - $totalPengeluaranReal;

        // 2. Saldo di Doku (Tersedia): Booking Online - WD (Success + Pending) (Bulan Ini)
        $omsetDokuReal = Booking::where('payment_status', 'paid')
            ->whereNotIn('payment_method', ['cash', 'qris'])
            ->whereMonth('booking_date', $startMonth)
            ->whereYear('booking_date', $startYear)
            ->sum('total_price');

        $wdAllReal = DokuWithdrawal::whereIn('status', ['pending', 'success'])
            ->whereMonth('created_at', $startMonth)
            ->whereYear('created_at', $startYear)
            ->sum('amount');

        $saldoDokuReal = $omsetDokuReal - $wdAllReal;

        // 3. Pencairan Doku (Dalam Proses): WD Pending (Bulan Ini)
        $wdPendingReal = DokuWithdrawal::where('status', 'pending')
            ->whereMonth('created_at', $startMonth)
            ->whereYear('created_at', $startYear)
            ->sum('amount');

        // B. Perhitungan Data Berdasarkan Filter Halaman
        $totalOmset = Booking::where('payment_status', 'paid')
            ->when($startDate, fn ($q) => $q->whereDate('booking_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('booking_date', '<=', $endDate))
            ->sum('total_price');

        $totalPengeluaran = Expense::query()
            ->when($startDate, fn ($q) => $q->whereDate('expense_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('expense_date', '<=', $endDate))
            ->sum('amount');

        $labaBersih = $totalOmset - $totalPengeluaran;

        $totalCukuran = Booking::where('status', 'completed')
            ->when($startDate, fn ($q) => $q->whereDate('booking_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('booking_date', '<=', $endDate))
            ->count();

        $totalCustomerActive = User::where('role', '!=', 'admin')
            ->where('is_locked', false)
            ->when($startDate, fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('created_at', '<=', $endDate))
            ->count();

        $totalCustomerBlocked = User::where('role', '!=', 'admin')
            ->where('is_locked', true)
            ->when($startDate, fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('created_at', '<=', $endDate))
            ->count();

        $dateRangeText = '';
        if ($startDate && $endDate) {
            $dateRangeText = ' ('.Carbon::parse($startDate)->format('d M Y').' - '.Carbon::parse($endDate)->format('d M Y').')';
        } elseif ($startDate) {
            $dateRangeText = ' (Mulai '.Carbon::parse($startDate)->format('d M Y').')';
        } elseif ($endDate) {
            $dateRangeText = ' (Hingga '.Carbon::parse($endDate)->format('d M Y').')';
        }

        return [
            Stat::make('Saldo (Cash & Rekening)', 'Rp '.number_format($kasNyataReal, 0, ',', '.'))
                ->description('Total uang fisik & rekening bank saat ini')
                ->descriptionIcon('heroicon-m-banknotes', IconPosition::Before)
                ->color($kasNyataReal >= 0 ? 'success' : 'danger'),

            Stat::make('Saldo (DOKU)', 'Rp '.number_format($saldoDokuReal, 0, ',', '.'))
                ->description('Uang di Doku yang belum dicairkan ke bank')
                ->descriptionIcon('heroicon-m-credit-card', IconPosition::Before)
                ->color('info'),


            Stat::make('Total Omset ', 'Rp '.number_format($totalOmset, 0, ',', '.'))
                ->description('Total dari semua transaksi berstatus PAID'.$dateRangeText)
                ->descriptionIcon('heroicon-m-arrow-trending-up', IconPosition::Before)
                ->color('success')
                ->chart([10, 15, 20, 25, 22, 30, $totalOmset ? 35 : 0]),

            Stat::make('Total Pengeluaran Toko', 'Rp '.number_format($totalPengeluaran, 0, ',', '.'))
                ->description('Total semua operasional / biaya pokok'.$dateRangeText)
                ->descriptionIcon('heroicon-m-arrow-trending-down', IconPosition::Before)
                ->color('danger')
                ->chart([5, 8, 12, 7, 10, 4, $totalPengeluaran ? 5 : 0]),

            Stat::make('Keuntungan Bersih (Net Profit)', 'Rp '.number_format($labaBersih, 0, ',', '.'))
                ->description(($labaBersih >= 0 ? 'Kondisi Keuangan: Laba' : 'Kondisi Keuangan: Defisit').$dateRangeText)
                ->color($labaBersih >= 0 ? 'success' : 'danger')
                ->chart($labaBersih >= 0 ? [5, 10, 15, 20, 18, 25, 30] : [30, 25, 20, 10, 5, 0, -5]),

            Stat::make('Total Barber Mencukur', $totalCukuran.' Kali')
                ->description('Total transaksi dengan status COMPLETED'.$dateRangeText)
                ->descriptionIcon('heroicon-m-check-circle', IconPosition::Before)
                ->color('success')
                ->chart([10, 15, 13, 18, 22, 25, $totalCukuran ? 30 : 0]),

            Stat::make('Customer Aktif', $totalCustomerActive.' Akun')
                ->description('Total customer aktif (tidak dikunci)'.$dateRangeText)
                ->descriptionIcon('heroicon-m-user', IconPosition::Before)
                ->color('success')
                ->chart([5, 10, 15, 12, 18, 20, $totalCustomerActive ? 25 : 0]),

            Stat::make('Customer Diblokir', $totalCustomerBlocked.' Akun')
                ->description('Total customer dengan akses dikunci'.$dateRangeText)
                ->descriptionIcon('heroicon-m-lock-closed', IconPosition::Before)
                ->color('danger')
                ->chart([1, 2, 1, 3, 2, 4, $totalCustomerBlocked ? 5 : 0]),
        ];
    }
}
