<div class="min-h-screen relative flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    {{-- CINEMATIC BACKGROUND --}}
    <div class="absolute inset-0 z-0 fixed">
        <img src="{{ asset('images/image-6.jpg') }}" alt="Background" class="w-full h-full object-cover mix-blend-luminosity opacity-40">
        <div class="absolute inset-0 bg-gradient-to-b from-slate-950/80 via-slate-950/60 to-slate-950/90"></div>
    </div>

    {{-- CONTENT --}}
    <div class="relative z-10 sm:mx-auto sm:w-full sm:max-w-md">
        <h2 class="mt-6 text-center text-3xl font-extrabold text-white tracking-tight">
            Reset Password
        </h2>
        <p class="mt-2 text-center text-sm text-slate-300">
            Kembali ke
            <a href="{{ route('login') }}" wire:navigate class="font-medium text-[#FF5A09] hover:text-orange-400 transition">
                Halaman Login
            </a>
        </p>
    </div>

    <div class="relative z-10 mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        {{-- GLASSMORPHISM CARD --}}
        <div class="bg-slate-900/60 backdrop-blur-xl py-8 px-4 shadow-2xl sm:rounded-2xl sm:px-10 border border-slate-700/50 relative overflow-hidden">
            
            {{-- Subtle glowing effect --}}
            <div class="absolute -top-24 -right-24 w-48 h-48 bg-[#FF5A09]/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -left-24 w-48 h-48 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>

            <div class="relative z-10">
                @if (session()->has('error'))
                    <div class="mb-6 bg-red-500/10 border border-red-500/50 text-red-400 p-3 rounded-lg text-sm backdrop-blur-sm">
                        {{ session('error') }}
                    </div>
                @endif

                @if (session()->has('success'))
                    <div class="mb-6 bg-green-500/10 border border-green-500/50 text-green-400 p-3 rounded-lg text-sm backdrop-blur-sm">
                        {{ session('success') }}
                    </div>
                @endif

                @if($step === 1)
                    {{-- TAHAP 1: INPUT NOMOR HP --}}
                    <form wire:submit.prevent="requestOTP" class="space-y-6">
                        <div>
                            <label for="phone_number" class="block text-sm font-medium text-slate-300">
                                Nomor WhatsApp
                            </label>
                            <p class="text-xs text-slate-400 mt-1 mb-3">Masukkan nomor HP terdaftar. Langsung mulai dengan angka 8 (tanpa 0 atau +62). Contoh: 81234567xxx"</p>
                            <div class="mt-1">
                                <input wire:model="phone_number" id="phone_number" type="tel" autocomplete="tel" required 
                                    class="appearance-none block w-full px-4 py-3 border border-slate-600/50 rounded-xl shadow-sm placeholder-slate-400 bg-slate-800/50 text-white focus:outline-none focus:ring-2 focus:ring-[#FF5A09] focus:border-transparent sm:text-sm transition-all duration-300 backdrop-blur-sm">
                            </div>
                            @error('phone_number') <span class="text-red-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="pt-2">
                            <button type="submit" 
                                class="w-full flex justify-center py-3 px-4 border border-transparent rounded-xl shadow-lg shadow-[#FF5A09]/20 text-sm font-bold text-white bg-gradient-to-r from-[#FF5A09] to-orange-500 hover:from-orange-500 hover:to-[#FF5A09] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#FF5A09] focus:ring-offset-slate-900 transition-all duration-300 transform hover:-translate-y-0.5">
                                <span wire:loading.remove wire:target="requestOTP">Kirim Kode OTP</span>
                                <span wire:loading.flex wire:target="requestOTP" class="items-center justify-center gap-2">
                                    <svg class="animate-spin h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Memproses...
                                </span>
                            </button>
                        </div>
                    </form>
                @elseif($step === 2)
                    {{-- TAHAP 2: VERIFIKASI OTP --}}
                    <form wire:submit.prevent="verifyOTP" class="space-y-6">
                        <div>
                            <label for="otp" class="block text-sm font-medium text-slate-300">
                                Kode OTP
                            </label>
                            <p class="text-xs text-slate-400 mt-1 mb-3">Masukkan 6 digit kode yang dikirim ke nomor <strong class="text-white">{{ $phone_number }}</strong></p>
                            <div class="mt-1">
                                <input wire:model="otp" id="otp" type="text" maxlength="6" required 
                                    class="appearance-none block w-full px-4 py-3 border border-slate-600/50 rounded-xl shadow-sm placeholder-slate-400 bg-slate-800/50 text-white focus:outline-none focus:ring-2 focus:ring-[#FF5A09] focus:border-transparent sm:text-sm text-center tracking-[0.5em] font-bold text-2xl transition-all duration-300 backdrop-blur-sm">
                            </div>
                            @error('otp') <span class="text-red-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="pt-2">
                            <button type="submit" 
                                class="w-full flex justify-center py-3 px-4 border border-transparent rounded-xl shadow-lg shadow-[#FF5A09]/20 text-sm font-bold text-white bg-gradient-to-r from-[#FF5A09] to-orange-500 hover:from-orange-500 hover:to-[#FF5A09] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#FF5A09] focus:ring-offset-slate-900 transition-all duration-300 transform hover:-translate-y-0.5">
                                <span wire:loading.remove wire:target="verifyOTP">Verifikasi Kode</span>
                                <span wire:loading.flex wire:target="verifyOTP" class="items-center justify-center gap-2">
                                    <svg class="animate-spin h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Memverifikasi...
                                </span>
                            </button>
                        </div>
                    </form>
                @elseif($step === 3)
                    {{-- TAHAP 3: GANTI PASSWORD BARU --}}
                    <form wire:submit.prevent="resetPassword" class="space-y-6">
                        <div>
                            <label for="password" class="block text-sm font-medium text-slate-300">
                                Password Baru
                            </label>
                            <div class="mt-1 relative" x-data="{ show: false }">
                                <input wire:model="password" id="password" :type="show ? 'text' : 'password'" required 
                                    class="appearance-none block w-full px-4 py-3 border border-slate-600/50 rounded-xl shadow-sm placeholder-slate-400 bg-slate-800/50 text-white focus:outline-none focus:ring-2 focus:ring-[#FF5A09] focus:border-transparent sm:text-sm transition-all duration-300 backdrop-blur-sm pr-12">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-white focus:outline-none">
                                    <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg x-show="show" x-cloak style="display: none;" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                    </svg>
                                </button>
                            </div>
                            @error('password') <span class="text-red-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium text-slate-300">
                                Konfirmasi Password Baru
                            </label>
                            <div class="mt-1 relative" x-data="{ show: false }">
                                <input wire:model="password_confirmation" id="password_confirmation" :type="show ? 'text' : 'password'" required 
                                    class="appearance-none block w-full px-4 py-3 border border-slate-600/50 rounded-xl shadow-sm placeholder-slate-400 bg-slate-800/50 text-white focus:outline-none focus:ring-2 focus:ring-[#FF5A09] focus:border-transparent sm:text-sm transition-all duration-300 backdrop-blur-sm pr-12">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-white focus:outline-none">
                                    <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg x-show="show" x-cloak style="display: none;" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="pt-2">
                            <button type="submit" 
                                class="w-full flex justify-center py-3 px-4 border border-transparent rounded-xl shadow-lg shadow-[#FF5A09]/20 text-sm font-bold text-white bg-gradient-to-r from-[#FF5A09] to-orange-500 hover:from-orange-500 hover:to-[#FF5A09] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#FF5A09] focus:ring-offset-slate-900 transition-all duration-300 transform hover:-translate-y-0.5">
                                <span wire:loading.remove wire:target="resetPassword">Simpan Password Baru</span>
                                <span wire:loading.flex wire:target="resetPassword" class="items-center justify-center gap-2">
                                    <svg class="animate-spin h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Menyimpan...
                                </span>
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>