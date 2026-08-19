<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Models\Barber;
use App\Models\Booking;
use App\Models\Service;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema; // Mengimpor model Service untuk mengambil data harga

class BookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // 1. Pilih Tipe Terlebih Dahulu
                Select::make('type')
                    ->label('Tipe Reservasi')
                    ->options([
                        'walk in' => 'Walk-In (Datang Langsung)',
                        'booking web' => 'Booking Web',
                    ])
                    ->default('walk in')
                    ->reactive()
                    ->afterStateUpdated(function ($state, $set) {
                        // LOGIKA OTOMATIS: Menentukan status bayar & metode default berdasarkan tipe reservasi
                        if ($state === 'walk in') {
                            $set('payment_status', 'unpaid');
                            $set('status', 'confirmed'); // Walk-in langsung masuk antrean
                            $set('payment_method', 'cash'); // Walk-in otomatis default ke Cash (bisa diganti QRIS nanti)
                        } else {
                            $set('payment_status', 'paid');
                            $set('status', 'pending'); // Web booking default pending sampai lunas di sistem depan
                        }
                    })
                    ->required(),

                // 2. Muncul jika tipenya 'booking web'
                Select::make('user_id')
                    ->label('Akun Customer')
                    // Hapus filter ->where('role', 'customer') agar semua nama akun (termasuk admin) bisa termuat jika dipilih
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload() // Ditambahkan agar daftar nama langsung ter-load otomatis saat diklik
                    ->required()
                    ->visible(fn ($get) => $get('type') === 'booking web'),

                // 3. Muncul jika tipenya 'walk in'
                TextInput::make('customer_name_manual')
                    ->label('Nama Pelanggan (Walk-In)')
                    ->placeholder('Ketik nama pelanggan langsung di sini...')
                    ->required()
                    ->visible(fn ($get) => $get('type') === 'walk in'),

                // Pilih Barber
                Select::make('barber_id')
                    ->label('Barber (Kapster)')
                    ->relationship('barber', 'name', fn ($query) => $query->where('status', 'active'))
                    ->reactive()
                    ->required(),

                DatePicker::make('booking_date')
                    ->label('Tanggal')
                    ->reactive()
                    ->required()
                    ->native(false),

                // PERBAIKAN TOTAL: Logika anti-bentrok jam agar aman saat create maupun update data
                Select::make('start_time')
                    ->label('Jam')
                    ->options(function ($get, $record) { // Menambahkan parameter $record di sini
                        $masterTimes = [
                            '10:00' => '10:00', '10:30' => '10:30', '11:00' => '11:00', '11:30' => '11:30', '12:00' => '12:00', '12:30' => '12:30', '13:00' => '13:00', '13:30' => '13:30',
                            '14:00' => '14:00', '14:30' => '14:30', '15:00' => '15:00', '15:30' => '15:30',
                            '16:00' => '16:00', '16:30' => '16:30', '17:00' => '17:00', '17:30' => '17:30',
                            '18:00' => '18:00', '18:30' => '18:30', '19:00' => '19:00', '19:30' => '19:30',
                            '20:00' => '20:00', '20:30' => '20:30', '21:00' => '21:00',
                        ];

                        $barberId = $get('barber_id');
                        $bookingDate = $get('booking_date');

                        if (! $barberId || ! $bookingDate) {
                            return $masterTimes;
                        }

                        // Mulai query pencarian jam terpakai
                        $query = Booking::where('barber_id', $barberId)
                            ->where('booking_date', $bookingDate)
                            ->whereIn('status', ['pending', 'confirmed', 'process', 'completed']);

                        // Jika sedang dalam mode EDIT, kecualikan ID data ini agar tidak memblokir diri sendiri
                        if ($record) {
                            $query->where('id', '!=', $record->id);
                        }

                        $bookedTimes = $query->pluck('start_time')
                            ->map(fn ($time) => substr($time, 0, 5)) // Memastikan format "H:i"
                            ->toArray();

                        // Memfilter berdasarkan value waktu asli
                        return array_filter($masterTimes, function ($value) use ($bookedTimes) {
                            return ! in_array($value, $bookedTimes);
                        });
                    })
                    // Menyeragamkan format jam saat data dimuat agar string detik (:00) tidak merusak validasi
                    ->formatStateUsing(function ($state) {
                        if (! $state) {
                            return null;
                        }

                        return substr($state, 0, 5); // Mengubah "16:30:00" menjadi "16:30"
                    })
                    ->required()
                    ->searchable(),

                // Status Alur Pengerjaan (Antrean)
                Select::make('status')
                    ->label('Status Pengerjaan')
                    ->options([
                        'pending' => 'Pending ',
                        'confirmed' => 'Confirmed (Dalam Antrean)',
                        'process' => 'Process (Sedang Dicukur)',
                        'completed' => 'Completed (Selesai)',
                        'cancelled' => 'Cancelled',
                    ])
                    ->required(),

                // Pilihan Status Bayar
                Select::make('payment_status')
                    ->label('Status Bayar')
                    ->options([
                        'unpaid' => 'Unpaid (Belum Bayar)',
                        'paid' => 'Paid (Sudah Bayar)',
                    ])
                    ->required(),

                // Dropdown Pilihan Metode Pembayaran (Cash / QRIS)
                Select::make('payment_method')
                    ->label('Metode Pembayaran')
                    ->options([
                        'cash' => 'Cash (Tunai)',
                        'qris' => 'QRIS (Kasir)',
                        'doku' => 'QRIS ONLINE (Belum Bayar)',
                        'QRIS (Online)' => 'QRIS ONLINE (Lunas)',
                    ])
                    ->default('cash')
                    ->native(false)
                    ->required(),

                // UPGRADE: Mengganti CheckboxList dengan Dropdown Multiple yang rapi dan mewah
                Select::make('services')
                    ->label('Pilih Layanan')
                    ->relationship('services', 'name')
                    ->multiple()     // Mengizinkan kasir memilih lebih dari 1 layanan berbentuk badge
                    ->preload()      // Otomatis ngeload semua daftar layanan tanpa lag
                    ->searchable()   // Mempermudah kasir mencari nama layanan
                    ->live()         // Memicu sinkronisasi data instan ke backend
                    ->afterStateUpdated(function ($state, $set) {
                        if (empty($state)) {
                            $set('total_price', 0);

                            return;
                        }

                        // Hitung jumlah harga dari layanan-layanan yang dipilih
                        $totalHarga = Service::whereIn('id', $state)->sum('price');

                        // Tembakkan hasilnya ke inputan total_price
                        $set('total_price', $totalHarga);
                    })
                    ->required(),

                TextInput::make('tip_amount')
                    ->label('Uang Tips (Opsional)')
                    ->numeric()
                    ->prefix('Rp')
                    ->placeholder('Masukkan jika customer memberi uang lebih...')
                    ->live() // Memicu sinkronisasi instan saat admin ngetik angka
                    ->afterStateUpdated(function ($state, $get, $set) {
                        $services = $get('services');
                        $totalHargaLayanan = Service::whereIn('id', $services)->sum('price');
                        $tips = (int) $state;

                        // Jika tips diketik, total harga langsung bertambah otomatis
                        $set('total_price', $totalHargaLayanan + $tips);
                    }),

                // Kotak Input Total Harga (Otomatis terhitung dari layanan + tips)
                TextInput::make('total_price')
                    ->label('Total Harga Akhir (Layanan + Tips) (Rp)')
                    ->numeric()
                    ->prefix('Rp')
                    ->placeholder('Otomatis terhitung...')
                    ->required(),
            ]);
    }
}
