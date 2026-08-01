<?php

use App\Http\Controllers\DokuCallbackController;
use App\Http\Controllers\PaymentController;
use App\Http\Middleware\CheckUserLocked;
use App\Http\Middleware\TrackVisitors;
use App\Jobs\SendWhatsAppNotification;
use App\Livewire\Customer\Auth\Login;
use App\Livewire\Customer\Auth\Register;
use App\Livewire\Customer\LandingPage;
use App\Models\Booking;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

/*
|--------------------------------------------------------------------------
| Helper Function untuk Format Nomor WA
|--------------------------------------------------------------------------
*/
if (! function_exists('formatPhoneNumberForFonnte')) {
    function formatPhoneNumberForFonnte($phone)
    {
        return app(WhatsAppService::class)->formatNumber($phone);
    }
}

/*
|--------------------------------------------------------------------------
| TRACK VISITOR AREA (Bungkus Semua Rute Web Customer)
|--------------------------------------------------------------------------
*/
Route::middleware([TrackVisitors::class])->group(function () {

    // 1. PUBLIC AREA
    Route::get('/', LandingPage::class)->name('home');

    // 2. GUEST AREA
    Route::middleware(['guest', 'throttle:10,1'])->group(function () {
        Route::get('/login', Login::class)->name('login');
        Route::get('/register', Register::class)->name('register');
        Route::get('/forgot-password', \App\Livewire\Customer\Auth\ForgotPassword::class)->name('password.request');
    });

    // 3. CUSTOMER AREA
    Route::middleware(['auth'])->group(function () {

        Volt::route('/booking', 'booking-process')
            ->name('booking')
            ->middleware(CheckUserLocked::class);

        Volt::route('/booking/history', 'customer.booking-history')->name('booking.history');
        Volt::route('/profile', 'edit-profile')->name('profile');

        // 🔥 FITUR UTAMA: HANDLE NOTIFIKASI CASH / BAYAR DI KASIR
        Route::get('/booking/cash-success/{id}', function ($id) {
            // Panggil booking beserta relasi barber dan services agar tidak 'Attempt to read property on null'
            $booking = Booking::with(['barber', 'services'])->find($id);

            if ($booking && $booking->user_id == Auth::id()) {

                // Update status ke database Ganfall
                $booking->update([
                    'payment_status' => 'unpaid',
                    'status' => 'confirmed',
                ]);

                $user = Auth::user();
                // Ambil nomor hp dari kolom 'phone' atau 'phone_number'
                $rawPhone = $user->phone ?? $user->phone_number ?? null;

                if ($user && $rawPhone) {
                    $barberName = $booking->barber?->name ?? 'Sembarang Barber';
                    $servicesText = $booking->services->pluck('name')->implode(', ');

                    $pesanWA = "*GANFALL BARBERSHOP*\n\n".
                               "Halo " . $user->name . ", Anda telah melakukan reservasi via web.\n\n".
                               "*Detail Reservasi:*\n".
                               "No Reservasi: GNFL" . date('md', strtotime($booking->booking_date)) . " - " . $booking->id . "\n".
                               "Pelanggan: *" . $user->name . "*\n".
                               "Layanan: " . $servicesText . "\n".
                               "Barberman: " . $barberName . "\n".
                               "Tanggal: *" . date('d F Y', strtotime($booking->booking_date)) . "*\n".
                               "Jam: *" . date('H:i', strtotime($booking->start_time ?? now())) . "* WIB\n".
                               "Total Biaya: Rp " . number_format($booking->total_price, 0, ',', '.') . "\n\n".
                               "Metode Pembayaran: *Bayar di Kasir (Tunai/QRIS)*.";

                    SendWhatsAppNotification::dispatch($rawPhone, $pesanWA);
                } else {
                    Log::warning('Fonnte gagal mengirim: Nomor telepon user kosong di database.');
                }

                return redirect()->route('booking.history')->with('success', 'Booking berhasil! Notifikasi jadwal telah dikirim ke WhatsApp kamu.');
            }

            return redirect()->route('home')->with('error', 'Akses data booking tidak valid.');
        })->name('booking.cash.success');

        Route::post('/logout', function (Request $request) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/');
        })->name('logout');
    });

});

/*
|--------------------------------------------------------------------------
| DOKU Webhook / Callback Handler
|--------------------------------------------------------------------------
*/
Route::post('/api/doku-callback', [DokuCallbackController::class, 'handle'])->name('doku.callback');
Route::get('/payment/checkout', [PaymentController::class, 'checkout'])->name('payment.checkout');

/*
|--------------------------------------------------------------------------
| Sitemap XML Generation
|--------------------------------------------------------------------------
*/
Route::get('/sitemap.xml', function () {
    $urls = [
        url('/'),
        url('/booking'),
        url('/login'),
        url('/register'),
    ];

    $xml = '<?xml version="1.0" encoding="UTF-8"?>';
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

    foreach ($urls as $url) {
        $xml .= '<url>';
        $xml .= '<loc>'.htmlspecialchars($url).'</loc>';
        $xml .= '<lastmod>'.date('Y-m-d').'</lastmod>';
        $xml .= '<changefreq>weekly</changefreq>';
        $xml .= '<priority>'.($url === url('/') ? '1.0' : '0.8').'</priority>';
        $xml .= '</url>';
    }

    $xml .= '</urlset>';

    return response($xml, 200, [
        'Content-Type' => 'application/xml',
    ]);
});
