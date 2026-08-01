<?php

use function Livewire\Volt\state;
use function Livewire\Volt\with;
use function Livewire\Volt\layout;
use App\Models\Service;
use App\Models\Barber;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

layout('layouts.app'); 

// 1. STATE MANAGEMENT
state([
    'currentStep' => 1,
    'selectedServices' => [],
    'selectedBarber' => null,
    'selectedDate' => date('Y-m-d'), 
    'selectedTime' => '',
    'createdBookingId' => null, 
    'snapToken' => null,
    'paymentMethod' => 'cash'
]);

// 2. DATA BINDING & REACTION
with(function() {
    $bookedTimes = Booking::where('booking_date', $this->selectedDate)
        ->where('barber_id', $this->selectedBarber)
        ->whereIn('status', ['pending', 'confirmed', 'process', 'completed'])
        ->pluck('start_time')
        ->map(function($time) {
            return date('H:i', strtotime($time));
        })
        ->toArray();

    return [
        'services' => Service::all(),
        'barbers'  => Barber::all(),
        'bookedTimes' => $bookedTimes,
        'availableTimes' => [
            '10:00','10:30','11:00','11:30','12:00', '12:30', '13:00', '13:30', 
            '14:00', '14:30', '15:00', '15:30', 
            '16:00', '16:30', '17:00', '17:30',
            '18:00', '18:30', '19:00', '19:30',
            '20:00', '20:30', '21:00', 
        ],
        'summaryServices' => Service::whereIn('id', $this->selectedServices)->get(),
        'summaryBarber' => Barber::find($this->selectedBarber)
    ];
});

// 3. NAVIGATION LOGIC
$nextToService = function() {
    if (!$this->selectedBarber) {
        session()->flash('error', 'Silakan pilih Barber andalan kamu terlebih dahulu!');
        return;
    }
    $this->currentStep = 2;
};

$nextToTime = function() {
    if (empty($this->selectedServices)) {
        session()->flash('error', 'Silakan pilih minimal satu layanan terlebih dahulu!');
        return;
    }
    $this->currentStep = 3;
};

$nextToPayment = function() {
    if (!$this->selectedTime) {
        session()->flash('error', 'Silakan pilih jam kedatangan kamu terlebih dahulu!');
        return;
    }
    $this->currentStep = 4;
};

$backToBarber = function() { $this->currentStep = 1; };
$backToService = function() { $this->currentStep = 2; };
$backToTime = function() { $this->currentStep = 3; };

// 4. SUBMIT INTEGRATION (CASH & DOKU WITH WHATSAPP)
$submitBooking = function() {
    if (!auth()->check()) {
        session()->flash('error', 'Kamu harus login terlebih dahulu untuk membuat booking!');
        return;
    }

    $isAlreadyBooked = Booking::where('booking_date', $this->selectedDate)
        ->where('barber_id', $this->selectedBarber)
        ->where('start_time', $this->selectedTime)
        ->whereIn('status', ['pending', 'confirmed', 'success'])
        ->exists();

    if ($isAlreadyBooked) {
        session()->flash('error', 'Jam tersebut baru saja di-booking oleh orang lain. Silakan pilih jam atau tanggal lain!');
        return;
    }

    $currentBooking = null;

    try {
        DB::beginTransaction();

        $services = Service::whereIn('id', $this->selectedServices)->get();
        $totalPrice = $services->sum('price');

        $status = ($this->paymentMethod === 'cash') ? 'confirmed' : 'pending';
        $paymentStatus = 'unpaid';

        $booking = Booking::create([
            'user_id'              => auth()->id(),
            'customer_name_manual' => auth()->user()->name,
            'barber_id'            => $this->selectedBarber,
            'booking_date'         => $this->selectedDate,
            'start_time'           => $this->selectedTime,
            'total_price'          => $totalPrice,
            'status'               => $status,
            'payment_status'       => $paymentStatus,
            'type'                 => 'booking web',
            'payment_method'       => $this->paymentMethod,
        ]);

        $booking->services()->attach($this->selectedServices);
        
        $this->createdBookingId = $booking->id;
        $currentBooking = $booking;

        if ($this->paymentMethod === 'cash') {
            try {
                $admins = \App\Models\User::where('role', 'admin')->get();
                if ($admins->isNotEmpty()) {
                    $timeFormatted = $this->selectedTime ? date('H:i', strtotime($this->selectedTime)) : '';
                    $dateFormatted = $this->selectedDate ? date('d M Y', strtotime($this->selectedDate)) : '';
                    \Filament\Notifications\Notification::make()
                        ->title('Booking Web Baru (Bayar di Kasir)')
                        ->body("Pelanggan **" . auth()->user()->name . "** memesan jadwal tanggal {$dateFormatted} pukul {$timeFormatted}.")
                        ->icon('heroicon-o-banknotes')
                        ->iconColor('success')
                        ->color('success')
                        ->sendToDatabase($admins);
                }
            } catch (\Exception $e) {
                Log::error('Filament notification failed: ' . $e->getMessage());
            }
        }

        if ($this->paymentMethod === 'doku') {
            $paymentUrl = route('payment.checkout', [
                'invoice' => 'GANFALL-' . $booking->id . '-' . time(),
                'amount' => (int) $totalPrice,
                'name' => auth()->user()->name,
                'email' => auth()->user()->email,
            ]);

            $booking->update([
                'snap_token' => $paymentUrl,
            ]);

            $this->snapToken = $paymentUrl;
        }

        DB::commit();
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Booking process transaction error.', ['error' => $e->getMessage()]);
        session()->flash('error', 'Gagal memproses booking. Silakan coba beberapa saat lagi.');
        return;
    }

    if ($this->paymentMethod === 'doku') {
        if ($this->snapToken) {
            return $this->redirect($this->snapToken);
        }
    } else {
        return redirect()->route('booking.cash.success', ['id' => $this->createdBookingId]);
    }
};

