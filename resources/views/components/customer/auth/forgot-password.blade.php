<div class="min-h-screen bg-[#0B132B] flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <h2 class="mt-6 text-center text-3xl font-extrabold text-white">
            Reset Password
        </h2>
        <p class="mt-2 text-center text-sm text-slate-400">
            Kembali ke
            <a href="{{ route('login') }}" wire:navigate class="font-medium text-[#FF5A09] hover:text-[#d84906] transition">
                Halaman Login
            </a>
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-[#1C2541] py-8 px-4 shadow sm:rounded-lg sm:px-10 border border-slate-700">
            
            @if (session()->has('error'))
                <div class="mb-4 bg-red-500/10 border border-red-500 text-red-500 p-3 rounded text-sm">
                    {{ session('error') }}
                </div>
            @endif

            @if (session()->has('success'))
                <div class="mb-4 bg-green-500/10 border border-green-500 text-green-500 p-3 rounded text-sm">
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
                        <p class="text-xs text-slate-400 mt-1 mb-2">Masukkan nomor HP yang terdaftar untuk menerima kode OTP.</p>
                        <div class="mt-1">
                            <input wire:model="phone_number" id="phone_number" type="tel" autocomplete="tel" required 
                                class="appearance-none block w-full px-3 py-2 border border-slate-600 rounded-md shadow-sm placeholder-slate-400 bg-[#0B132B] text-white focus:outline-none focus:ring-2 focus:ring-[#FF5A09] focus:border-transparent sm:text-sm">
                        </div>
                        @error('phone_number') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <button type="submit" 
                            class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-semibold text-white bg-[#FF5A09] hover:bg-[#d84906] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#FF5A09] transition duration-150 ease-in-out">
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
                        <p class="text-xs text-slate-400 mt-1 mb-2">Masukkan 6 digit kode yang dikirim ke nomor <strong class="text-white">{{ $phone_number }}</strong></p>
                        <div class="mt-1">
                            <input wire:model="otp" id="otp" type="text" maxlength="6" required 
                                class="appearance-none block w-full px-3 py-2 border border-slate-600 rounded-md shadow-sm placeholder-slate-400 bg-[#0B132B] text-white focus:outline-none focus:ring-2 focus:ring-[#FF5A09] focus:border-transparent sm:text-sm text-center tracking-[0.5em] font-bold text-xl">
                        </div>
                        @error('otp') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <button type="submit" 
                            class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-semibold text-white bg-[#FF5A09] hover:bg-[#d84906] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#FF5A09] transition duration-150 ease-in-out">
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
                        <div class="mt-1">
                            <input wire:model="password" id="password" type="password" required 
                                class="appearance-none block w-full px-3 py-2 border border-slate-600 rounded-md shadow-sm placeholder-slate-400 bg-[#0B132B] text-white focus:outline-none focus:ring-2 focus:ring-[#FF5A09] focus:border-transparent sm:text-sm">
                        </div>
                        @error('password') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-slate-300">
                            Konfirmasi Password Baru
                        </label>
                        <div class="mt-1">
                            <input wire:model="password_confirmation" id="password_confirmation" type="password" required 
                                class="appearance-none block w-full px-3 py-2 border border-slate-600 rounded-md shadow-sm placeholder-slate-400 bg-[#0B132B] text-white focus:outline-none focus:ring-2 focus:ring-[#FF5A09] focus:border-transparent sm:text-sm">
                        </div>
                    </div>

                    <div>
                        <button type="submit" 
                            class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-semibold text-white bg-[#FF5A09] hover:bg-[#d84906] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#FF5A09] transition duration-150 ease-in-out">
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