{{-- 1. PEMBUNGKUS UTAMA LIVEWIRE (Mencegah error Multiple Root Elements) --}}
<div class="bg-[#060B19] text-slate-100 font-sans antialiased selection:bg-[#FF5A09]/30 selection:text-white overflow-x-hidden" x-data="{ isLocked: {{ (auth()->check() && auth()->user()->is_locked) ? 'true' : 'false' }} }">
    
    {{-- ANIMASI CSS --}}
    <style>
        .reveal { opacity: 0; transform: translateY(40px); transition: all 1s cubic-bezier(0.25, 0.46, 0.45, 0.94); }
        .reveal.active { opacity: 1; transform: translateY(0); }
        .reveal-left { opacity: 0; transform: translateX(-50px); transition: all 1s cubic-bezier(0.25, 0.46, 0.45, 0.94); }
        .reveal-left.active { opacity: 1; transform: translateX(0); }
        .reveal-right { opacity: 0; transform: translateX(50px); transition: all 1s cubic-bezier(0.25, 0.46, 0.45, 0.94); }
        .reveal-right.active { opacity: 1; transform: translateX(0); }
        .reveal-scale { opacity: 0; transform: scale(0.9); transition: all 1s cubic-bezier(0.25, 0.46, 0.45, 0.94); }
        .reveal-scale.active { opacity: 1; transform: scale(1); }
        .delay-100 { transition-delay: 100ms; }
        .delay-200 { transition-delay: 200ms; }
        .delay-300 { transition-delay: 300ms; }
        .delay-400 { transition-delay: 400ms; }
        .delay-500 { transition-delay: 500ms; }
        
        .cinematic-bg { animation: cinematicZoom 25s ease-in-out infinite alternate; transform-origin: center; }
        @keyframes cinematicZoom { 0% { transform: scale(1); } 100% { transform: scale(1.15); } }
    </style>

    {{-- BACKGROUND DECORATIVE ORBS --}}
    <div class="fixed top-0 left-1/4 w-[300px] md:w-[500px] h-[300px] md:h-[500px] bg-[#FF5A09]/5 rounded-full blur-[120px] md:blur-[180px] pointer-events-none z-0"></div>
    <div class="fixed bottom-1/4 right-1/4 w-[350px] md:w-[600px] h-[350px] md:h-[600px] bg-blue-600/5 rounded-full blur-[150px] md:blur-[200px] pointer-events-none z-0"></div>

    {{-- 1. HERO SECTION --}}
    <section class="relative md:min-h-[90vh] lg:min-h-[95vh] flex items-center justify-center pt-16 pb-16 md:pt-28 md:pb-16 z-10 overflow-hidden">
        {{-- Opacity disesuaikan agar gambar latar belakang terlihat jelas namun teks tetap terbaca --}}
        <div class="absolute inset-0 opacity-[0.27] bg-cover bg-center mix-blend-overlay pointer-events-none cinematic-bg" style="background-image: url('{{ asset('images/hero-bg.jpg') }}')"></div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center w-full relative">
            <div class="space-y-6 md:space-y-8 text-center lg:text-left lg:col-span-7">
                <div class="reveal inline-flex items-center gap-2 py-2 px-4 rounded-full text-[11px] font-bold bg-gradient-to-r from-[#FF5A09]/10 to-orange-500/5 border border-[#FF5A09]/20 text-[#FF5A09] uppercase tracking-widest mx-auto lg:mx-0 shadow-sm">
                    <span class="w-2 h-2 rounded-full bg-[#FF5A09] animate-ping"></span> Premium Barbershop Experience
                </div>
                
                <h1 class="reveal delay-100 text-4xl sm:text-5xl md:text-6xl lg:text-7xl font-black tracking-tight leading-[1] md:leading-[0.95] text-white">
                    <span class="sr-only">Ganfall Barbershop Salatiga - </span>
                    LEVEL UP <br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#FF5A09] via-orange-400 to-amber-500">YOUR LOOK</span>
                </h1>
                
                <p class="reveal delay-200 text-slate-400 text-sm sm:text-base md:text-lg max-w-xl mx-auto lg:mx-0 font-medium leading-relaxed">
                    Tempat di mana gaya dan kenyamanan bertemu. Kami tidak hanya memotong rambut, tapi menciptakan pengalaman dari konsultasi gaya rambut hingga hasil akhir yang bikin percaya diri maksimal. Di Ganfall, setiap potongan rambut adalah karya, dan setiap pelanggan adalah prioritas.
                </p>
                
                <div class="reveal delay-300 pt-2 flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-4 max-w-md mx-auto lg:max-w-none">
                    @auth
                        {{-- KONDISIONAL TOMBOL BOOKING (PROTEKSI AKUN TERKUNCI) --}}
                        <template x-if="isLocked">
                            <button @click="alert('Akun anda telah di Non Aktif Ganfall Barbershop, Mohon hubungi admin.')" 
                                    class="w-full sm:w-auto text-center bg-slate-900 text-red-500 border border-red-500/30 font-extrabold px-8 py-4 rounded-2xl shadow-xl transition-all text-base md:text-lg cursor-pointer hover:bg-red-950/20">
                                Booking Ditangguhkan
                            </button>
                        </template>
                        
                        <template x-if="!isLocked">
                            <a href="{{ route('booking') }}" wire:navigate class="w-full sm:w-auto text-center bg-gradient-to-r from-[#FF5A09] to-orange-600 hover:from-orange-600 hover:to-[#FF5A09] text-white font-extrabold px-8 py-4 rounded-2xl shadow-xl shadow-[#FF5A09]/20 transition-all duration-300 transform hover:-translate-y-1 text-base md:text-lg">
                                Booking Sekarang
                            </a>
                        </template>

                        <a href="#layanan" class="w-full sm:w-auto text-center text-[#FF5A09] hover:text-orange-600 font-bold px-8 py-4 rounded-2xl border border-white hover:border-slate-200 bg-white hover:bg-slate-100 transition-all text-sm md:text-base">
                            Lihat Menu Layanan
                        </a>
                    @else
                        <a href="{{ route('register') }}" wire:navigate class="w-full sm:w-auto text-center bg-gradient-to-r from-[#FF5A09] to-orange-600 hover:from-orange-600 hover:to-[#FF5A09] text-white font-extrabold px-8 py-4 rounded-2xl shadow-xl shadow-[#FF5A09]/20 transition-all duration-300 transform hover:-translate-y-1 text-base md:text-lg">
                            Daftar Member
                        </a>
                        <a href="{{ route('login') }}" wire:navigate class="w-full sm:w-auto text-center text-[#FF5A09] hover:text-orange-500 font-extrabold px-8 py-4 rounded-2xl border border-slate-600/60 hover:border-slate-500 bg-slate-800/70 hover:bg-slate-700/80 backdrop-blur-md shadow-lg transition-all transform hover:-translate-y-1 text-sm md:text-base">
                            Masuk
                        </a>
                    @endauth
                </div>
            </div>
            
    </section>


    {{-- 2. TENTANG GANFALL --}}
    <section class="py-20 md:py-28 relative z-10 overflow-hidden bg-slate-950">
    {{-- 👑 KUNCI UTAMA: Background Gambar dengan Opacity Ringan --}}
    <div class="absolute inset-0 z-0 pointer-events-none opacity-[0.33]">
        <img src="{{ asset('images/image-3.jpg') }}" alt="Ganfall Background Texture" class="w-full h-full object-cover mix-blend-luminosity cinematic-bg">
        {{-- Lapisan gradasi gelap halus di bagian bawah agar transisi antar-section tetap mulus --}}
        <div class="absolute inset-0 bg-gradient-to-b from-transparent via-slate-950/40 to-slate-950"></div>
    </div>

    {{-- Konten Utama (Diberi class relative dan z-10 agar posisinya berada di ATAS gambar background) --}}
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16 items-center">
        
        {{-- Bagian Slider Gambar --}}
        <div class="reveal-left relative order-2 lg:order-1 w-full max-w-xl mx-auto lg:max-w-none">
            <div class="absolute -inset-2 bg-gradient-to-r from-[#FF5A09] to-amber-500 rounded-3xl blur-2xl opacity-10"></div>
            
            {{-- CAROUSEL WRAPPER --}}
            <div class="relative rounded-3xl shadow-2xl border border-slate-900 overflow-hidden w-full h-[260px] sm:h-[340px] md:h-[380px] group">
                
                {{-- SLIDES TRACKER --}}
                <div id="ganfallSlider" class="flex w-full h-full transition-transform duration-700 ease-in-out">
                    {{-- Foto 1 --}}
                    <div class="w-full h-full flex-shrink-0">
                        <img src="{{ asset('images/about-interior.png') }}" alt="Ganfall Interior 1" loading="lazy" class="w-full h-full object-cover grayscale-[20%] hover:grayscale-0 transition-all duration-500">
                    </div>
                    {{-- Foto 2 --}}
                    <div class="w-full h-full flex-shrink-0">
                        <img src="{{ asset('images/about-interior-2.jpg') }}" alt="Ganfall Interior 2" loading="lazy" class="w-full h-full object-cover grayscale-[20%] hover:grayscale-0 transition-all duration-500">
                    </div>
                    {{-- Foto 3 --}}
                    <div class="w-full h-full flex-shrink-0">
                        <img src="{{ asset('images/hero-tool.jpg') }}" alt="Ganfall Interior 3" loading="lazy" class="w-full h-full object-cover grayscale-[20%] hover:grayscale-0 transition-all duration-500">
                    </div>
                </div>

                {{-- INDIKATOR TITIK (DOTS) DI BAWAH CAROUSEL --}}
                <div class="absolute bottom-4 left-1/2 transform -translate-x-1/2 flex gap-2 z-20">
                    <button onclick="goToSlide(0)" class="ganfall-dot w-2 h-2 rounded-full bg-white transition-all duration-300"></button>
                    <button onclick="goToSlide(1)" class="ganfall-dot w-2 h-2 rounded-full bg-white/40 transition-all duration-300"></button>
                    <button onclick="goToSlide(2)" class="ganfall-dot w-2 h-2 rounded-full bg-white/40 transition-all duration-300"></button>
                </div>
            </div>

            {{-- BADGE RATING KEPUASAN --}}
            <div class="absolute -bottom-6 -right-6 bg-slate-950/90 border border-slate-800 backdrop-blur-md p-5 rounded-2xl shadow-2xl text-center hidden md:block z-30">
                <span class="block text-3xl font-black text-transparent bg-clip-text bg-gradient-to-r from-[#FF5A09] to-orange-400">5.0</span>
                <span class="text-[9px] font-bold uppercase tracking-widest text-slate-400">Rating Kepuasan</span>
            </div>
        </div>

        {{-- Teks Deskripsi Tentang Kami --}}
        <div class="reveal-right space-y-6 order-1 lg:order-2 text-center lg:text-left">
            <div class="flex items-center justify-center lg:justify-start gap-3">
                <div class="h-[1px] w-8 bg-[#FF5A09]"></div>
                <span class="text-xs font-bold uppercase tracking-widest text-[#FF5A09]">Tentang Kami</span>
            </div>
            <h2 class="text-2xl sm:text-3xl md:text-4xl font-black text-white tracking-tight leading-tight">Tempat Terbaik untuk Menemukan Karakter Terbaikmu</h2>
            <p class="text-slate-400 leading-relaxed text-xs sm:text-sm md:text-base font-medium">
                Kami berkeyakinan pangkas rambut bukan sekadar rutinitas bulanan, melainkan sebuah pernyataan identitas diri. Di Ganfall Barbershop, setiap potongan disesuaikan dengan kontur wajah dan karakter personalmu demi mendongkrak rasa percaya diri maksimal di aktivitas harian.
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 text-left">
                <div class="p-4 rounded-2xl bg-slate-900/50 border border-slate-900 hover:border-slate-800 transition-all">
                    <div class="w-7 h-7 rounded-lg bg-[#FF5A09]/10 text-[#FF5A09] flex items-center justify-center font-bold mb-3 text-xs">✓</div>
                    <h4 class="font-extrabold text-white text-sm mb-1">Premium Tools</h4>
                    <p class="text-xs text-slate-500">Peralatan potong modern, steril, dan higienis.</p>
                </div>
                <div class="p-4 rounded-2xl bg-slate-900/50 border border-slate-900 hover:border-slate-800 transition-all">
                    <div class="w-7 h-7 rounded-lg bg-[#FF5A09]/10 text-[#FF5A09] flex items-center justify-center font-bold mb-3 text-xs">✓</div>
                    <h4 class="font-extrabold text-white text-sm mb-1">Expert Barber</h4>
                    <p class="text-xs text-slate-500">Barberman berpengalaman dan bersertifikat resmi.</p>
                </div>
            </div>
        </div>
    </div>
