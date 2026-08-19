<?php

use Livewire\Volt\Component;
use App\Models\Booking;
use App\Models\Testimonial;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    public $comments = [];
    public $ratings = [];

    public function with(): array
    {
        return [
            'bookings' => Booking::with('barber')->where('user_id', Auth::id())
                                 ->orderBy('created_at', 'desc')
                                 ->get(),
        ];
    }

    public function notifyAdmin($bookingId)
    {
        $booking = Booking::with('barber', 'services')->find($bookingId);
        if (!$booking) return;

        $adminPhone = config('services.whatsapp.admin_number', '085786115658');
        $timeFormatted = \Carbon\Carbon::parse($booking->start_time)->format('H:i');
        $dateFormatted = \Carbon\Carbon::parse($booking->booking_date)->format('d F Y');
        $barberName = $booking->barber ? $booking->barber->name : '-';
        $totalPrice = number_format($booking->total_price, 0, ',', '.');
        $servicesText = $booking->services ? $booking->services->pluck('name')->implode(', ') : '-';
        $customerName = Auth::user()->name;
        $customerPhone = Auth::user()->phone_number;
        $formattedBookingId = str_pad($booking->id, 2, '0', STR_PAD_LEFT);
        $monthDay = \Carbon\Carbon::parse($booking->created_at)->format('md');
        $invoiceNo = "GNFL{$monthDay} - {$formattedBookingId}";
        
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
        $message .= "Metode Pembayaran: *Pembayaran Online (DOKU)*.";

        try {
            $waService = app(\App\Services\WhatsAppService::class);
            $waService->sendMessage($adminPhone, $message);
            if (!empty($customerPhone)) {
                $waService->sendMessage($customerPhone, $message);
            }
            session()->flash('notif_success_' . $booking->id, 'Pesan berhasil dikirim!');
        } catch (\Exception $e) {
            session()->flash('notif_error_' . $booking->id, 'Gagal mengirim pesan.');
        }
    }

    public function saveReview($bookingId)
    {
        if (empty($this->comments[$bookingId])) {
            return;
        }

        $rating = $this->ratings[$bookingId] ?? 5;
        $comment = $this->comments[$bookingId];

        // Simpan data ke database phpMyAdmin
        Testimonial::create([
            'user_id' => Auth::id(),
            'booking_id' => $bookingId,
            'comment' => $comment,
            'rating' => $rating,
        ]);

        unset($this->comments[$bookingId]);
        unset($this->ratings[$bookingId]);

        session()->flash('success_' . $bookingId, 'Ulasan berhasil diterbitkan!');
    }
};
?>

