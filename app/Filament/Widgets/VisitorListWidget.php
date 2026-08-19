<?php

namespace App\Filament\Widgets;

use App\Models\WebVisitor;
use Filament\Forms\Components\DatePicker;
use Filament\Tables;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class VisitorListWidget extends BaseWidget
{
    use InteractsWithPageFilters;

    // Mengatur lebar widget agar memakan setengah layar di sebelah grafik omset
    protected int|string|array $columnSpan = 2;

    protected static ?int $sort = 5;

    protected static ?string $heading = 'Aktivitas IP Pengunjung';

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

                return WebVisitor::query()
                    ->when($startDate, fn ($q) => $q->whereDate('visited_date', '>=', $startDate))
                    ->when($endDate, fn ($q) => $q->whereDate('visited_date', '<=', $endDate))
                    ->orderByDesc('updated_at');
            })
            ->columns([
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP Pelanggan')
                    ->icon('heroicon-m-user')
                    ->iconColor('info'),

                Tables\Columns\TextColumn::make('user_agent')
                    ->label('Perangkat')
                    ->formatStateUsing(function ($state) {
                        if (str_contains($state, 'Mobile')) {
                            return '📱 Smartphone';
                        } elseif (str_contains($state, 'Windows')) {
                            return '💻 Laptop / PC';
                        } elseif (str_contains($state, 'Macintosh')) {
                            return '💻 Mac / Apple';
                        }

                        return '🌐 Browser';
                    })
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('hits')
                    ->label('Total Hits (Per Hari)')
                    ->badge()
                    ->color('success')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Aktivitas Terakhir')
                    ->formatStateUsing(fn ($state) => \Carbon\Carbon::parse($state)->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB')
                    ->description(fn ($record) => $record->updated_at->diffForHumans())
                    ->alignEnd(),
            ])
            ->filters([
                Filter::make('visited_date')
                    ->form([
                        DatePicker::make('visited_date')
                            ->label('Tanggal Kunjungan')
                            ->default(now()),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['visited_date'],
                            fn (Builder $query, $date): Builder => $query->where('web_visitors.visited_date', $date),
                        );
                    }),
            ])
            ->paginated([4])
            ->defaultPaginationPageOption(4);
    }
}
