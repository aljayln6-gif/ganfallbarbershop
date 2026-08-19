<?php

namespace App\Filament\Resources\Bookings\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                // 1. MENGUBAH ID MENJADI KODE TRANSAKSI (MASKING)
                TextColumn::make('id')
                    ->label('ID Booking')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(function ($record) {
                        // Mengambil tanggal booking pelanggan
                        $dateFormatted = date('Ymd', strtotime($record->booking_date));

                        // Hasil Pola: GF-20260629-0023
                        return 'GF-'.$dateFormatted.'-'.str_pad($record->id, 4, '0', STR_PAD_LEFT);
                    }),

                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->state(function (Model $record) {
                        return $record->type === 'walk in'
                            ? $record->customer_name_manual.' (Walk-In)'
                            : $record->user?->name;
                    })
                    ->searchable(['customer_name_manual']),

                TextColumn::make('barber.name')
                    ->label('Barber')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Tanggal Booking')
                    ->dateTime('d M Y, H:i \W\I\B')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('booking_date')
                    ->label('Tanggal Pelaksanaan')
                    ->date('d F Y')
                    ->color('success')
                    ->weight(\Filament\Support\Enums\FontWeight::Bold)
                    ->sortable(),

                TextColumn::make('start_time')
                    ->label('Jam Mulai')
                    ->time('H:i'),

                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'walk in' => 'gray',
                        'booking web' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('payment_method')
                    ->label('Metode Pembayaran')
                    ->badge()
                    ->formatStateUsing(function (?string $state) {
                        if (!$state) return '-';
                        if (in_array(strtolower($state), ['cash', 'qris'])) {
                            return 'Bayar di Kasir';
                        }
                        return 'Online Payment';
                    })
                    ->color(function (?string $state) {
                        if (!$state) return 'gray';
                        if (in_array(strtolower($state), ['cash', 'qris'])) {
                            return 'success';
                        }
                        return 'info';
                    }),

                TextColumn::make('status')
                    ->label('Status Pengerjaan')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'confirmed' => 'info',
                        'process' => 'primary',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('payment_status')
                    ->label('Status Bayar')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'unpaid' => 'danger',
                        'paid' => 'success',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Filter::make('booking_date')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('date_from')
                            ->label('Dari Tanggal')
                            ->default(now()),
                        \Filament\Forms\Components\DatePicker::make('date_until')
                            ->label('Sampai Tanggal')
                            ->default(now()),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('booking_date', '>=', $date),
                            )
                            ->when(
                                $data['date_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('booking_date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['date_from'] ?? null) {
                            $indicators['date_from'] = 'Dari: ' . Carbon::parse($data['date_from'])->format('d M Y');
                        }
                        if ($data['date_until'] ?? null) {
                            $indicators['date_until'] = 'Sampai: ' . Carbon::parse($data['date_until'])->format('d M Y');
                        }
                        return $indicators;
                    }),
            ]);
    }
}
