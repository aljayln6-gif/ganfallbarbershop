<?php

namespace App\Filament\Widgets;

use App\Models\Barber;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;

class BarberCutsWidget extends BaseWidget
{
    use InteractsWithPageFilters;

    protected int|string|array $columnSpan = 1;

    protected static ?int $sort = 4;

    protected static ?string $heading = 'Performa Barber';

    public function table(Table $table): Table
    {
        return $table
            ->query(function () {
                $startDate = $this->filters['startDate'] ?? null;
                $endDate = $this->filters['endDate'] ?? null;

                if ($startDate) {
                    $startDate = \Carbon\Carbon::parse($startDate)->format('Y-m-d');
                }
                if ($endDate) {
                    $endDate = \Carbon\Carbon::parse($endDate)->format('Y-m-d');
                }

                return Barber::query()
                    ->withCount(['bookings' => function ($q) use ($startDate, $endDate) {
                        $q->where('status', 'completed')
                            ->when($startDate, fn ($q) => $q->whereDate('booking_date', '>=', $startDate))
                            ->when($endDate, fn ($q) => $q->whereDate('booking_date', '<=', $endDate));
                    }])
                    ->orderBy('bookings_count', 'desc');
            })
            ->columns([
                Tables\Columns\ImageColumn::make('photo')
                    ->label('Foto')
                    ->disk('public')
                    ->circular(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Barber')
                    ->searchable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('bookings_count')
                    ->label('Total Mencukur')
                    ->badge()
                    ->color('success')
                    ->alignCenter(),
            ])
            ->paginated([5])
            ->defaultPaginationPageOption(5);
    }
}
