<div class="min-h-screen relative flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    {{-- CINEMATIC BACKGROUND --}}
    <div class="absolute inset-0 z-0 fixed">
        <img src="{{ asset('images/image-2.jpg') }}" alt="Background" class="w-full h-full object-cover mix-blend-luminosity opacity-40">
        <div class="absolute inset-0 bg-gradient-to-b from-slate-950/80 via-slate-950/60 to-slate-950/90"></div>
    </div>

    {{-- CONTENT --}}
    <div class="relative z-10 sm:mx-auto sm:w-full sm:max-w-md">
        <h2 class="mt-6 text-center text-3xl font-extrabold text-white tracking-tight">
            Daftar Akun Baru
        </h2>
        <p class="mt-2 text-center text-sm text-slate-300">
            Atau
            <a href="{{ route('login') }}" wire:navigate class="font-medium text-[#FF5A09] hover:text-orange-400 transition">
                sudah punya akun? Masuk di sini
            </a>
        </p>
    </div>

    <div class="relative z-10 mt-8 sm:mx-auto sm:w-full sm:max-w-md mb-12">
        {{-- GLASSMORPHISM CARD --}}
        <div class="bg-slate-900/60 backdrop-blur-xl py-8 px-4 shadow-2xl sm:rounded-2xl sm:px-10 border border-slate-700/50 relative overflow-hidden">
            
            {{-- Subtle glowing effect --}}
            <div class="absolute -top-24 -right-24 w-48 h-48 bg-[#FF5A09]/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -left-24 w-48 h-48 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>

            <div class="relative z-10">
                <form wire:submit.prevent="register" class="space-y-5">
                    <!-- 1. Input Nama Lengkap -->
                    <div>
                        <label for="name" class="block text-sm font-medium text-slate-300">
                            Nama Lengkap
                        </label>
                        <div class="mt-1">
                            <input wire:model="name" id="name" type="text" required 
                                class="appearance-none block w-full px-4 py-3 border border-slate-600/50 rounded-xl shadow-sm placeholder-slate-400 bg-slate-800/50 text-white focus:outline-none focus:ring-2 focus:ring-[#FF5A09] focus:border-transparent sm:text-sm transition-all duration-300 backdrop-blur-sm">
                        </div>
                        @error('name') <span class="text-red-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- 2. Input Alamat Email -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-300">
                            Alamat Email
                        </label>
                        <div class="mt-1">
                            <input wire:model="email" id="email" type="email" required 
                                class="appearance-none block w-full px-4 py-3 border border-slate-600/50 rounded-xl shadow-sm placeholder-slate-400 bg-slate-800/50 text-white focus:outline-none focus:ring-2 focus:ring-[#FF5A09] focus:border-transparent sm:text-sm transition-all duration-300 backdrop-blur-sm">
                        </div>
                        @error('email') <span class="text-red-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- 3. INPUT BARU: NOMOR WHATSAPP -->
                    <div>
                        <label for="phone_number" class="block text-sm font-medium text-slate-300">
                            Nomor WhatsApp
                        </label>
                        <div class="mt-1">
                            <input wire:model="phone_number" id="phone_number" type="text" required placeholder="Contoh: 081234567890"
                                class="appearance-none block w-full px-4 py-3 border border-slate-600/50 rounded-xl shadow-sm placeholder-slate-500 bg-slate-800/50 text-white focus:outline-none focus:ring-2 focus:ring-[#FF5A09] focus:border-transparent sm:text-sm transition-all duration-300 backdrop-blur-sm">
                        </div>
                        <p class="text-slate-400 text-[11px] mt-1">*Pastikan nomor aktif untuk menerima notifikasi konfirmasi booking.</p>
                        @error('phone_number') <span class="text-red-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- 4. Input Password -->
                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-300">
                            Password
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

                    <!-- 5. Input Konfirmasi Password -->
                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-slate-300">
                            Konfirmasi Password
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

                    <!-- 6. Tombol Submit & Loading Animation -->
                    <div class="pt-3">
                        <button type="submit" 
                            class="w-full flex justify-center py-3 px-4 border border-transparent rounded-xl shadow-lg shadow-[#FF5A09]/20 text-sm font-bold text-white bg-gradient-to-r from-[#FF5A09] to-orange-500 hover:from-orange-500 hover:to-[#FF5A09] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#FF5A09] focus:ring-offset-slate-900 transition-all duration-300 transform hover:-translate-y-0.5">
                            <span wire:loading.remove wire:target="register">Daftar Sekarang</span>
                            <span wire:loading wire:target="register" class="flex items-center gap-2">
                                <svg class="animate-spin h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Mendaftarkan...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>