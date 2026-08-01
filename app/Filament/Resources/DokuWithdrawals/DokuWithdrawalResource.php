<?php

namespace App\Filament\Resources\DokuWithdrawals;

use App\Filament\Resources\DokuWithdrawals\Pages\CreateDokuWithdrawal;
use App\Filament\Resources\DokuWithdrawals\Pages\EditDokuWithdrawal;
use App\Filament\Resources\DokuWithdrawals\Pages\ListDokuWithdrawals;
use App\Filament\Resources\DokuWithdrawals\Schemas\DokuWithdrawalForm;
use App\Filament\Resources\DokuWithdrawals\Tables\DokuWithdrawalsTable;
use App\Models\DokuWithdrawal;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DokuWithdrawalResource extends Resource
{
    protected static ?string $model = DokuWithdrawal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?string $navigationLabel = 'Withdrawal';

    protected static ?string $pluralLabel = 'Withdrawal';

    protected static ?string $modelLabel = 'Withdrawal';

    protected static \UnitEnum|string|null $navigationGroup = 'Pembukuan';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return DokuWithdrawalForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DokuWithdrawalsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDokuWithdrawals::route('/'),
            'create' => CreateDokuWithdrawal::route('/create'),
            'edit' => EditDokuWithdrawal::route('/{record}/edit'),
        ];
    }
}