<div class="history-root grain-overlay relative min-h-screen bg-[#070c16] text-slate-100 pt-24 pb-24 antialiased overflow-x-hidden">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Space+Grotesk:wght@400;500;600;700&display=swap');
        .history-root { font-family: 'Space Grotesk', 'Inter', sans-serif; }
        .grain-overlay::before {
            content: ''; position: fixed; inset: 0;
            /* background-image dinonaktifkan karena membuat Safari sangat lemot (rendering lag) */
            /* background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.04'/%3E%3C/svg%3E"); */
            pointer-events: none; z-index: 0; opacity: 0.4;
        }
        .receipt-card {
            background: linear-gradient(145deg, rgba(18,24,38,0.9), rgba(10,14,22,0.95));
            border: 1px solid rgba(255,255,255,0.06);
            box-shadow: 0 40px 80px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.03);
            transition: all 0.3s ease;
        }
        .receipt-card:hover {
            border-color: rgba(255,90,9,0.3);
            box-shadow: 0 40px 80px rgba(0,0,0,0.6), 0 0 0 1px rgba(255,90,9,0.3), 0 0 30px rgba(255,90,9,0.05);
            transform: translateY(-2px);
        }
        .ambient-glow {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.15;
            pointer-events: none;
            z-index: 0;
        }
    </style>

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Header Section --}}
        <div class="flex flex-col items-center text-center mb-16 px-4">
            <span class="text-[9px] font-black tracking-[0.25em] text-[#FF5A09] uppercase mb-2">History</span>
            <h2 class="text-3xl sm:text-4xl md:text-5xl font-black tracking-tighter text-white leading-none">
                RIWAYAT <span style="background: linear-gradient(90deg,#FF5A09,#ff9a5c); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;">BOOKING</span>
            </h2>
            <p class="text-slate-500 text-xs sm:text-sm mt-3 font-medium max-w-md">
                Pantau status reservasi potongan rambutmu di Ganfall Barbershop secara real-time.
            </p>
        </div>

        @if($bookings->isEmpty())
            <div class="receipt-card max-w-lg mx-auto rounded-3xl p-10 text-center relative overflow-hidden">
                <div class="w-16 h-16 mx-auto bg-slate-800/80 rounded-2xl flex items-center justify-center mb-5 border border-slate-700/50">
                    <span class="text-2xl">💈</span>
                </div>
                <h3 class="text-lg font-bold text-white mb-2">Belum Ada Reservasi</h3>
                <p class="text-slate-500 text-xs font-medium mb-6">Mulai perjalanan gaya barumu dengan memesan jadwal cukur pertamamu sekarang.</p>
                <a href="{{ route('booking') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-gradient-to-r from-[#FF5A09] to-[#ff9a5c] text-white text-xs font-black uppercase tracking-widest hover:scale-105 transition-transform duration-300 shadow-lg shadow-[#FF5A09]/25">
                    Booking Sekarang
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 relative">
                {{-- Ambient orbs just for the grid background --}}
                <div class="fixed inset-0 overflow-hidden pointer-events-none z-0">
                    <div class="ambient-glow bg-[#FF5A09] w-[500px] h-[500px] top-1/4 -left-32"></div>
                    <div class="ambient-glow bg-indigo-500 w-[400px] h-[400px] bottom-1/4 -right-20"></div>
                </div>

                @foreach($bookings as $booking)
                    @php
                        $isPaid = strtolower($booking->payment_status) === 'paid' || strtolower($booking->payment_status) === 'settlement';
                        $statusColor = match(strtolower($booking->status)) {
                            'pending' => 'text-yellow-400 bg-yellow-400/10 border-yellow-400/20',
                            'confirmed', 'process' => 'text-blue-400 bg-blue-400/10 border-blue-400/20',
                            'success', 'completed' => 'text-emerald-400 bg-emerald-400/10 border-emerald-400/20',
                            'failed', 'canceled' => 'text-rose-400 bg-rose-400/10 border-rose-400/20',
                            default => 'text-slate-400 bg-slate-800 border-slate-700'
                        };
                        $paymentColor = $isPaid 
                            ? 'text-emerald-400 bg-emerald-400/10 border-emerald-400/20' 
                            : 'text-rose-400 bg-rose-400/10 border-rose-400/20';
                    @endphp

                    <div class="receipt-card rounded-3xl p-6 sm:p-7 flex flex-col justify-between relative overflow-hidden group">
                        
                        {{-- Top Header: ID & Status --}}
                        <div class="flex justify-between items-start mb-5 border-b border-slate-800/60 pb-5">
                            <div>
                                <p class="text-[9px] font-black tracking-[0.2em] text-[#FF5A09] uppercase mb-1">GNFL{{ \Carbon\Carbon::parse($booking->created_at)->format('md') }} - {{ str_pad($booking->id, 2, '0', STR_PAD_LEFT) }}</p>
                                <p class="text-xs text-slate-500 font-medium">{{ \Carbon\Carbon::parse($booking->created_at)->format('d M Y, H:i') }}</p>
                            </div>
                            <div class="px-2.5 py-1 text-[9px] font-black uppercase tracking-widest rounded-md border {{ $statusColor }}">
                                {{ $booking->status }}
                            </div>
                        </div>

                        {{-- Schedule Details --}}
                        <div class="space-y-4 mb-6">

                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-[#FF5A09]/10 border border-[#FF5A09]/20 flex items-center justify-center shrink-0 overflow-hidden">
                                    @if($booking->barber && $booking->barber->photo)
                                        <img src="{{ asset('storage/' . $booking->barber->photo) }}" class="w-full h-full object-cover grayscale group-hover:grayscale-0 transition duration-500">
                                    @else
                                        <span class="text-lg">✂️</span>
                                    @endif
                                </div>
                                <div>
                                    <p class="text-[10px] font-semibold text-slate-500 uppercase tracking-widest">Barberman</p>
                                    <p class="font-bold text-white text-sm">{{ $booking->barber->name ?? '-' }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3 mb-6 bg-slate-900/40 rounded-2xl p-4 border border-slate-800/50">
                            <div class="flex justify-between items-center text-xs">
                                <span class="font-medium text-slate-500">Tipe Pesanan</span>
                                <span class="font-bold text-white capitalize">{{ $booking->type }}</span>
                            </div>
                            <div class="flex justify-between items-center text-xs border-t border-slate-800/50 pt-3">
                                <span class="font-medium text-slate-500">Jadwal</span>
                                <span class="font-bold text-white text-right">
                                    {{ \Carbon\Carbon::parse($booking->booking_date)->format('d M Y') }} <span class="text-[#FF5A09] mx-1">•</span> {{ \Carbon\Carbon::parse($booking->start_time)->format('H:i') }}
                                </span>
                            </div>
                            <div class="flex justify-between items-center text-xs border-t border-slate-800/50 pt-3">
                                <span class="font-medium text-slate-500">Pembayaran</span>
                                <span class="px-2 py-0.5 rounded-md border text-[9px] font-black tracking-widest uppercase {{ $paymentColor }}">
                                    {{ $booking->payment_status }}
                                </span>
                            </div>
                        </div>

                        {{-- Total Price --}}
                        <div class="flex justify-between items-end border-t border-dashed border-slate-700/60 pt-5 mb-5">
                            <span class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Total Biaya</span>
                            <span class="text-2xl font-black text-white leading-none">
                                Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                            </span>
                        </div>

                        {{-- Action Buttons --}}
                        <div class="mt-auto space-y-3">
                            {{-- SEKSI WA KONFIRMASI (ONLINE PAYMENT) --}}
                            @if($booking->payment_method === 'doku' && !$isPaid)
                                <div>
                                    <button wire:click="notifyAdmin({{ $booking->id }})" wire:loading.attr="disabled" 
                                        class="w-full flex items-center justify-center gap-2 bg-[#25D366]/10 border border-[#25D366]/30 hover:bg-[#25D366]/20 disabled:opacity-50 disabled:cursor-not-allowed text-[#25D366] text-xs font-bold py-3 px-4 rounded-xl transition duration-200">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M12.031 0C5.385 0 0 5.385 0 12.031c0 2.12.553 4.186 1.602 6L.251 24l6.143-1.611A11.96 11.96 0 0012.031 24c6.646 0 12.031-5.385 12.031-12.031S18.677 0 12.031 0zm0 22.015c-1.802 0-3.565-.483-5.111-1.4l-.367-.217-3.8.997 1.015-3.705-.237-.378a9.986 9.986 0 01-1.515-5.328c0-5.545 4.512-10.056 10.057-10.056 2.688 0 5.215 1.047 7.115 2.948A9.988 9.988 0 0122.088 11.99c0 5.545-4.512 10.056-10.057 10.056zm5.526-7.557c-.303-.152-1.792-.884-2.071-.986-.279-.101-.482-.152-.685.152-.202.303-.785.986-.962 1.188-.177.202-.354.228-.657.076-2.148-1.074-3.553-2.617-4.475-4.215-.152-.253.152-.253.456-.86.076-.152.038-.279-.019-.38-.057-.101-.685-1.652-.938-2.261-.247-.594-.497-.514-.685-.523-.177-.009-.38-.009-.582-.009s-.532.076-.811.38c-.279.303-1.065 1.039-1.065 2.534 0 1.495 1.09 2.939 1.242 3.141.152.202 2.148 3.277 5.2 4.595 2.274.981 3.167.859 3.738.733.652-.145 2.071-.847 2.362-1.666.291-.82.291-1.522.202-1.666-.089-.145-.317-.221-.62-.373z"/>
                                        </svg>
                                        Kabari Admin via WA
                                    </button>
                                    @if (session()->has('notif_success_' . $booking->id))
                                        <p class="mt-2 text-[10px] text-emerald-400 font-medium">✓ {{ session('notif_success_' . $booking->id) }}</p>
                                    @endif
                                    @if (session()->has('notif_error_' . $booking->id))
                                        <p class="mt-2 text-[10px] text-rose-400 font-medium">✕ {{ session('notif_error_' . $booking->id) }}</p>
                                    @endif
                                </div>
                            @endif

                            {{-- SEKSI FORM TESTIMONI --}}
                            @if($isPaid || strtolower($booking->status) === 'completed')
                                @php
                                    $alreadyReviewed = \App\Models\Testimonial::where('booking_id', $booking->id)->exists();
                                @endphp

                                @if(!$alreadyReviewed && !session()->has('success_' . $booking->id))
                                    <form wire:submit.prevent="saveReview({{ $booking->id }})" class="space-y-3 bg-slate-900/50 p-4 rounded-2xl border border-slate-800">
                                        <div>
                                            <label class="block text-[10px] font-black tracking-widest text-slate-500 uppercase mb-1.5">Rating</label>
                                            <select wire:model="ratings.{{ $booking->id }}" class="block w-full text-xs bg-slate-950 text-slate-300 border border-slate-700/50 rounded-xl px-3 py-2.5 focus:outline-none focus:border-[#FF5A09] focus:ring-1 focus:ring-[#FF5A09]/30 appearance-none">
                                                <option value="5">⭐⭐⭐⭐⭐ (Sangat Puas)</option>
                                                <option value="4">⭐⭐⭐⭐ (Puas)</option>
                                                <option value="3">⭐⭐⭐ (Cukup)</option>
                                                <option value="2">⭐⭐ (Kurang)</option>
                                                <option value="1">⭐ (Kecewa)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-black tracking-widest text-slate-500 uppercase mb-1.5">Ulasan</label>
                                            <textarea wire:model="comments.{{ $booking->id }}" placeholder="Bagaimana pengalaman cukurmu?" required rows="2"
                                                class="w-full text-xs bg-slate-950 text-slate-300 placeholder-slate-600 border border-slate-700/50 rounded-xl p-3 focus:outline-none focus:border-[#FF5A09] focus:ring-1 focus:ring-[#FF5A09]/30 resize-none"></textarea>
                                        </div>
                                        <button type="submit" class="w-full bg-gradient-to-r from-[#FF5A09] to-[#ff9a5c] text-white text-xs font-black uppercase tracking-widest py-2.5 px-4 rounded-xl transition duration-200 shadow-lg shadow-[#FF5A09]/20 hover:scale-[1.02]">
                                            Kirim Ulasan
                                        </button>
                                    </form>
                                @else
                                    <div class="bg-emerald-500/10 border border-emerald-500/20 rounded-xl p-3">
                                        <p class="text-[10px] text-emerald-400 font-bold flex items-center justify-center gap-1.5 uppercase tracking-wider">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                            Terima Kasih atas Ulasannya
                                        </p>
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>