?>

<div class="min-h-screen bg-[#060b13] bg-[radial-gradient(ellipse_80%_80%_at_50%_-20%,rgba(255,90,9,0.12),rgba(255,255,255,0))] text-slate-100 pt-28 pb-20 font-sans antialiased">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">
        
        {{-- FLASH ERROR MESSAGE --}}
        @if (session()->has('error'))
            <div class="mb-8 p-4 bg-red-500/10 border border-red-500/20 text-red-400 rounded-2xl text-sm font-medium flex items-center gap-3 backdrop-blur-md animate-pulse">
                <span class="flex h-2 w-2 relative">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-red-500"></span>
                </span>
                {{ session('error') }}
            </div>
        @endif

        {{-- STEPPER PROGRESS BAR (NEO-MINIMALIST) --}}
        <div class="mb-12 max-w-xl mx-auto relative px-4">
            <div class="absolute top-5 left-0 right-0 h-[2px] bg-slate-800 -translate-y-1/2 z-0 mx-10">
                <div class="h-full bg-gradient-to-r from-[#FF5A09] to-[#ff7d3b] transition-all duration-500 ease-in-out" 
                     style="width: {{ (($currentStep - 1) / 3) * 100 }}%"></div>
            </div>
            
            <div class="flex items-center justify-between relative z-10">
                @foreach(['Barber', 'Layanan', 'Waktu', 'Bayar'] as $index => $stepName)
                    @php $stepNum = $index + 1; @endphp
                    <div class="flex flex-col items-center">
                        <button class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition-all duration-300 border-2 
                            {{ $currentStep >= $stepNum 
                                ? 'bg-[#FF5A09] border-[#FF5A09] text-white ring-4 ring-[#FF5A09]/20 shadow-lg shadow-[#FF5A09]/30' 
                                : 'bg-slate-900 border-slate-800 text-slate-500' }}">
                            @if($currentStep > $stepNum)
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            @else
                                {{ $stepNum }}
                            @endif
                        </button>
                        <span class="text-xs mt-3 font-semibold tracking-wide transition-colors {{ $currentStep >= $stepNum ? 'text-slate-200 font-bold' : 'text-slate-600' }}">
                            {{ $stepName }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ==================== STEP 1: PILIH BARBER ==================== --}}
        @if($currentStep == 1)
            <div class="text-center space-y-3 mb-10">
                <span class="text-xs font-bold tracking-widest text-[#FF5A09] uppercase bg-[#FF5A09]/10 px-3 py-1 rounded-full">Step 01</span>
                <h1 class="text-3xl md:text-5xl font-black tracking-tight bg-gradient-to-r from-white via-slate-200 to-slate-400 bg-clip-text text-transparent">CHOOSE <span class="text-[#FF5A09]">BARBERMAN</span></h1>
                <p class="text-slate-400 text-sm md:text-base max-w-md mx-auto">Pilih barberman profesional yang siap mengubah penampilanmu.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @forelse($barbers as $barber)
                    @php 
                        $isBarberSelected = ($selectedBarber == $barber->id); 
                        $isInactive = (strtolower($barber->status) === 'inactive');
                    @endphp
                    
                    @if($isInactive)
                        <div class="bg-slate-900/20 backdrop-blur-md border border-red-900/30 rounded-2xl p-5 flex items-center justify-between opacity-50 cursor-not-allowed select-none">
                            <div class="flex items-center gap-4">
                                <div class="w-16 h-16 rounded-full bg-slate-800/90 border-2 border-red-900/40 overflow-hidden flex items-center justify-center">
                                    @if($barber->photo)
                                        <img src="{{ asset('storage/' . $barber->photo) }}" alt="{{ $barber->name }}" class="w-full h-full object-cover grayscale">
                                    @else
                                        <span class="text-3xl grayscale">💈</span>
                                    @endif
                                </div>
                                
                                <div class="text-left">
                                    <h3 class="font-bold text-lg text-slate-400 line-through">{{ $barber->name }}</h3>
                                    <div class="inline-flex items-center gap-1.5 mt-1 text-xs bg-red-500/10 text-red-500 px-2.5 py-0.5 rounded-full font-semibold tracking-wide uppercase">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>
                                        Libur
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-xs font-bold text-red-500/70 uppercase tracking-wider bg-red-500/5 px-2.5 py-1 rounded-md border border-red-500/10">
                                OFF
                            </div>
                        </div>
                    @else
                        <div wire:click="$set('selectedBarber', {{ $barber->id }})" 
                             class="group bg-slate-900/40 backdrop-blur-md border rounded-2xl p-5 flex items-center justify-between hover:border-[#FF5A09]/40 transition-all duration-300 cursor-pointer {{ $isBarberSelected ? 'border-[#FF5A09] bg-[#FF5A09]/5 ring-1 ring-[#FF5A09]/30' : 'border-slate-800/80' }}">
                            <div class="flex items-center gap-4">
                                <div class="w-16 h-16 rounded-full bg-slate-800/90 border-2 {{ $isBarberSelected ? 'border-[#FF5A09]' : 'border-slate-700/80' }} overflow-hidden flex items-center justify-center group-hover:scale-105 transition-all duration-300">
                                    @if($barber->photo)
                                        <img src="{{ asset('storage/' . $barber->photo) }}" alt="{{ $barber->name }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-3xl">💈</span>
                                    @endif
                                </div>
                                
                                <div class="text-left">
                                    <h3 class="font-bold text-lg text-white group-hover:text-[#FF5A09] transition-colors duration-300">{{ $barber->name }}</h3>
                                    <div class="flex items-center gap-1.5 mt-1 text-xs text-[#FF5A09] font-medium tracking-wide">
                                        <span>Barberman</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="w-6 h-6 rounded-full border-2 flex items-center justify-center transition-all duration-300 {{ $isBarberSelected ? 'border-[#FF5A09] bg-[#FF5A09]' : 'border-slate-700' }}">
                                @if($isBarberSelected)
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                @endif
                            </div>
                        </div>
                    @endif
                @empty
                    <div class="col-span-2 bg-slate-900/20 border border-dashed border-slate-800 rounded-2xl p-12 text-center text-slate-500">Belum ada data Barber yang terdaftar.</div>
                @endforelse
            </div>

            <div class="mt-10 flex justify-end">
                <button wire:click="nextToService" class="group bg-[#FF5A09] hover:bg-[#e04f08] text-white font-bold px-8 py-4 rounded-xl shadow-lg shadow-[#FF5A09]/20 transition-all duration-300 flex items-center gap-2 text-sm md:text-base tracking-wide">
                    Pilih Layanan <span class="group-hover:translate-x-1 transition-transform">➔</span>
                </button>
            </div>
        @endif

        {{-- ==================== STEP 2: PILIH LAYANAN ==================== --}}
        @if($currentStep == 2)
            <div class="text-center space-y-3 mb-10">
                <span class="text-xs font-bold tracking-widest text-[#FF5A09] uppercase bg-[#FF5A09]/10 px-3 py-1 rounded-full">Step 02</span>
                <h1 class="text-3xl md:text-5xl font-black tracking-tight bg-gradient-to-r from-white via-slate-200 to-slate-400 bg-clip-text text-transparent">CHOOSE <span class="text-[#FF5A09]">SERVICE</span></h1>
                <p class="text-slate-400 text-sm md:text-base max-w-md mx-auto">Pilihan treatment terbaik dari kami.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 max-w-6xl mx-auto px-4">
                @foreach($services as $service)
                    <label class="relative flex flex-col justify-between p-3.5 rounded-lg bg-[#1C2541] border transition duration-150 ease-in-out cursor-pointer hover:border-[#FF5A09]/50 select-none
                        {{ in_array($service->id, $selectedServices ?? []) ? 'border-[#FF5A09] ring-1 ring-[#FF5A09]/30' : 'border-slate-700/70' }}">
                        
                        <input type="checkbox" wire:model="selectedServices" value="{{ $service->id }}" wire:change="nextToTime" class="sr-only">

                        <div>
                            <div class="flex justify-between items-start gap-2">
                                <h3 class="font-bold text-white text-sm tracking-wide capitalize line-clamp-1">
                                    {{ $service->name }}
                                </h3>
                                
                                <div class="flex-shrink-0 w-4 h-4 rounded border flex items-center justify-center transition
                                    {{ in_array($service->id, $selectedServices ?? []) ? 'bg-[#FF5A09] border-[#FF5A09]' : 'border-slate-500' }}">
                                    @if(in_array($service->id, $selectedServices ?? []))
                                        <svg class="w-2.5 h-2.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="4">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-1 flex items-center gap-1 text-[11px] text-slate-400 font-medium">
                                <svg class="w-3 h-3 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                {{ $service->duration }} Menit
                            </div>

                            <p class="mt-2 text-[11px] text-slate-400/80 line-clamp-2 leading-relaxed min-h-[32px]">
                                {{ $service->description ?? 'Perawatan rambut premium pilihan.' }}
                            </p>
                        </div>

                        <div class="mt-3 pt-2 border-t border-slate-700/40 flex items-center justify-between">
                            <span class="text-[10px] text-slate-500 uppercase font-bold tracking-wider">Harga</span>
                            <span class="text-sm font-extrabold text-[#FF5A09]">
                                Rp {{ number_format($service->price, 0, ',', '.') }}
                            </span>
                        </div>
                    </label>
                @endforeach
            </div>

            <div class="mt-10 flex justify-start items-center gap-4">
                <button wire:click="backToBarber" class="border border-slate-800 bg-slate-900/20 text-slate-400 hover:text-white hover:bg-slate-800/50 font-semibold px-6 py-4 rounded-xl transition-all text-sm">
                    ← Kembali
                </button>
            </div>
        @endif

        {{-- ==================== STEP 3: PILIH JADWAL TANGGAL & JAM ==================== --}}
        @if($currentStep == 3)
            <div class="text-center space-y-3 mb-10">
                <span class="text-xs font-bold tracking-widest text-[#FF5A09] uppercase bg-[#FF5A09]/10 px-3 py-1 rounded-full">Step 03</span>
                <h1 class="text-3xl md:text-5xl font-black tracking-tight bg-gradient-to-r from-white via-slate-200 to-slate-400 bg-clip-text text-transparent">MANAGE <span class="text-[#FF5A09]">TIME</span></h1>
                <p class="text-slate-400 text-sm md:text-base max-w-md mx-auto">Sesuaikan waktu kedatangan anda.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
                <div class="bg-slate-900/40 backdrop-blur-md border border-slate-800/80 rounded-2xl p-5 space-y-4">
                    <label class="block text-xs font-bold uppercase tracking-widest text-slate-400 text-left">Pilih Tanggal</label>
                    <div class="relative">
                        <input type="date" min="{{ date('Y-m-d') }}" wire:model.live="selectedDate" class="w-full bg-slate-900 border border-slate-700/60 text-white rounded-xl px-4 py-3.5 focus:outline-none focus:border-[#FF5A09] focus:ring-1 focus:ring-[#FF5A09]/30 text-sm font-semibold tracking-wide cursor-pointer appearance-none" style="color-scheme: dark;">
                    </div>
                </div>

                <div class="bg-slate-900/40 backdrop-blur-md border border-slate-800/80 rounded-2xl p-5 md:col-span-2 space-y-4">
                    <label class="block text-xs font-bold uppercase tracking-widest text-slate-400 text-left">Slot Waktu Tersedia</label>
                    
                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5">
                        @foreach($availableTimes as $time)
    @php 
        // 1. Cek apakah slot sudah dibooking orang lain
        $isBooked = in_array($time, $bookedTimes); 

        // 2. Set Zona Waktu ke Asia/Jakarta agar jam server sinkron dengan WIB
        date_default_timezone_set('Asia/Jakarta');

        $isToday = $selectedDate === date('Y-m-d');
        
        // 3. Konversi waktu slot dan waktu sekarang ke format UNIX timestamp untuk dibanding
        $slotTimestamp = strtotime(date('Y-m-d ') . trim($time));
        $currentTimestamp = time(); // Jam server saat ini beserta detiknya

        // Jika hari ini dan waktu slot sudah lewat dari jam sekarang
        $isPastTime = $isToday && ($slotTimestamp <= $currentTimestamp);

        // 4. Tombol otomatis dikunci jika sudah dibooking ATAU jamnya sudah terlewat
        $isDisabled = $isBooked || $isPastTime;
    @endphp
    <button 
        type="button"
        wire:click="$set('selectedTime', '{{ $time }}')" 
        {{ $isDisabled ? 'disabled' : '' }}
        class="py-3.5 rounded-xl border font-bold text-sm tracking-wide transition-all duration-200
            @if($isBooked)
                bg-slate-900/30 border-slate-900 text-slate-600 line-through cursor-not-allowed
            @elseif($isPastTime)
                bg-slate-950/40 border-slate-900/60 text-slate-600/70 cursor-not-allowed opacity-40
            @elseif($selectedTime == $time) 
                bg-[#FF5A09] border-[#FF5A09] text-white shadow-lg shadow-[#FF5A09]/20 scale-[1.03]
            @else 
                bg-slate-900/60 border-slate-800 text-slate-300 hover:border-slate-600 hover:bg-slate-800/40
            @endif">
        {{ str_replace(':', '.', $time) }}
    </button>
@endforeach
                    </div>
                </div>
            </div>

            <div class="mt-10 flex justify-between items-center gap-4">
                <button wire:click="backToService" class="border border-slate-800 bg-slate-900/20 text-slate-400 hover:text-white hover:bg-slate-800/50 font-semibold px-6 py-4 rounded-xl transition-all text-sm">
                    ← Kembali
                </button>
                <button wire:click="nextToPayment" class="group bg-[#FF5A09] hover:bg-[#e04f08] text-white font-bold px-8 py-4 rounded-xl shadow-lg shadow-[#FF5A09]/20 transition-all duration-300 flex items-center gap-2 text-sm md:text-base tracking-wide">
                    Konfirmasi & Bayar <span class="group-hover:translate-x-1 transition-transform">➔</span>
                </button>
            </div>
        @endif

        {{-- ==================== STEP 4: RINGKASAN & INVOICE PEMBAYARAN ==================== --}}
        @if($currentStep == 4)
            <div class="text-center space-y-3 mb-10">
                <span class="text-xs font-bold tracking-widest text-emerald-500 uppercase bg-emerald-500/10 px-3 py-1 rounded-full">Langkah Akhir</span>
                <h1 class="text-3xl md:text-5xl font-black tracking-tight bg-gradient-to-r from-white via-slate-200 to-slate-400 bg-clip-text text-transparent">RINGKASAN <span class="text-[#FF5A09]">ORDER</span></h1>
                <p class="text-slate-400 text-sm md:text-base max-w-md mx-auto">Pastikan detail pesanan dan jadwal kedatanganmu sudah benar.</p>
            </div>

            <div class="bg-slate-900/40 backdrop-blur-md border border-slate-800/80 rounded-3xl p-6 md:p-8 space-y-8 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-[#FF5A09]/5 rounded-full blur-3xl pointer-events-none"></div>
                
                {{-- Detail Invoice --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 border-b border-slate-800/80 pb-6 text-left">
                    <div class="space-y-3">
                        <span class="text-[11px] font-bold uppercase tracking-widest text-slate-500 block">Waktu & Artist</span>
                        <div class="space-y-1.5">
                            <p class="font-extrabold text-xl text-white tracking-tight flex items-center gap-2">
                                📅 {{ date('d F Y', strtotime($selectedDate)) }}
                            </p>
                            <p class="font-semibold text-slate-300 text-sm flex items-center gap-2">
                                ⏱️ Pukul {{ $selectedTime }} WIB
                            </p>
                            <p class="text-[#FF5A09] font-bold text-sm bg-[#FF5A09]/10 px-3 py-1 rounded-md inline-block mt-1">
                                💈 Baberman: {{ $summaryBarber?->name ?? '-' }}
                            </p>
                        </div>
                    </div>
                    
                    <div class="space-y-3">
                        <span class="text-[11px] font-bold uppercase tracking-widest text-slate-500 block">Layanan Terpilih</span>
                        <div class="space-y-2.5 max-h-[150px] overflow-y-auto pr-2 custom-scrollbar">
                            @foreach($summaryServices as $item)
                                <div class="flex justify-between items-center bg-slate-900/60 border border-slate-800/50 p-2.5 rounded-xl text-sm">
                                    <span class="text-slate-300 font-medium">{{ $item->name }}</span>
                                    <span class="font-bold text-white">Rp {{ number_format($item->price, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- PILIHAN METODE PEMBAYARAN --}}
                <div class="text-left space-y-3 border-b border-slate-800/80 pb-6">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-slate-500 block">Pilih Metode Pembayaran</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        
                        <label class="relative flex items-center justify-between p-4 bg-slate-900/50 border rounded-2xl cursor-pointer transition-all duration-200 select-none
                            {{ $paymentMethod === 'cash' ? 'border-[#FF5A09] bg-[#FF5A09]/5 ring-1 ring-[#FF5A09]/30' : 'border-slate-800 hover:border-slate-700' }}">
                            <input type="radio" wire:model.live="paymentMethod" value="cash" class="sr-only">
                            <div class="flex items-center gap-3">
                                <div class="p-2 bg-[#FF5A09]/10 rounded-xl text-[#FF5A09]">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-white">Bayar di Kasir</p>
                                    <p class="text-xs text-slate-400">Tunai / QRIS setelah cukur</p>
                                </div>
                            </div>
                            <div class="w-5 h-5 rounded-full border flex items-center justify-center transition-all duration-200 {{ $paymentMethod === 'cash' ? 'border-[#FF5A09] bg-[#FF5A09]' : 'border-slate-700' }}">
                                @if($paymentMethod === 'cash')
                                    <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                                @endif
                            </div>
                        </label>

                        <label class="relative flex items-center justify-between p-4 bg-slate-900/50 border rounded-2xl cursor-pointer transition-all duration-200 select-none
                            {{ $paymentMethod === 'doku' ? 'border-[#FF5A09] bg-[#FF5A09]/5 ring-1 ring-[#FF5A09]/30' : 'border-slate-800 hover:border-slate-700' }}">
                            <input type="radio" wire:model.live="paymentMethod" value="doku" class="sr-only">
                            <div class="flex items-center gap-3">
                                <div class="p-2 bg-blue-500/10 rounded-xl text-blue-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-white">Online Payment</p>
                                    <p class="text-xs text-slate-400">Transfer / GoPay / ShopeePay</p>
                                </div>
                            </div>
                            <div class="w-5 h-5 rounded-full border flex items-center justify-center transition-all duration-200 {{ $paymentMethod === 'doku' ? 'border-[#FF5A09] bg-[#FF5A09]' : 'border-slate-700' }}">
                                @if($paymentMethod === 'doku')
                                    <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                                @endif
                            </div>
                        </label>

                    </div>
                </div>

                {{-- Grand Total & Submit --}}
                <div class="flex flex-col sm:flex-row justify-between items-center gap-5 pt-2">
                    <div class="text-center sm:text-left">
                        <span class="text-[11px] font-bold uppercase tracking-widest text-slate-500 block mb-0.5">Total Pembayaran</span>
                        <p class="text-3xl md:text-4xl font-black text-[#FF5A09] tracking-tight">Rp {{ number_format($summaryServices->sum('price'), 0, ',', '.') }}</p>
                    </div>
                    
                    <button wire:click="submitBooking" wire:loading.attr="disabled" class="w-full sm:w-auto bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 disabled:from-emerald-800 text-white font-black px-10 py-4 rounded-xl shadow-xl shadow-emerald-500/10 transition-all duration-300 text-sm md:text-base flex items-center justify-center gap-2 tracking-wide group">
                        <span wire:loading.remove class="flex items-center gap-2">
                            {{ $paymentMethod === 'cash' ? 'Konfirmasi Booking' : 'Konfirmasi Bayar' }}
                        </span>
                        <span wire:loading.flex class="flex items-center justify-center gap-2">
                            <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            Memproses...
                        </span>
                    </button>
                </div>
            </div>

            <div class="mt-10 flex justify-start">
                <button wire:click="backToTime" class="border border-slate-800 bg-slate-900/20 text-slate-400 hover:text-white hover:bg-slate-800/50 font-semibold px-6 py-4 rounded-xl transition-all text-sm">
                    ← Ganti Jadwal Waktu
                </button>
            </div>
        @endif

    </div>

    {{-- Doku payment uses direct redirect, no script library required --}}
</div>