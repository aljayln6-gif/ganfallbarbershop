<?php

namespace App\Filament\Resources\DokuWithdrawals\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DokuWithdrawalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('amount')
                    ->label('Jumlah Penarikan (Rp)')
                    ->required()
                    ->numeric()
                    ->prefix('Rp'),

                TextInput::make('fee')
                    ->label('Biaya Admin / MDR (Rp)')
                    ->required()
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0),

                Hidden::make('withdrawal_date')
                    ->default(now()),

                DatePicker::make('received_date')
                    ->label('Tanggal Diterima di Rekening')
                    ->required()
                    ->native(false)
                    ->default(now()),

                Select::make('status')
                    ->label('Status')
                    ->options([
                        'success' => 'Success (Sudah Masuk Rekening)',
                    ])
                    ->required()
                    ->default('success')
                    ->native(false),

                Textarea::make('notes')
                    ->label('Catatan Keterangan')
                    ->default(null)
                    ->rows(2),
            ]);
    }
}
