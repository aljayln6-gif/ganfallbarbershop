<?php

namespace App\Filament\Widgets;

use App\Models\Service;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;

class MostBookedServicesWidget extends BaseWidget
{
    use InteractsWithPageFilters;

    protected int|string|array $columnSpan = 1;

    protected static ?int $sort = 3;

    protected static ?string $heading = 'Total Service Paling Banyak Dipesan';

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

                return Service::query()
                    ->withCount(['bookings' => function ($q) use ($startDate, $endDate) {
                        $q->where('status', 'completed')
                            ->when($startDate, fn ($q) => $q->whereDate('booking_date', '>=', $startDate))
                            ->when($endDate, fn ($q) => $q->whereDate('booking_date', '<=', $endDate));
                    }])
                    ->orderBy('bookings_count', 'desc');
            })
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Layanan')
                    ->searchable(),

                Tables\Columns\TextColumn::make('bookings_count')
                    ->label('Total Dipesan')
                    ->badge()
                    ->color('success')
                    ->alignCenter(),
            ])
            ->paginated([4])
            ->defaultPaginationPageOption(4);
    }
}
