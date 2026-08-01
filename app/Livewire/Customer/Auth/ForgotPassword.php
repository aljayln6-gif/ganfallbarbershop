<?php

namespace App\Livewire\Customer\Auth;

use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class ForgotPassword extends Component
{
    public $step = 1;

    // Step 1
    public $phone_number;

    // Step 2
    public $otp;

    // Step 3
    public $password;
    public $password_confirmation;

    public function requestOTP(WhatsAppService $waService)
    {
        $this->validate([
            'phone_number' => 'required',
        ]);

        $user = User::where('phone_number', $this->phone_number)->first();

        if (!$user) {
            session()->flash('error', 'Nomor WhatsApp tidak terdaftar dalam sistem kami.');
            return;
        }

        if ($user->role === 'admin') {
            session()->flash('error', 'Akun admin tidak dapat direset via form ini.');
            return;
        }

        $key = 'otp-request:' . $this->phone_number;

        // Rate limiting: 3 attempts per hour
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $seconds = RateLimiter::availableIn($key);
            session()->flash('error', 'Terlalu banyak percobaan meminta OTP. Silakan coba lagi dalam ' . ceil($seconds / 60) . ' menit.');
            return;
        }

        // Generate 6 digit OTP
        $otpCode = (string) random_int(100000, 999999);

        // Store OTP in Cache for 5 minutes
        Cache::put('otp_reset_' . $this->phone_number, $otpCode, now()->addMinutes(5));

        // Send OTP via WhatsAppService
        $message = "*Ganfall Barbershop*\n\nKode OTP untuk reset password Anda adalah: *{$otpCode}*\n\nKode ini berlaku selama 5 menit. JANGAN BERIKAN KODE INI KEPADA SIAPAPUN.";
        
        try {
            $isSent = $waService->sendMessage($this->phone_number, $message);
            
            if ($isSent) {
                // Hit rate limiter only on success attempt
                RateLimiter::hit($key, 3600); 

                $this->step = 2;
                session()->flash('success', 'Kode OTP telah dikirim ke nomor WhatsApp Anda.');
            } else {
                session()->flash('error', 'Gagal mengirim OTP. Layanan WhatsApp sedang mengalami gangguan (API Error).');
            }
        } catch (\Exception $e) {
            session()->flash('error', 'Terjadi kesalahan sistem saat mencoba mengirim OTP.');
        }
    }

    public function verifyOTP()
    {
        $this->validate([
            'otp' => 'required|digits:6',
        ]);

        $cachedOtp = Cache::get('otp_reset_' . $this->phone_number);

        if (!$cachedOtp || $cachedOtp !== $this->otp) {
            session()->flash('error', 'Kode OTP tidak valid atau sudah kedaluwarsa.');
            return;
        }

        $this->step = 3;
    }

    public function resetPassword()
    {
        $this->validate([
            'password' => 'required|min:8|confirmed',
        ]);

        // Verifikasi kembali OTP sebelum mereset
        $cachedOtp = Cache::get('otp_reset_' . $this->phone_number);
        if (!$cachedOtp || $cachedOtp !== $this->otp) {
            session()->flash('error', 'Sesi reset password tidak valid atau sudah kedaluwarsa. Silakan mulai ulang.');
            $this->step = 1;
            return;
        }

        $user = User::where('phone_number', $this->phone_number)->first();
        if ($user) {
            $user->update([
                'password' => Hash::make($this->password),
                'failed_attempts' => 0, // Reset failed attempts if any
                'is_locked' => false,   // Unlock if the account was locked
            ]);
            
            // Clean up
            Cache::forget('otp_reset_' . $this->phone_number);
            RateLimiter::clear('otp-request:' . $this->phone_number);

            session()->flash('status', 'Password berhasil diubah! Silakan login menggunakan password baru Anda.');
            return redirect()->route('login');
        }
    }

    public function render()
    {
        return view('components.customer.auth.forgot-password')->layout('components.layouts.app');
    }
}
