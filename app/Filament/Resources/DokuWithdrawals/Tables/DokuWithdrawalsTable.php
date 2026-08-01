<?php

namespace App\Filament\Resources\DokuWithdrawals\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DokuWithdrawalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('withdrawal_date', 'desc')
            ->columns([

                TextColumn::make('amount')
                    ->label('Jumlah Penarikan')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                TextColumn::make('fee')
                    ->label('Biaya Admin / MDR')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                TextColumn::make('received_date')
                    ->label('Tgl. Diterima')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Pending (Dalam Proses)',
                        'success' => 'Success (Sudah Masuk)',
                        'failed' => 'Failed (Gagal)',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'success' => 'success',
                        'failed' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('notes')
                    ->label('Catatan Keterangan')
                    ->limit(40)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
