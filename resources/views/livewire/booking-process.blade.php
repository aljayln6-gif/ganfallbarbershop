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

    $calcStep = 1;
    if ($this->selectedBarber) $calcStep = 2;
    if ($this->selectedBarber && !empty($this->selectedServices)) $calcStep = 3;
    if ($this->selectedBarber && !empty($this->selectedServices) && $this->selectedTime) $calcStep = 4;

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
        'summaryBarber' => Barber::find($this->selectedBarber),
        'calcStep' => $calcStep
    ];
});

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
                    $serviceNames = \App\Models\Service::whereIn('id', $this->selectedServices)->pluck('name')->implode(', ');
                    \Filament\Notifications\Notification::make()
                        ->title('Booking Web Baru (Bayar di Kasir)')
                        ->body("Pelanggan **" . auth()->user()->name . "** memesan jadwal tanggal {$dateFormatted} pukul {$timeFormatted}.\n\n**Layanan:** {$serviceNames}")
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
        $adminPhone = config('services.whatsapp.admin_number', '085786115658');
        $timeFormatted = $this->selectedTime ? date('H:i', strtotime($this->selectedTime)) : '';
        $dateFormatted = $this->selectedDate ? date('d F Y', strtotime($this->selectedDate)) : '';
        $barberName = \App\Models\Barber::find($this->selectedBarber)?->name ?? '-';
        $totalPrice = number_format($currentBooking->total_price, 0, ',', '.');
        $servicesText = \App\Models\Service::whereIn('id', $this->selectedServices)->pluck('name')->implode(', ');
        $customerName = auth()->user()->name;
        $customerPhone = auth()->user()->phone_number;
        $invoiceNo = "GNFL0298 - " . $currentBooking->id;
        
        $message = "*GANFALL BARBERSHOP*\n\n";
        $message .= "Halo {$customerName}, Anda telah melakukan reservasi via web.\n\n";
        $message .= "*Detail Reservasi:*\n";
        $message .= "No Reservasi: {$invoiceNo}\n";
        $message .= "Pelanggan: *{$customerName}*\n";
        $message .= "Layanan: {$servicesText}\n";
        $message .= "Barberman: {$barberName}\n";
        $message .= "Tanggal: *{$dateFormatted}*\n";
        $message .= "Jam: *{$timeFormatted}* WIB\n";
        $message .= "Total Biaya: Rp {$totalPrice}\n\n";
        $message .= "Metode Pembayaran: *Bayar di Kasir (Tunai/QRIS)*.";

        try {
            if (!empty($customerPhone)) {
                \App\Jobs\SendWhatsAppNotification::dispatch($customerPhone, $message);
            }
        } catch (\Exception $e) {
            Log::error('Failed to dispatch WhatsApp job: ' . $e->getMessage());
        }

        session()->flash('success', 'Booking berhasil! Pesanan Anda telah dilanjutkan.');
        return $this->redirect(route('booking.history'));
    }
};

?>

