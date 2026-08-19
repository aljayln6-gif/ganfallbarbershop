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
