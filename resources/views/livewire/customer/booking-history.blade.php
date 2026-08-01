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
            'bookings' => Booking::where('user_id', Auth::id())
                                 ->orderBy('created_at', 'desc')
                                 ->get(),
        ];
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

<div class="py-12 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-white min-h-screen bg-slate-900">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
            Riwayat <span class="text-orange-500">Booking</span> Kamu
        </h1>
        <p class="mt-2 text-sm text-slate-400">
            Pantau status reservasi potongan rambutmu di Ganfall Barbershop secara real-time.
        </p>
    </div>

    @if($bookings->isEmpty())
        <div class="bg-slate-800 border border-slate-700 rounded-2xl p-8 text-center">
            <svg class="mx-auto h-12 w-12 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
            <p class="mt-4 text-slate-400 text-lg font-medium">Kamu belum pernah melakukan booking apapun.</p>
            <a href="{{ route('booking') }}" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-orange-600 hover:bg-orange-700 transition duration-200">
                Booking Sekarang
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($bookings as $booking)
                <div class="bg-slate-800 border border-slate-700 rounded-2xl p-6 shadow-xl flex flex-col justify-between hover:border-orange-500/50 transition duration-300">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <span class="px-3 py-1 text-xs font-semibold rounded-full bg-slate-700 text-orange-400 capitalize">
                                {{ $booking->type }}
                            </span>
                            <span class="text-sm text-slate-400">
                                {{ \Carbon\Carbon::parse($booking->booking_date)->format('d M Y') }}
                            </span>
                        </div>
                        
                        <div class="border-b border-slate-700 pb-4 mb-4">
                            <p class="text-xs text-slate-400 uppercase tracking-wider">Jam Kedatangan</p>
                            <p class="text-xl font-bold text-white">{{ \Carbon\Carbon::parse($booking->start_time)->format('H:i') }} WIB</p>
                        </div>

                        <div class="space-y-2">
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-400">Status Reservasi:</span>
                                <span class="font-bold text-yellow-400 capitalize">{{ $booking->status }}</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-400">Pembayaran:</span>
                                <span class="font-bold text-green-400 uppercase">{{ $booking->payment_status }}</span>
                            </div>
                        </div>



                        {{-- SEKSI FORM TESTIMONI --}}
                        @if(strtolower($booking->payment_status) === 'paid')
                            @php
                                $alreadyReviewed = \App\Models\Testimonial::where('booking_id', $booking->id)->exists();
                            @endphp

                            <div class="mt-4 pt-4 border-t border-slate-700/60">
                                @if(!$alreadyReviewed && !session()->has('success_' . $booking->id))
                                    <form wire:submit.prevent="saveReview({{ $booking->id }})" class="space-y-3">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-400 mb-1">Berikan Rating:</label>
                                            <select wire:model="ratings.{{ $booking->id }}" class="block w-full text-xs bg-slate-900 text-slate-200 border border-slate-700 rounded px-2 py-1.5 focus:outline-none focus:border-orange-500">
                                                <option value="5">⭐⭐⭐⭐⭐ (5 - Puas Banget)</option>
                                                <option value="4">⭐⭐⭐⭐ (4 - Bagus)</option>
                                                <option value="3">⭐⭐⭐ (3 - Cukup)</option>
                                                <option value="2">⭐⭐ (2 - Kurang)</option>
                                                <option value="1">⭐ (1 - Kecewa)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-400 mb-1">Ulasan Anda:</label>
                                            <textarea wire:model="comments.{{ $booking->id }}" placeholder="Tulis testimoni pelayanan barbershop disini..." required rows="2"
                                                class="w-full text-xs bg-slate-900 text-slate-200 placeholder-slate-500 border border-slate-700 rounded p-2 focus:outline-none focus:border-orange-500"></textarea>
                                        </div>
                                        <button type="submit" class="w-full bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold py-1.5 px-3 rounded transition duration-200">
                                            Kirim Testimoni
                                        </button>
                                    </form>
                                @else
                                    <div class="bg-emerald-950/40 border border-emerald-500/30 rounded-lg p-2 mt-2">
                                        <p class="text-[11px] text-emerald-400 font-medium flex items-center gap-1.5">
                                            <span>✓</span> Ulasan berhasil diterbitkan! Terima kasih banyak.
                                        </p>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-700 flex justify-between items-center">
                        <span class="text-xs text-slate-400">Total Biaya</span>
                        <span class="text-lg font-extrabold text-orange-500">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>