</section>

    {{-- 3. DAFTAR LAYANAN --}}
<section id="layanan" class="py-20 md:py-28 relative z-10 scroll-mt-16 overflow-hidden bg-slate-950">
    {{-- 👑 KUNCI UTAMA: Background Gambar dengan Opacity 0.27 --}}
    <div class="absolute inset-0 z-0 pointer-events-none opacity-[0.33]">
        <img src="{{ asset('images/image-2.jpg') }}" alt="Ganfall Service Background" loading="lazy" class="w-full h-full object-cover mix-blend-luminosity cinematic-bg" style="animation-direction: alternate-reverse;">
        {{-- Lapisan gradasi melingkar/radial agar fokus cahaya tetap berada di tengah kartu layanan --}}
        <div class="absolute inset-0 bg-radial from-transparent via-slate-950/50 to-slate-950"></div>
        <div class="absolute inset-0 bg-gradient-to-b from-slate-950 via-transparent to-slate-950"></div>
    </div>

    {{-- Konten Utama (Diberi class relative dan z-10 agar berada di atas background) --}}
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6">
        <div class="reveal text-center max-w-xl mx-auto space-y-3 mb-14 md:mb-20">
            <span class="block text-xs font-bold uppercase tracking-widest text-[#FF5A09]">Menu Perawatan</span>
            <h2 class="text-2xl sm:text-3xl md:text-4xl font-black text-white tracking-tight">Layanan Premium & Harga</h2>
            <p class="text-slate-400 text-xs sm:text-sm">Pilih rangkaian treatment eksklusif yang dirancang khusus untuk kenyamanan dan ketampanan rambut pria.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
            @forelse($services as $index => $service)
                <div class="reveal-scale delay-{{ ($index % 3 + 1) * 100 }} bg-gradient-to-b from-slate-900/90 to-slate-950/90 backdrop-blur-sm rounded-3xl p-6 md:p-8 shadow-xl border border-slate-900/80 hover:border-slate-800 transition-all duration-300 flex flex-col justify-between group">
                    <div>
                        <div class="flex justify-between items-start gap-4 mb-4">
                            <h4 class="font-black text-lg md:text-xl text-white group-hover:text-[#FF5A09] transition-colors capitalize tracking-tight">{{ $service->name }}</h4>
                            <span class="text-sm md:text-base font-black text-[#FF5A09] bg-[#FF5A09]/5 px-3 py-1 rounded-xl border border-[#FF5A09]/10 whitespace-nowrap">Rp {{ number_format($service->price, 0, ',', '.') }}</span>
                        </div>
                        <p class="text-slate-400 text-xs md:text-sm leading-relaxed mb-6 md:text-left font-medium">
                            {{ $service->description ?? 'Paket perawatan rambut premium lengkap termasuk konsultasi gaya rambut, pencucian rambut, dan pijat handuk hangat.' }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 text-xs font-bold text-slate-500 border-t border-slate-900 pt-4">
                        <span class="flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-[#FF5A09]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> {{ $service->duration ?? '30' }} Menit</span>
                    </div>
                </div>
            @empty
                <p class="text-gray-400 text-center py-8 col-span-full">Belum ada menu pelayanan.</p>
            @endforelse
        </div>
    </div>
</section>

    {{-- 4. BARBER TEAM --}}
<section id="barber" class="py-20 md:py-28 relative z-10 scroll-mt-16 overflow-hidden bg-slate-950">
    {{-- 👑 KUNCI UTAMA: Background Gambar dengan Opacity 0.27 --}}
    <div class="absolute inset-0 z-0 pointer-events-none opacity-[0.33]">
        <img src="{{ asset('images/image-4.jpg') }}" alt="Ganfall Barber Team Background" loading="lazy" class="w-full h-full object-cover mix-blend-luminosity cinematic-bg">
        {{-- Lapisan gradasi ganda atas dan bawah agar transisi background terlihat mulus sempurna --}}
        <div class="absolute inset-0 bg-gradient-to-b from-slate-950 via-transparent to-slate-950"></div>
    </div>

    {{-- Konten Utama (Diberi class relative dan z-10 agar berada di atas background) --}}
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6">
        <div class="reveal text-center max-w-xl mx-auto space-y-3 mb-14 md:mb-20">
            <span class="block text-xs font-bold uppercase tracking-widest text-[#FF5A09]">Barberman</span>
            <h2 class="text-2xl sm:text-3xl md:text-4xl font-black text-white tracking-tight">Barberman Handal & Profesional</h2>
            <p class="text-slate-400 text-xs sm:text-sm">Pilih Barberman andalanmu yang siap merombak dan mengeksekusi potongan rambut impianmu.</p>
        </div>

        <div class="flex flex-wrap justify-center items-stretch gap-6 md:gap-8 w-full max-w-5xl mx-auto">
            @foreach($barbers as $index => $barber)
                <div class="reveal-scale delay-{{ ($index % 4 + 1) * 100 }} bg-slate-900/80 backdrop-blur-sm rounded-3xl overflow-hidden border border-slate-900/80 hover:border-slate-800 shadow-xl transition-all duration-300 text-center group flex flex-col justify-between w-[230px] flex-shrink-0">
                    
                    {{-- KONTEN FOTO BARBERMAN --}}
                    <div class="w-full pt-[125%] bg-slate-950 overflow-hidden relative flex-shrink-0">
                        @if($barber->photo)
                            <img src="{{ Storage::url($barber->photo) }}" 
                                 alt="{{ $barber->name }}" 
                                 class="absolute inset-0 w-full h-full object-cover object-center group-hover:scale-105 transition-all duration-500 filter brightness-95 group-hover:brightness-100">
                        @else
                            <div class="absolute inset-0 w-full h-full flex items-center justify-center bg-slate-900 text-slate-700">
                                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                            </div>
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-transparent to-transparent opacity-60 pointer-events-none"></div>
                    </div>
                    
                    {{-- NAMA & DIVISI --}}
                    <div class="p-4 bg-slate-950/90 border-t border-slate-900 flex-grow flex flex-col justify-center">
                        <h4 class="font-black text-sm md:text-base text-white capitalize tracking-tight group-hover:text-[#FF5A09] transition-colors">{{ $barber->name }}</h4>
                        <p class="text-[8px] text-[#FF5A09] font-bold tracking-widest uppercase mt-0.5">Professional Barber</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

    {{-- 5. GALLERY HAIRCUT --}}
<section class="py-20 md:py-28 relative z-10 overflow-hidden bg-slate-950">
    {{-- 👑 KUNCI UTAMA: Background Gambar dengan Opacity 0.27 --}}
    <div class="absolute inset-0 z-0 pointer-events-none opacity-[0.30]">
        <img src="{{ asset('images/image-6.jpg') }}" alt="Ganfall Gallery Background" loading="lazy" class="w-full h-full object-cover mix-blend-luminosity cinematic-bg" style="animation-direction: alternate-reverse;">
        {{-- Gradasi ganda atas dan bawah agar transisi background mengunci dengan rapi --}}
        <div class="absolute inset-0 bg-gradient-to-b from-slate-950 via-transparent to-slate-950"></div>
    </div>

    {{-- Konten Utama (Diberi class relative dan z-10 agar berada di atas background) --}}
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6">
        <div class="reveal text-center max-w-xl mx-auto space-y-3 mb-14 md:mb-20">
            <span class="block text-xs font-bold uppercase tracking-widest text-[#FF5A09]">Portofolio</span>
            <h2 class="text-2xl sm:text-3xl md:text-4xl font-black text-white tracking-tight">Inspirasi Gaya Rambut</h2>
            <p class="text-slate-400 text-xs sm:text-sm">Dokumentasi portofolio otentik langsung dari kursi pangkas rambut Ganfall Barbershop.</p>
        </div>

        <div class="w-full mt-8 flex flex-col items-center justify-center">
            <div class="flex flex-wrap justify-center items-center gap-8 max-w-6xl w-full px-4">
                @forelse($portfolios as $index => $portfolio)
                    <div class="reveal-scale delay-{{ ($index % 4 + 1) * 100 }} group relative overflow-hidden rounded-xl shadow-2xl bg-slate-900 w-full sm:w-[340px] aspect-[3/4] transition duration-300 hover:shadow-amber-500/10 border border-slate-900/60 backdrop-blur-xs">
                        @if($portfolio->image)
                            <img src="{{ asset('storage/' . $portfolio->image) }}" 
                                 alt="{{ $portfolio->title }}" 
                                 class="w-full h-full object-cover object-center transition duration-500 group-hover:scale-105">
                        @else
                            <div class="w-full h-full bg-gray-800 flex items-center justify-center text-gray-500">
                                Tidak ada gambar
                            </div>
                        @endif
                        <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/95 via-black/60 to-transparent p-5 pt-16">
                            <h3 class="text-white font-semibold text-xl tracking-wide">{{ $portfolio->title ?? 'Gaya Rambut' }}</h3>
                        </div>
                    </div>
                @empty
                    <p class="text-gray-400 text-center py-8">Belum ada dokumentasi portofolio.</p>
                @endforelse
            </div>
        </div>
    </div>
</section>

    {{-- 6. TESTIMONI DINAMIS --}}
<section class="py-20 md:py-28 relative z-10 overflow-hidden bg-slate-950">
    {{-- 👑 KUNCI UTAMA: Background Gambar dengan Opacity 0.27 --}}
    <div class="absolute inset-0 z-0 pointer-events-none opacity-[0.33]">
        <img src="{{ asset('images/image-5.jpg') }}" alt="Ganfall Testimonial Background" loading="lazy" class="w-full h-full object-cover mix-blend-luminosity cinematic-bg">
        {{-- Lapisan gradasi gelap halus agar teks tetap stand-out --}}
        <div class="absolute inset-0 bg-gradient-to-b from-slate-950 via-transparent to-slate-950"></div>
        <div class="absolute inset-0 bg-radial from-transparent via-slate-950/40 to-slate-950"></div>
    </div>

    {{-- Konten Utama (Diberi class relative dan z-10 agar berada di atas background) --}}
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6">
        <div class="reveal text-center space-y-3 mb-14 md:mb-20">
            <span class="block text-xs font-bold uppercase tracking-widest text-[#FF5A09]">Testimoni</span>
            <h2 class="text-2xl sm:text-3xl font-black text-white tracking-tight">Apa Kata Mereka?</h2>
            <p class="text-slate-400 max-w-md mx-auto text-xs sm:text-sm">Ulasan langsung dari Customer loyal yang telah bertransformasi bersama kami.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 md:gap-8">
            @if($realTestimonials->count() > 0)
                @foreach($realTestimonials as $index => $testi)
                    <div class="reveal-scale delay-{{ ($index % 3 + 1) * 100 }} bg-gradient-to-b from-slate-900/90 to-slate-950/90 backdrop-blur-sm p-6 md:p-8 rounded-3xl border border-slate-900 flex flex-col justify-between space-y-6 shadow-xl relative group hover:border-slate-800 transition-all">
                        <span class="absolute top-4 right-6 text-5xl md:text-6xl font-serif text-slate-800 pointer-events-none group-hover:text-[#FF5A09]/10 transition-colors">“</span>
                        <p class="text-slate-300 italic text-xs md:text-sm leading-relaxed relative z-10 font-medium">
                            "{!! e($testi->comment) !!}"
                        </p>
                        <div class="flex items-center gap-4 pt-4 border-t border-slate-900/60">
                            <div class="w-9 h-9 bg-gradient-to-br from-[#FF5A09] to-orange-600 text-white font-black rounded-xl flex items-center justify-center text-[10px] uppercase shadow-md shadow-[#FF5A09]/10">
                                {{ substr($testi->user->name, 0, 2) }}
                            </div>
                            <div>
                                <h4 class="font-bold text-xs md:text-sm text-white tracking-tight">{{ $testi->user->name }}</h4>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span class="text-[9px] text-amber-500 font-bold tracking-tighter">{{ str_repeat('★', $testi->rating) }}</span>
                                    <span class="text-[8px] text-slate-500 font-bold uppercase tracking-wider">Verified</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                @foreach([
                    ['name' => 'Andi Wijaya', 'initial' => 'AW', 'text' => 'Barbernya ramah banget, komunikatif, dan ngerti betul model rambut yang pas buat bentuk wajah bulat saya.'],
                    ['name' => 'Budi Santoso', 'initial' => 'BS', 'text' => 'Sistem booking lewat web ini membantu banget, gak perlu buang waktu ngantre lama di pangkas rambut biasa.'],
                    ['name' => 'Giri Pratama', 'initial' => 'GP', 'text' => 'Treatment pijat handuk hangatnya juara! Sangat pas buat melepas penat setelah seharian lelah bekerja.']
                ] as $index => $dummy)
                    <div class="reveal-scale delay-{{ ($index % 3 + 1) * 100 }} bg-slate-900/90 backdrop-blur-sm p-6 md:p-8 rounded-3xl border border-slate-900 flex flex-col justify-between space-y-6 shadow-xl relative group hover:border-slate-800 transition-all">
                        <span class="absolute top-4 right-6 text-5xl md:text-6xl font-serif text-slate-800 pointer-events-none group-hover:text-[#FF5A09]/10 transition-colors">“</span>
                        <p class="text-slate-300 italic text-xs md:text-sm leading-relaxed font-medium">"{{ $dummy['text'] }}"</p>
                        <div class="flex items-center gap-4 pt-4 border-t border-slate-900/60">
                            <div class="w-9 h-9 bg-slate-800 text-slate-300 font-black rounded-xl flex items-center justify-center text-xs shadow-inner">{{ $dummy['initial'] }}</div>
                            <div>
                                <h4 class="font-bold text-xs md:text-sm text-white tracking-tight">{{ $dummy['name'] }}</h4>
                                <p class="text-[8px] text-amber-500 font-bold tracking-wider uppercase mt-0.5">★★★★★ Customer</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</section>

    {{-- 7. FAQ SECTION --}}
<section class="py-20 md:py-28 relative z-10 overflow-hidden bg-slate-950" id="faq" x-data="{ active: null }">
    {{-- 👑 KUNCI UTAMA: Background Gambar dengan Opacity 0.33 --}}
    <div class="absolute inset-0 z-0 pointer-events-none opacity-[0.33]">
        <img src="{{ asset('images/image-4.jpg') }}" alt="Ganfall FAQ Background" loading="lazy" class="w-full h-full object-cover mix-blend-luminosity cinematic-bg" style="animation-direction: alternate-reverse;">
        {{-- Kombinasi gradasi linier dan radial untuk menjaga fokus keterbacaan teks pertanyaan --}}
        <div class="absolute inset-0 bg-gradient-to-b from-slate-950 via-transparent to-slate-950"></div>
        <div class="absolute inset-0 bg-radial from-transparent via-slate-950/50 to-slate-950"></div>
    </div>

    {{-- Konten Utama (Diberi class relative dan z-10 agar berada di atas background) --}}
    <div class="relative z-10 max-w-3xl mx-auto px-4 sm:px-6">
        <div class="reveal text-center space-y-3 mb-14 md:mb-20">
            <span class="block text-xs font-bold uppercase tracking-widest text-[#FF5A09]">FAQ</span>
            <h2 class="text-2xl sm:text-3xl font-black text-white tracking-tight">Pertanyaan Umum</h2>
        </div>

        <div class="space-y-4">
            @foreach([
                ['q' => 'Apakah harus melakukan booking terlebih dahulu?', 'a' => 'Sangat disarankan melakukan booking online lewat web ini agar slot jam kedatanganmu terjamin pasti tanpa perlu mengantre lama di lokasi.'],
                ['q' => 'Bagaimana jika saya datang terlambat?', 'a' => 'Kami memberikan kompensasi keterlambatan maksimal 10 menit. Jika lewat, slot akan dialihkan ke pelanggan berikutnya demi kenyamanan.'],
                ['q' => 'Apakah mendukung metode pembayaran non-tunai?', 'a' => 'Tentu! Sistem kami terintegrasi dengan Payment Gateway aman yang melayani pembayaran QRIS Online yang memudahkan Anda melakukan pembayaran secara online.'],
                ['q' => 'Apakah ada pengembalian dana apabila booking di Cancel?', 'a' => 'Mohon maaf, dana yang sudah dibayarkan untuk booking tidak dapat dikembalikan apabila Anda membatalkan pesanan secara sepihak. Kami menyarankan Anda untuk memastikan kembali jadwal sebelum melakukan pembayaran..']
            ] as $index => $faq)
                <div class="reveal delay-{{ ($index % 4 + 1) * 100 }} border border-slate-900 rounded-2xl bg-slate-900/80 backdrop-blur-xs overflow-hidden transition-all duration-300" :class="active === {{ $index }} ? 'border-slate-800 bg-slate-900/95 shadow-xl' : ''">
                    <button class="w-full text-left p-5 md:p-6 font-bold text-slate-200 flex justify-between items-center hover:text-white transition-all focus:outline-none gap-4" @click="active === {{ $index }} ? active = null : active = {{ $index }}">
                        <span class="text-xs sm:text-sm md:text-base tracking-tight leading-snug">{{ $faq['q'] }}</span>
                        <span class="text-xl text-[#FF5A09] font-light transition-transform duration-300 transform select-none" :class="active === {{ $index }} ? 'rotate-45 text-orange-400' : ''">+</span>
                    </button>
                    <div class="p-5 md:p-6 text-xs md:text-sm text-slate-400 border-t border-slate-900 bg-slate-950/90 leading-relaxed font-medium" x-show="active === {{ $index }}" x-collapse x-cloak>
                        {{ $faq['a'] }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

    {{-- 8. KONTAK & LOKASI --}}
<section class="py-20 md:py-28 relative z-10 overflow-hidden bg-slate-950">
    {{-- 👑 KUNCI UTAMA: Background Gambar dengan Opacity 0.27 --}}
    <div class="absolute inset-0 z-0 pointer-events-none opacity-[0.33]">
        <img src="{{ asset('images/image-3.jpg') }}" alt="Ganfall Location Background" loading="lazy" class="w-full h-full object-cover mix-blend-luminosity cinematic-bg">
        {{-- Gradasi linier dan radial melingkar tipis agar teks detail dan maps tidak kabur --}}
        <div class="absolute inset-0 bg-gradient-to-b from-slate-950 via-transparent to-slate-950"></div>
        <div class="absolute inset-0 bg-radial from-transparent via-slate-950/40 to-slate-950"></div>
    </div>

    {{-- Konten Utama (Diberi class relative dan z-10 agar berada di atas background) --}}
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
        <div class="reveal-left space-y-6 lg:col-span-5 text-center lg:text-left">
            <div class="flex items-center justify-center lg:justify-start gap-3">
                <div class="h-[1px] w-8 bg-[#FF5A09]"></div>
                <span class="text-xs font-bold uppercase tracking-widest text-[#FF5A09]">Lokasi</span>
            </div>
            <h2 class="text-2xl sm:text-3xl font-black text-white tracking-tight">Kunjungi Barber Kami</h2>
            <p class="text-slate-400 text-xs sm:text-sm md:text-base font-medium leading-relaxed max-w-xl mx-auto lg:mx-0">Temukan gerai kami di pusat strategis Kota Salatiga dengan fasilitas parkir luas serta ruang tunggu yang adem dan nyaman.</p>
            
            {{-- Kotak Detail Kontak Diberi Sentuhan Gradasi Gelap Transparan --}}
            <div class="space-y-4 pt-4 pb-4 px-5 md:px-6 rounded-2xl bg-slate-900/80 backdrop-blur-xs border border-slate-900/60 text-xs md:text-sm text-slate-300 font-medium text-left max-w-md mx-auto lg:mx-0 shadow-lg">
                <div class="flex items-start gap-3">
                    <span class="text-[#FF5A09] font-bold select-none">📍</span> 
                    <p><strong>Alamat:</strong> Jl. Pungkursari No.926f, Salatiga, Kec. Sidorejo, Kota Salatiga, Jawa Tengah 50711</p>
                </div>
                <div class="flex items-start gap-3">
                    <span class="text-[#FF5A09] font-bold select-none">📞</span> 
                    <p><strong>WhatsApp:</strong> <a href="https://wa.me/6281946832346" target="_blank" rel="noopener noreferrer" class="text-slate-300 hover:text-white hover:underline transition-colors">0819-4683-2346</a></p>
                </div>
                <div class="flex items-start gap-3">
                    <span class="text-[#FF5A09] font-bold select-none">⏰</span> 
                    <p><strong>Jam Operasional:</strong> Setiap Hari (10.00 - 21.00 WIB)</p>
                </div>
            </div>
        </div>
        
        {{-- Google Maps Kontainer Iframe Responsif --}}
        <div class="reveal-right h-72 sm:h-80 md:h-96 w-full bg-slate-950 rounded-3xl overflow-hidden border border-slate-900 shadow-2xl lg:col-span-7 p-1 bg-gradient-to-b from-slate-900 to-slate-950/90 backdrop-blur-xs relative">
            <iframe 
                class="w-full h-full rounded-[1.4rem] border-0 filter brightness-90 contrast-105 invert-[90%] sepia-[10%] hue-rotate-[180deg]" 
                src="https://maps.google.com/maps?q=Ganfall%20Barbershop%20Salatiga&t=&z=15&ie=UTF-8&iwloc=&output=embed" 
                allowfullscreen="" 
                loading="lazy" 
                referrerpolicy="no-referrer-when-downgrade">
            </iframe>
        </div>
    </div>
</section>

    {{-- 9. FOOTER --}}
    <footer class="bg-slate-950 text-slate-500 text-xs border-t border-slate-900/60 relative z-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-12 md:py-16 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-12 gap-8 text-center sm:text-left">
            <div class="sm:col-span-2 md:col-span-6 space-y-4">
                <span class="text-base md:text-lg font-black text-white tracking-widest uppercase">GANFALL<span class="text-[#FF5A09]">BARBERSHOP</span></span>
                <p class="max-w-xs text-slate-500 text-xs leading-relaxed font-medium mx-auto sm:mx-0">
                    Sistem reservasi potong rambut terintegrasi digital demi ketampanan maksimal pria modern di Kota Salatiga.
                </p>
            </div>
            <div class="space-y-3 col-span-1 md:col-span-3">
                <h4 class="font-bold text-white text-[11px] uppercase tracking-widest text-[#FF5A09]">Tautan Pintar</h4>
                <ul class="space-y-2 font-medium">
                    <li><a href="#" class="hover:text-white transition-colors">Beranda</a></li>
                    <li><a href="#faq" class="hover:text-white transition-colors">Pertanyaan Umum</a></li>
                    <li><a href="{{ route('booking') }}" class="hover:text-white transition-colors">Booking Slot</a></li>
                    
                </ul>
            </div>
            <div class="space-y-3 col-span-1 md:col-span-3">
    <h4 class="font-bold text-[11px] uppercase tracking-widest text-[#FF5A09]">Social Media</h4>
    <ul class="space-y-2 font-medium text-slate-400 text-xs sm:text-sm">
        {{-- Link Instagram --}}
        <li>
            <a href="https://www.instagram.com/ganfall.id?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==" 
               target="_blank" 
               rel="noopener noreferrer" 
               class="hover:text-white transition-colors inline-flex items-center gap-1.5 group">
                <span>Instagram</span>
                <svg class="w-3 h-3 text-slate-500 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                </svg>
            </a>
        </li>
        
        {{-- Tambahan Link WhatsApp --}}
        <li>
            <a href="https://wa.me/6281946832346" 
               target="_blank" 
               rel="noopener noreferrer" 
               class="inline-flex items-center gap-1.5 text-slate-400 hover:text-white transition-colors">
                <span>WhatsApp: 0819-4683-2346</span>
            </a>
        </li>
    </ul>
</div>
        </div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 border-t border-slate-900/40 text-center text-[10px] md:text-[11px] text-slate-600 font-medium">
            © 2026 Ganfall Barbershop. All Rights Reserved.
        </div>
    </footer>

    {{-- SCRIPT OTOMATIS SLIDER --}}
    <script>
        document.addEventListener("livewire:navigated", function() {
            const slider = document.getElementById("ganfallSlider");
            const dots = document.querySelectorAll(".ganfall-dot");
            let currentIndex = 0;
            const totalSlides = 3;
            const slideInterval = 4000;

            function updateSlider() {
                if(!slider) return;
                slider.style.transform = `translateX(-${currentIndex * 100}%)`;
                
                dots.forEach((dot, index) => {
                    if (index === currentIndex) {
                        dot.classList.remove("bg-white/40");
                        dot.classList.add("bg-white", "w-5");
                    } else {
                        dot.classList.remove("bg-white", "w-5");
                        dot.classList.add("bg-white/40");
                    }
                });
            }

            window.goToSlide = function(index) {
                currentIndex = index;
                updateSlider();
            }

            setInterval(() => {
                currentIndex = (currentIndex + 1) % totalSlides;
                updateSlider();
            }, slideInterval);

            updateSlider();
        });

        // ANIMASI REVEAL SAAT SCROLL (Intersection Observer)
        document.addEventListener("livewire:navigated", function() {
            const observerOptions = {
                root: null,
                rootMargin: '0px',
                threshold: 0.15
            };

            const observer = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('active');
                        // Optional: biarkan elemen tetap animate in-out jika di-scroll,
                        // atau unobserve() agar hanya 1 kali animasi:
                        // observer.unobserve(entry.target); 
                    }
                });
            }, observerOptions);

            document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale').forEach(el => {
                observer.observe(el);
            });
        });
    </script>
</div>