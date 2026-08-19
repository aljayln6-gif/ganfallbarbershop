<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $title ?? 'Ganfall Barbershop - Gaya Rambut Maksimal di Salatiga' }}</title>

    <meta name="description" content="{{ $metaDescription ?? 'Ganfall Barbershop adalah pilihan terbaik untuk cukur rambut premium pria di Salatiga. Dapatkan gaya rambut maksimal, perawatan rambut berkualitas, dan pelayanan barberman profesional.' }}">
    <meta name="keywords" content="{{ $metaKeywords ?? 'barbershop, potong rambut pria, cukur rambut, hair salon pria, gaya rambut pria, semir rambut, barbershop terdekat, booking barbershop online, ganfall barbershop, barbershop salatiga' }}">
    <link rel="canonical" href="{{ url()->current() }}">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $title ?? 'Ganfall Barbershop - Gaya Rambut Maksimal di Salatiga' }}">
    <meta property="og:description" content="{{ $metaDescription ?? 'Ganfall Barbershop adalah pilihan terbaik untuk cukur rambut premium pria di Salatiga. Dapatkan gaya rambut maksimal, perawatan rambut berkualitas, dan pelayanan barberman profesional.' }}">
    <meta property="og:image" content="{{ asset('images/logo.png') }}">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="{{ url()->current() }}">
    <meta property="twitter:title" content="{{ $title ?? 'Ganfall Barbershop - Gaya Rambut Maksimal di Salatiga' }}">
    <meta property="twitter:description" content="{{ $metaDescription ?? 'Ganfall Barbershop adalah pilihan terbaik untuk cukur rambut premium pria di Salatiga. Dapatkan gaya rambut maksimal, perawatan rambut berkualitas, dan pelayanan barberman profesional.' }}">
    <meta property="twitter:image" content="{{ asset('images/logo.png') }}">

    <!-- JSON-LD Structured Data for Local Business -->
    <script type="application/ld+json">
    {
      "@@context": "https://schema.org",
      "@@type": "BarberShop",
      "name": "Ganfall Barbershop",
      "image": "{{ asset('images/logo.png') }}",
      "@@id": "{{ url('/') }}",
      "url": "{{ url('/') }}",
      "telephone": "+628123456789",
      "address": {
        "@@type": "PostalAddress",
        "streetAddress": "Jl. Ganfall Salatiga",
        "addressLocality": "Salatiga",
        "addressRegion": "Jawa Tengah",
        "postalCode": "50711",
        "addressCountry": "ID"
      },
      "geo": {
        "@@type": "GeoCoordinates",
        "latitude": -7.3305,
        "longitude": 110.5084
      },
      "openingHoursSpecification": {
        "@@type": "OpeningHoursSpecification",
        "dayOfWeek": [
          "Monday",
          "Tuesday",
          "Wednesday",
          "Thursday",
          "Friday",
          "Saturday",
          "Sunday"
        ],
        "opens": "10:00",
        "closes": "21:00"
      },
      "sameAs": [
        "https://www.instagram.com/ganfall.barbershop"
      ]
    }
    </script>

    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png?v=1') }}">

    <!-- Preload Hero Background Image for better LCP -->
    <link rel="preload" as="image" href="{{ asset('images/hero-bg.jpg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[#0B132B] text-slate-100 antialiased" x-data="{ mobileMenuOpen: false }">

    {{-- HIDDEN FORM UNTUK LOGOUT SECARA AMAN (POST METHOD) --}}
    @auth
        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
            @csrf
        </form>
    @endauth

    <nav class="bg-[#0B132B] text-white sticky top-0 z-50 border-b border-slate-800 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                
                {{-- LOGO BRAND --}}
                <div class="flex-shrink-0">
                    <a href="/" class="flex items-center">
                    <img src="{{ asset('images/logo.png') }}" alt="Ganfall Barbershop Logo" class="h-10 w-auto object-contain">
                    </a>
                </div>

                {{-- DESKTOP MENUS --}}
                <div class="hidden md:block">
                    <div class="ml-10 flex items-center space-x-8 text-sm font-medium">
                        <a href="{{ route('home') }}" wire:navigate class="hover:text-[#FF5A09] transition-colors py-2">Beranda</a>
                        <a href="/#layanan" class="hover:text-[#FF5A09] transition-colors py-2">Layanan</a>
                        <a href="/#barber" class="hover:text-[#FF5A09] transition-colors py-2">Barber Team</a>
                        <a href="{{ route('booking') }}" wire:navigate class="hover:text-[#FF5A09] transition-colors py-2">Booking</a>
                    </div>
                </div>

                {{-- DESKTOP AUTH BUTTONS / USER DROPDOWN --}}
                <div class="hidden md:block">
                    @auth
                        <div class="flex items-center gap-6">
                            <a href="{{ route('booking.history') }}" wire:navigate class="text-xs text-slate-400 hover:text-white transition-colors font-medium">
                                Riwayat Booking
                            </a>
                            
                            {{-- INTERAKTIF DROPDOWN USER (ALPINE JS) --}}
                            <div class="relative" x-data="{ userMenuOpen: false }">
                                <button @click="userMenuOpen = !userMenuOpen" @click.away="userMenuOpen = false" class="flex items-center gap-2.5 bg-slate-900/80 hover:bg-slate-800 px-4 py-2 rounded-xl border border-slate-800 transition-all focus:outline-none">
                                    <div class="w-6 h-6 rounded-full bg-[#FF5A09] text-xs font-bold flex items-center justify-center text-white capitalize shadow-md shadow-[#FF5A09]/20">
                                        {{ substr(auth()->user()->name, 0, 1) }}
                                    </div>
                                    <span class="text-sm font-semibold text-slate-200">{{ auth()->user()->name }}</span>
                                    <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="userMenuOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                </button>

                                {{-- ELEMEN MENU DROPDOWN --}}
                                <div x-show="userMenuOpen" x-cloak x-transition class="absolute right-0 mt-2 w-48 bg-slate-900 border border-slate-800 rounded-xl shadow-xl py-1.5 z-50">
                                    <a href="{{ route('profile') }}" wire:navigate class="block px-4 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white transition-colors">
                                        👤 Profil Saya
                                    </a>
                                    <div class="border-t border-slate-800/80 my-1"></div>
                                    <a href="{{ route('logout') }}" 
                                       onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                                       class="block px-4 py-2 text-sm text-red-400 hover:bg-red-500/10 hover:text-red-300 transition-colors font-medium">
                                        🚪 Keluar / Logout
                                    </a>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center gap-4">
                            <a href="{{ route('login') }}" wire:navigate class="text-sm font-medium text-slate-400 hover:text-white transition-colors">
                                Masuk
                            </a>
                            <a href="{{ route('register') }}" wire:navigate class="bg-[#FF5A09] hover:bg-[#d84906] text-white text-sm font-bold px-5 py-2.5 rounded-xl shadow-md shadow-[#FF5A09]/10 transition-all">
                                Daftar Member
                            </a>
                        </div>
                    @endauth
                </div>

                {{-- MOBILE MENU BUTTON --}}
                <div class="flex md:hidden">
                    <button @click="mobileMenuOpen = !mobileMenuOpen" type="button" class="inline-flex items-center justify-center p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 focus:outline-none transition-colors">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path :class="mobileMenuOpen ? 'hidden' : 'inline-flex'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            <path :class="mobileMenuOpen ? 'inline-flex' : 'hidden'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

            </div>
        </div>

        {{-- MOBILE NAVIGATION DRAWER --}}
        <div x-show="mobileMenuOpen" x-cloak class="md:hidden bg-[#0F1934] border-b border-slate-800 animate-fadeIn" @click.away="mobileMenuOpen = false">
            <div class="px-2 pt-2 pb-4 space-y-1 sm:px-3 text-base font-medium">
                <a href="{{ route('home') }}" wire:navigate @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-xl text-slate-200 hover:bg-slate-800 hover:text-white">Beranda</a>
                <a href="/#layanan" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-xl text-slate-200 hover:bg-slate-800 hover:text-white">Layanan</a>
                <a href="/#barber" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-xl text-slate-200 hover:bg-slate-800 hover:text-white">Barber Team</a>
                <a href="{{ route('booking') }}" wire:navigate @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-xl text-slate-200 hover:bg-slate-800 hover:text-white">Booking Now</a>
                
                <div class="border-t border-slate-800 my-2 pt-2">
                    @auth
                        <a href="{{ route('booking.history') }}" wire:navigate @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-xl text-slate-300 hover:bg-slate-800">Riwayat Booking</a>
                        <a href="{{ route('profile') }}" wire:navigate @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-xl text-slate-300 hover:bg-slate-800">Profil Saya</a>
                        
                        {{-- MENU LOGOUT PADA MOBILE --}}
                        <a href="{{ route('logout') }}" 
                           onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                           class="block px-3 py-2.5 rounded-xl font-bold text-red-400 hover:bg-red-500/10">
                            🚪 Keluar / Logout ({{ auth()->user()->name }})
                        </a>
                    @else
                        <a href="{{ route('login') }}" wire:navigate @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-xl text-slate-300 hover:bg-slate-800">Masuk</a>
                        <a href="{{ route('register') }}" wire:navigate @click="mobileMenuOpen = false" class="block mx-3 my-2 text-center bg-[#FF5A09] text-white font-bold py-2.5 rounded-xl">Daftar Member</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    {{-- MAIN RENDER APPLICATION COMPONENTS --}}
    <main>
        {{ $slot }}
    </main>

</body>
</html>