<div>
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Space+Grotesk:wght@400;500;600;700&display=swap');

    .booking-root {
        font-family: 'Space Grotesk', 'Inter', sans-serif;
    }

    /* Grain texture overlay */
    .grain-overlay::before {
        content: '';
        position: fixed;
        inset: 0;
        /* background-image dinonaktifkan karena filter feTurbulence SVG membuat browser Safari sangat lemot (rendering lag) */
        /* background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.04'/%3E%3C/svg%3E"); */
        pointer-events: none;
        z-index: 0;
        opacity: 0.4;
    }

    /* Ambient glow orbs */
    .ambient-orb-1 {
        position: absolute;
        width: 600px;
        height: 600px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(255,90,9,0.07) 0%, transparent 70%);
        top: -200px;
        right: -200px;
        pointer-events: none;
        z-index: 0;
        animation: orb-drift 12s ease-in-out infinite alternate;
    }

    .ambient-orb-2 {
        position: absolute;
        width: 500px;
        height: 500px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(99,102,241,0.05) 0%, transparent 70%);
        bottom: -100px;
        left: -150px;
        pointer-events: none;
        z-index: 0;
        animation: orb-drift 15s ease-in-out infinite alternate-reverse;
    }

    @keyframes orb-drift {
        0%   { transform: translate(0, 0) scale(1); }
        100% { transform: translate(30px, 40px) scale(1.08); }
    }

    /* Section divider line */
    .section-rule {
        display: flex;
        align-items: center;
        gap: 16px;
        margin-bottom: 2.5rem;
    }
    .section-rule::before, .section-rule::after {
        content: '';
        flex: 1;
        height: 1px;
        background: linear-gradient(to right, transparent, rgba(255,90,9,0.2), transparent);
    }

    /* Barber card glow on select */
    .barber-card-selected {
        box-shadow: 0 0 0 1px #FF5A09, 0 0 30px rgba(255,90,9,0.15), inset 0 0 30px rgba(255,90,9,0.03);
    }

    /* Service card */
    .service-card-selected {
        box-shadow: 0 0 0 1px rgba(255,90,9,0.6), 0 8px 24px rgba(255,90,9,0.12);
    }

    /* Time slot shimmer on hover */
    .time-slot {
        position: relative;
        overflow: hidden;
    }
    .time-slot::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, transparent 40%, rgba(255,255,255,0.04) 50%, transparent 60%);
        transform: translateX(-100%);
        transition: transform 0.5s ease;
    }
    .time-slot:hover::after {
        transform: translateX(100%);
    }

    /* Scrollbar */
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(255,90,9,0.3); border-radius: 99px; }

    /* Step section fade-in */
    .step-section {
        animation: step-in 0.5s cubic-bezier(0.22, 1, 0.36, 1) both;
    }
    @keyframes step-in {
        from { opacity: 0; transform: translateY(24px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    /* Receipt card */
    .receipt-card {
        background: linear-gradient(145deg, rgba(18,24,38,0.9), rgba(10,14,22,0.95));
        border: 1px solid rgba(255,255,255,0.06);
        box-shadow: 0 40px 80px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.03);
    }

    /* Submit button shimmer */
    .btn-confirm {
        position: relative;
        overflow: hidden;
        background: linear-gradient(135deg, #10b981, #059669);
        transition: all 0.3s ease;
    }
    .btn-confirm::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -60%;
        width: 40%;
        height: 200%;
        background: rgba(255,255,255,0.15);
        transform: skewX(-20deg);
        transition: left 0.6s ease;
    }
    .btn-confirm:hover::before { left: 130%; }
    .btn-confirm:hover { box-shadow: 0 12px 32px rgba(16,185,129,0.35); transform: translateY(-1px); }
    .btn-confirm:active { transform: translateY(0); }

    /* Photo ring pulse on select */
    @keyframes ring-pulse {
        0%, 100% { box-shadow: 0 0 0 2px rgba(255,90,9,0.4); }
        50% { box-shadow: 0 0 0 5px rgba(255,90,9,0.15); }
    }
    .photo-ring-active { animation: ring-pulse 2s ease-in-out infinite; }
</style>

<div class="booking-root grain-overlay relative min-h-screen bg-[#070c16] text-slate-100 pt-28 pb-24 antialiased overflow-x-hidden">

    {{-- Ambient background orbs --}}
    <div class="fixed inset-0 overflow-hidden pointer-events-none z-0">
        <div class="ambient-orb-1"></div>
        <div class="ambient-orb-2"></div>
    </div>

    <div class="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- FLASH ERROR MESSAGE --}}
        @if (session()->has('error'))
            <div class="mb-8 p-4 bg-red-500/10 border border-red-500/20 text-red-400 rounded-2xl text-sm font-medium flex items-center gap-3 backdrop-blur-md">
                <span class="flex h-2 w-2 relative shrink-0">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-red-500"></span>
                </span>
                {{ session('error') }}
            </div>
        @endif

        {{-- ── STEPPER ── --}}
        <div class="mb-16 max-w-sm mx-auto relative px-2">
            <div class="absolute top-5 left-0 right-0 h-px bg-slate-800 z-0 mx-10">
                <div class="h-full bg-gradient-to-r from-[#FF5A09] to-[#ff9a5c] transition-all duration-700 ease-in-out"
                     style="width: {{ (($calcStep - 1) / 3) * 100 }}%"></div>
            </div>
            <div class="flex items-center justify-between relative z-10">
                @foreach(['Barber', 'Layanan', 'Waktu', 'Bayar'] as $index => $stepName)
                    @php $stepNum = $index + 1; @endphp
                    <div class="flex flex-col items-center gap-2.5">
                        <div class="w-9 h-9 rounded-full flex items-center justify-center font-black text-xs transition-all duration-300
                            {{ $calcStep >= $stepNum
                                ? 'bg-[#FF5A09] text-white shadow-lg shadow-[#FF5A09]/40 ring-4 ring-[#FF5A09]/15'
                                : 'bg-slate-900 border border-slate-800 text-slate-600' }}">
                            @if($calcStep > $stepNum)
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            @else
                                {{ $stepNum }}
                            @endif
                        </div>
                        <span class="text-[10px] font-bold tracking-widest uppercase transition-colors {{ $calcStep >= $stepNum ? 'text-slate-300' : 'text-slate-700' }}">
                            {{ $stepName }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ==================== STEP 1: PILIH BARBER ==================== --}}
        <div class="step-section mb-24">

            {{-- Editorial Section Header --}}
            <div class="section-rule mb-10">
                <div class="flex flex-col items-center text-center shrink-0 px-4">
                    <span class="text-[9px] font-black tracking-[0.25em] text-[#FF5A09] uppercase mb-2">Step 01</span>
                    <h2 class="text-2xl sm:text-3xl md:text-4xl font-black tracking-tighter text-white leading-none">
                        PILIH <span style="background: linear-gradient(90deg,#FF5A09,#ff9a5c); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;">BARBERMAN</span>
                    </h2>
                    <p class="text-slate-500 text-xs mt-2 font-medium max-w-xs">Pilih barberman profesional yang siap mengubah penampilanmu.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @forelse($barbers as $barber)
                    @php 
                        $isBarberSelected = ($selectedBarber == $barber->id); 
                        $isInactive = (strtolower($barber->status) === 'inactive');
                    @endphp
                    
                    @if($isInactive)
                        <div class="relative bg-slate-900/25 border border-slate-800/40 rounded-2xl p-5 flex items-center gap-4 opacity-40 cursor-not-allowed select-none overflow-hidden">
                            <div class="w-[68px] h-[68px] rounded-xl bg-slate-800 border border-slate-700/50 overflow-hidden shrink-0">
                                @if($barber->photo)
                                    <img src="{{ asset('storage/' . $barber->photo) }}" alt="{{ $barber->name }}" class="w-full h-full object-cover grayscale">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-2xl">💈</div>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="font-bold text-base text-slate-500 line-through truncate">{{ $barber->name }}</h3>
                                <div class="inline-flex items-center gap-1.5 mt-1.5 text-[9px] bg-red-500/10 text-red-500 px-2 py-0.5 rounded-full font-black tracking-[0.15em] uppercase">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>
                                    Sedang Libur
                                </div>
                            </div>
                            <div class="text-[9px] font-black text-red-500/40 uppercase tracking-widest shrink-0">OFF</div>
                        </div>
                    @else
                        <div wire:click="$set('selectedBarber', {{ $barber->id }})" 
                             class="group relative backdrop-blur-sm border rounded-2xl p-5 flex items-center gap-4 cursor-pointer transition-all duration-300 overflow-hidden
                                {{ $isBarberSelected 
                                    ? 'bg-[#FF5A09]/5 barber-card-selected' 
                                    : 'bg-slate-900/40 border-slate-800/60 hover:border-slate-700 hover:bg-slate-900/60' }}">

                            @if($isBarberSelected)
                                <div class="absolute inset-0 bg-gradient-to-br from-[#FF5A09]/8 to-transparent pointer-events-none"></div>
                            @endif

                            {{-- Photo --}}
                            <div class="relative shrink-0">
                                <div class="w-[68px] h-[68px] rounded-xl overflow-hidden border-2 transition-all duration-300
                                    {{ $isBarberSelected ? 'border-[#FF5A09] photo-ring-active' : 'border-slate-700/50 group-hover:border-slate-600' }}">
                                    @if($barber->photo)
                                        <img src="{{ asset('storage/' . $barber->photo) }}" alt="{{ $barber->name }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-2xl bg-slate-800">💈</div>
                                    @endif
                                </div>
                                <span class="absolute -bottom-1 -right-1 w-3 h-3 rounded-full bg-emerald-400 border-2 border-[#070c16] shadow-sm shadow-emerald-400/50"></span>
                            </div>

                            {{-- Info --}}
                            <div class="flex-1 min-w-0 relative">
                                <h3 class="font-bold text-lg text-white group-hover:text-[#FF5A09] transition-colors duration-300 truncate">{{ $barber->name }}</h3>
                                <div class="flex items-center gap-1.5 mt-1">
                                    <svg class="w-3 h-3 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    <span class="text-[11px] text-slate-400 font-medium">Professional Barberman</span>
                                </div>
                                <div class="mt-1.5 text-[9px] font-black uppercase tracking-[0.15em] text-emerald-400">✓ Tersedia</div>
                            </div>

                            {{-- Selector --}}
                            <div class="shrink-0 w-6 h-6 rounded-full border-2 flex items-center justify-center transition-all duration-300
                                {{ $isBarberSelected ? 'border-[#FF5A09] bg-[#FF5A09] shadow-md shadow-[#FF5A09]/40' : 'border-slate-700 group-hover:border-slate-500' }}">
                                @if($isBarberSelected)
                                    <svg class="h-3 w-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                @endif
                            </div>
                        </div>
                    @endif
                @empty
                    <div class="col-span-2 border border-dashed border-slate-800 rounded-2xl p-16 text-center">
                        <div class="text-4xl mb-3">💈</div>
                        <p class="text-slate-500 font-medium">Belum ada barberman terdaftar.</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- ==================== STEP 2: PILIH LAYANAN ==================== --}}
        @if($selectedBarber)
        <div class="step-section mb-24">

            <div class="section-rule mb-10">
                <div class="flex flex-col items-center text-center shrink-0 px-4">
                    <span class="text-[9px] font-black tracking-[0.25em] text-[#FF5A09] uppercase mb-2">Step 02</span>
                    <h2 class="text-3xl md:text-4xl font-black tracking-tighter text-white leading-none">
                        PILIH <span style="background: linear-gradient(90deg,#FF5A09,#ff9a5c); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;">LAYANAN</span>
                    </h2>
                    <p class="text-slate-500 text-xs mt-2 font-medium max-w-xs">Treatment premium terbaik dari kami, bisa pilih lebih dari satu.</p>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2 sm:gap-3 md:gap-4">
                @foreach($services as $service)
                    @php $isSvcSelected = in_array($service->id, $selectedServices ?? []); @endphp
                    <label class="group relative flex flex-col justify-between p-4 rounded-2xl border cursor-pointer select-none transition-all duration-200
                        {{ $isSvcSelected 
                            ? 'bg-[#FF5A09]/5 border-[#FF5A09]/50 service-card-selected' 
                            : 'bg-slate-900/50 border-slate-800/60 hover:border-slate-700 hover:bg-slate-900/80' }}">
                        <input type="checkbox" wire:model.live="selectedServices" value="{{ $service->id }}" class="sr-only">

                        <div class="flex justify-between items-start gap-2 mb-3">
                            <h3 class="font-bold text-sm text-white leading-tight capitalize line-clamp-2 flex-1">{{ $service->name }}</h3>
                            <div class="shrink-0 w-[18px] h-[18px] rounded-md border flex items-center justify-center transition-all duration-200 mt-0.5
                                {{ $isSvcSelected ? 'bg-[#FF5A09] border-[#FF5A09]' : 'border-slate-600 group-hover:border-slate-400' }}">
                                @if($isSvcSelected)
                                    <svg class="w-2.5 h-2.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-1 text-[10px] text-slate-500 font-semibold mb-2">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            {{ $service->duration }} menit
                        </div>

                        <p class="text-[10px] text-slate-500/80 leading-relaxed line-clamp-2 min-h-[28px] mb-3">
                            {{ $service->description ?? 'Perawatan rambut premium.' }}
                        </p>

                        <div class="pt-2.5 border-t border-slate-800/50 flex items-center justify-between">
                            <span class="text-[9px] text-slate-600 uppercase font-black tracking-widest">Harga</span>
                            <span class="text-sm font-black {{ $isSvcSelected ? 'text-[#FF5A09]' : 'text-slate-300' }}">
                                Rp {{ number_format($service->price, 0, ',', '.') }}
                            </span>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>
        @endif

        {{-- ==================== STEP 3: PILIH JADWAL TANGGAL & JAM ==================== --}}
        @if($selectedBarber && !empty($selectedServices))
        <div class="step-section mb-24">

            <div class="section-rule mb-10">
                <div class="flex flex-col items-center text-center shrink-0 px-4">
                    <span class="text-[9px] font-black tracking-[0.25em] text-[#FF5A09] uppercase mb-2">Step 03</span>
                    <h2 class="text-2xl sm:text-3xl md:text-4xl font-black tracking-tighter text-white leading-none">
                        ATUR <span style="background: linear-gradient(90deg,#FF5A09,#ff9a5c); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;">JADWAL</span>
                    </h2>
                    <p class="text-slate-500 text-xs mt-2 font-medium max-w-xs">Tentukan tanggal dan slot waktu kedatanganmu.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 items-start">

                {{-- Date Picker --}}
                <div class="bg-slate-900/50 backdrop-blur-sm border border-slate-800/60 rounded-2xl p-5 space-y-3">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-[#FF5A09]/10 flex items-center justify-center">
                            <svg class="w-3.5 h-3.5 text-[#FF5A09]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <label class="text-[9px] font-black uppercase tracking-[0.15em] text-slate-500">Pilih Tanggal</label>
                    </div>
                    <input type="date" min="{{ date('Y-m-d') }}" wire:model.live="selectedDate"
                        class="w-full bg-slate-950/80 border border-slate-800/60 text-white rounded-xl px-4 py-3.5 focus:outline-none focus:border-[#FF5A09] focus:ring-1 focus:ring-[#FF5A09]/30 text-sm font-bold cursor-pointer appearance-none transition-all duration-200"
                        style="color-scheme: dark;">
                    <p class="text-[10px] text-slate-600">Pilih tanggal mulai hari ini.</p>
                </div>

                {{-- Time Slots --}}
                <div class="bg-slate-900/50 backdrop-blur-sm border border-slate-800/60 rounded-2xl p-5 md:col-span-2 space-y-4">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-[#FF5A09]/10 flex items-center justify-center">
                            <svg class="w-3.5 h-3.5 text-[#FF5A09]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <label class="text-[9px] font-black uppercase tracking-[0.15em] text-slate-500">Slot Waktu Tersedia</label>
                    </div>
                    
                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                        @foreach($availableTimes as $time)
    @php 
        $isBooked = in_array($time, $bookedTimes); 
        date_default_timezone_set('Asia/Jakarta');
        $isToday = $selectedDate === date('Y-m-d');
        $slotTimestamp = strtotime(date('Y-m-d ') . trim($time));
        $currentTimestamp = time();
        $isPastTime = $isToday && ($slotTimestamp <= $currentTimestamp);
        $isDisabled = $isBooked;
        $isSelected = ($selectedTime == $time);
    @endphp

    @if(!$isPastTime)
    <button 
        type="button"
        wire:click="$set('selectedTime', '{{ $time }}')" 
        {{ $isDisabled ? 'disabled' : '' }}
        class="time-slot py-3.5 rounded-xl border font-bold text-xs tracking-wider transition-all duration-200 flex flex-col items-center justify-center gap-1
            @if($isBooked)
                bg-slate-900/20 border-slate-800/30 text-slate-700 cursor-not-allowed
            @elseif($isSelected) 
                bg-[#FF5A09] border-[#FF5A09] text-white shadow-lg shadow-[#FF5A09]/30 scale-[1.04]
            @else 
                bg-slate-900/60 border-slate-800/60 text-slate-400 hover:border-[#FF5A09]/50 hover:text-white hover:bg-slate-800/60
            @endif">
        <span class="font-black text-sm">{{ str_replace(':', '.', $time) }}</span>
        @if($isBooked)
            <span class="text-[8px] font-black text-red-500/60 uppercase tracking-widest">Penuh</span>
        @elseif($isSelected)
            <span class="text-[8px] font-black text-white/60 uppercase tracking-widest">Dipilih</span>
        @endif
    </button>
    @endif
@endforeach
                    </div>

                    {{-- Legend --}}
                    <div class="flex items-center gap-5 pt-2 border-t border-slate-800/40">
                        <div class="flex items-center gap-1.5">
                            <div class="w-2.5 h-2.5 rounded-sm bg-[#FF5A09]"></div>
                            <span class="text-[10px] text-slate-500 font-medium">Dipilih</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <div class="w-2.5 h-2.5 rounded-sm bg-slate-800/30 border border-slate-700/30"></div>
                            <span class="text-[10px] text-slate-500 font-medium">Penuh</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <div class="w-2.5 h-2.5 rounded-sm bg-slate-800/60 border border-slate-700/60"></div>
                            <span class="text-[10px] text-slate-500 font-medium">Tersedia</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- ==================== STEP 4: RINGKASAN & INVOICE PEMBAYARAN ==================== --}}
        @if($selectedBarber && !empty($selectedServices) && $selectedTime)
        <div class="step-section mb-10">

            <div class="section-rule mb-10">
                <div class="flex flex-col items-center text-center shrink-0 px-4">
                    <span class="text-[9px] font-black tracking-[0.25em] text-emerald-400 uppercase mb-2">✦ Langkah Akhir</span>
                    <h2 class="text-2xl sm:text-3xl md:text-4xl font-black tracking-tighter text-white leading-none">
                        RINGKASAN <span style="background: linear-gradient(90deg,#FF5A09,#ff9a5c); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;">ORDER</span>
                    </h2>
                    <p class="text-slate-500 text-xs mt-2 font-medium max-w-xs">Pastikan detail pesanan dan jadwal kedatanganmu sudah benar.</p>
                </div>
            </div>

            {{-- Receipt Card --}}
            <div class="receipt-card rounded-3xl p-6 md:p-8 space-y-7 relative overflow-hidden">

                {{-- Decorative corner orbs --}}
                <div class="absolute -top-24 -right-24 w-64 h-64 bg-[#FF5A09]/6 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-24 -left-24 w-48 h-48 bg-indigo-500/4 rounded-full blur-3xl pointer-events-none"></div>

                {{-- Receipt Header --}}
                <div class="flex items-center justify-between pb-5 border-b border-slate-800/50">
                    <div>
                        <div class="text-[9px] font-black tracking-[0.2em] text-[#FF5A09] uppercase mb-0.5">Ganfall Barbershop</div>
                        <div class="text-xs text-slate-500 font-medium">Reservasi via Web</div>
                    </div>
                    <div class="flex items-center gap-2 px-3 py-1.5 bg-emerald-500/10 border border-emerald-500/20 rounded-full">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span class="text-[9px] font-black text-emerald-400 uppercase tracking-[0.15em]">Siap Dikonfirmasi</span>
                    </div>
                </div>

                {{-- Detail Grid --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-7">

                    {{-- Schedule Info --}}
                    <div class="space-y-4">
                        <span class="text-[9px] font-black uppercase tracking-[0.15em] text-slate-600 block">Jadwal & Barberman</span>
                        <div class="space-y-3">

                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl bg-slate-800/80 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4 text-[#FF5A09]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                </div>
                                <div>
                                    <div class="text-[10px] text-slate-500 font-medium mb-0.5">Tanggal</div>
                                    <div class="font-bold text-white text-sm">{{ date('d F Y', strtotime($selectedDate)) }}</div>
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl bg-slate-800/80 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4 text-[#FF5A09]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                                <div>
                                    <div class="text-[10px] text-slate-500 font-medium mb-0.5">Waktu</div>
                                    <div class="font-bold text-white text-sm">Pukul {{ $selectedTime }} WIB</div>
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl bg-[#FF5A09]/10 border border-[#FF5A09]/20 flex items-center justify-center shrink-0 overflow-hidden">
                                    @if($summaryBarber?->photo)
                                        <img src="{{ asset('storage/' . $summaryBarber->photo) }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-sm">💈</span>
                                    @endif
                                </div>
                                <div>
                                    <div class="text-[10px] text-slate-500 font-medium mb-0.5">Barberman</div>
                                    <div class="font-bold text-[#FF5A09] text-sm">{{ $summaryBarber?->name ?? '-' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Services --}}
                    <div class="space-y-3">
                        <span class="text-[9px] font-black uppercase tracking-[0.15em] text-slate-600 block">Layanan Terpilih</span>
                        <div class="space-y-2 max-h-[170px] overflow-y-auto custom-scrollbar pr-1">
                            @foreach($summaryServices as $item)
                                <div class="flex justify-between items-center bg-slate-950/60 border border-slate-800/40 px-3 py-2.5 rounded-xl">
                                    <span class="text-slate-300 font-medium text-sm">{{ $item->name }}</span>
                                    <span class="font-bold text-white text-sm shrink-0 ml-2">Rp {{ number_format($item->price, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Payment Method --}}
                <div class="space-y-3 pt-2 border-t border-slate-800/50">
                    <span class="text-[9px] font-black uppercase tracking-[0.15em] text-slate-600 block">Metode Pembayaran</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

                        <label class="relative flex items-center gap-3 p-4 border rounded-2xl cursor-pointer transition-all duration-200 select-none
                            {{ $paymentMethod === 'cash' ? 'bg-[#FF5A09]/5 border-[#FF5A09]/50' : 'bg-slate-950/50 border-slate-800/50 hover:border-slate-700' }}">
                            <input type="radio" wire:model.live="paymentMethod" value="cash" class="sr-only">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $paymentMethod === 'cash' ? 'bg-[#FF5A09]/15' : 'bg-slate-800/80' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 {{ $paymentMethod === 'cash' ? 'text-[#FF5A09]' : 'text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-bold text-white">Bayar di Kasir</p>
                                <p class="text-xs text-slate-500 mt-0.5">Tunai / QRIS setelah cukur</p>
                            </div>
                            <div class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 transition-all duration-200 {{ $paymentMethod === 'cash' ? 'border-[#FF5A09] bg-[#FF5A09]' : 'border-slate-700' }}">
                                @if($paymentMethod === 'cash')
                                    <svg class="w-2.5 h-2.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                                @endif
                            </div>
                        </label>

                        <label class="relative flex items-center gap-3 p-4 border rounded-2xl cursor-pointer transition-all duration-200 select-none
                            {{ $paymentMethod === 'doku' ? 'bg-blue-500/5 border-blue-500/40' : 'bg-slate-950/50 border-slate-800/50 hover:border-slate-700' }}">
                            <input type="radio" wire:model.live="paymentMethod" value="doku" class="sr-only">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $paymentMethod === 'doku' ? 'bg-blue-500/15' : 'bg-slate-800/80' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 {{ $paymentMethod === 'doku' ? 'text-blue-400' : 'text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-bold text-white">Online Payment</p>
                                <p class="text-xs text-slate-500 mt-0.5">Qris</p>
                            </div>
                            <div class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 transition-all duration-200 {{ $paymentMethod === 'doku' ? 'border-[#FF5A09] bg-[#FF5A09]' : 'border-slate-700' }}">
                                @if($paymentMethod === 'doku')
                                    <svg class="w-2.5 h-2.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                                @endif
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Grand Total & CTA --}}
                <div class="flex flex-col sm:flex-row justify-between items-center gap-6 pt-5 border-t border-dashed border-slate-800/50">
                    <div class="text-center sm:text-left">
                        <span class="text-[9px] font-black uppercase tracking-[0.15em] text-slate-600 block mb-1">Total Pembayaran</span>
                        <p class="text-3xl sm:text-4xl md:text-5xl font-black tracking-tighter leading-none" style="background: linear-gradient(135deg,#FF5A09,#ff9a5c); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;">
                            Rp {{ number_format($summaryServices->sum('price'), 0, ',', '.') }}
                        </p>
                        <span class="text-[10px] text-slate-600 font-medium mt-1 block">Sudah termasuk semua layanan</span>
                    </div>
                    
                    <button wire:click="submitBooking" wire:loading.attr="disabled"
                        class="btn-confirm w-full sm:w-auto text-white font-black px-10 py-4 rounded-2xl text-sm flex items-center justify-center gap-2.5 tracking-wide shadow-xl shadow-emerald-500/20 disabled:opacity-60 disabled:cursor-not-allowed">
                        <span wire:loading.remove class="flex items-center gap-2.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            {{ $paymentMethod === 'cash' ? 'Konfirmasi Booking' : 'Konfirmasi & Bayar' }}
                        </span>
                        <span wire:loading.flex class="flex items-center justify-center gap-2.5">
                            <svg class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Memproses...
                        </span>
                    </button>
                </div>
            </div>
        </div>
        @endif

    </div>

    {{-- Doku payment uses direct redirect, no script library required --}}
</div>
</div>