<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>@yield('title', 'MIRAKI JEWELS | Anti-Tarnish & Skin Safe Everyday Luxury Jewellery')</title>
  <link rel="icon" type="image/png" href="/brand/meraqi-icon.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            obsidian: { 950: '#111214', 900: '#1C1D21', 800: '#272930', 700: '#3D3F47' },
            gold: { 50: '#FBF7EE', 100: '#F5E9DB', 200: '#EFE0BE', 300: '#E0CEA8', 400: '#CEB88A', 500: '#C0A97C', 600: '#A88C5D', 700: '#8A6F42', 800: '#6B5430' },
            ivory: { 50: '#FCFAF6', 100: '#F7F3EC', 200: '#EAE2D3', 300: '#DCD0B9' },
          },
          fontFamily: {
            serif: ['"Cormorant Garamond"', 'Georgia', 'serif'],
            sans: ['Inter', 'system-ui', 'sans-serif'],
          },
        }
      }
    }
  </script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <style>
    [x-cloak] { display: none !important; }
    html, body { overflow-x: hidden; max-width: 100%; }
    .luxury-divider { height: 1px; background: linear-gradient(90deg, transparent, #C0A97C, transparent); }
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    @keyframes miraki-marquee {
      0% { transform: translateX(0%); }
      100% { transform: translateX(-50%); }
    }
    .animate-miraki-marquee {
      display: flex;
      width: max-content;
      animation: miraki-marquee 26s linear infinite;
    }
    .animate-miraki-marquee:hover { animation-play-state: paused; }
    /* Flashlight / Sheen sweep left-to-right on product card hover */
    .product-sheen { position: relative; overflow: hidden; }
    .product-sheen::after {
      content: '';
      position: absolute;
      inset: 0;
      width: 55%;
      height: 100%;
      background: linear-gradient(110deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.42) 50%, rgba(255,255,255,0) 100%);
      transform: translateX(-140%) skewX(-18deg);
      pointer-events: none;
      z-index: 10;
    }
    .group:hover .product-sheen::after {
      animation: miraki-sheen 0.85s ease-out forwards;
    }
    @keyframes miraki-sheen {
      0% { transform: translateX(-140%) skewX(-18deg); }
      100% { transform: translateX(260%) skewX(-18deg); }
    }
    /* Luxury Ivory-Gold Shimmer Skeleton while images load */
    .img-shimmer {
      background: linear-gradient(90deg, #F7F3EC 25%, #EFE6D5 50%, #F7F3EC 75%);
      background-size: 200% 100%;
      animation: miraki-shimmer 1.4s ease-in-out infinite;
    }
    @keyframes miraki-shimmer {
      0% { background-position: 200% 0; }
      100% { background-position: -200% 0; }
    }
  </style>
</head>
@php
  $navCats = \App\Models\Category::where('is_active', true)->where('is_featured', true)->orderBy('sort_order')->take(7)->get();
  $b1gxBadges = \App\Services\StorefrontConfig::headerB1gxBadges();
  $activeCatSlug = request()->route('categorySlug');
  if (!$activeCatSlug && isset($product) && $product?->category) {
      $activeCatSlug = $product->category->slug;
  }
  $announcements = \App\Models\SiteSetting::getValue('announcements', ['Anti-Tarnish & Skin Safe Jewellery • Waterproof Daily Wear', 'FREE Pan-India Delivery on All Orders', 'Get Extra Rs. 75 OFF on Prepaid Orders | COD Available']);
  if (!is_array($announcements) || empty($announcements)) {
      $announcements = ['Anti-Tarnish & Skin Safe Jewellery • Waterproof Daily Wear'];
  }
  $storeProfile = \App\Models\SiteSetting::getValue('store_profile', ['storeName' => 'MIRAKI JEWELS', 'phone' => '+91 8169426418', 'email' => 'mirakijewels.india@gmail.com']);
  $socialLinks = \App\Models\SiteSetting::getValue('social_links', ['instagram' => 'https://www.instagram.com/miraqijewels/', 'whatsapp' => '918169426418']);
  $waHref = 'https://wa.me/' . preg_replace('/\D/', '', $socialLinks['whatsapp'] ?? '918169426418');
@endphp
<body class="bg-ivory-50 text-obsidian-900 font-sans antialiased" x-data="mirakiStore()" x-init="init()">

  {{-- Top Obsidian Announcement Carousel with Prev/Next Arrows (SS 1) --}}
  <div class="bg-obsidian-950 text-gold-200 border-b border-gold-500/25"
       x-data="{ i: 0, msgs: @js(array_values($announcements)), prev() { this.i = (this.i - 1 + this.msgs.length) % this.msgs.length; }, next() { this.i = (this.i + 1) % this.msgs.length; } }"
       x-init="if(msgs.length > 1) setInterval(() => next(), 4500)">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-1.5 text-[11px] font-medium tracking-[0.06em]">
      <button type="button" @click="prev()" aria-label="Previous announcement" class="px-2 text-gold-300/80 transition hover:text-white {{ count($announcements) > 1 ? '' : 'invisible' }}">‹</button>
      <span class="truncate px-2 text-center" x-text="msgs[i]"></span>
      <button type="button" @click="next()" aria-label="Next announcement" class="px-2 text-gold-300/80 transition hover:text-white {{ count($announcements) > 1 ? '' : 'invisible' }}">›</button>
    </div>
  </div>

  {{-- Sticky Luxury Navbar --}}
  <header class="sticky top-0 z-40 border-b border-gold-200 bg-white/95 backdrop-blur-md">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-1.5 px-2.5 py-2.5 sm:gap-3 sm:px-4 sm:py-3 lg:px-6">
      <div class="flex items-center gap-1.5 sm:gap-3 min-w-0 shrink">
        <button @click="mobileNav = true" class="shrink-0 rounded-lg p-1.5 lg:hidden" aria-label="Menu">
          <svg class="h-5 w-5 sm:h-6 sm:w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <a href="{{ route('home') }}" class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
          <div class="flex h-9 w-9 sm:h-11 sm:w-11 items-center justify-center rounded-full border-2 border-gold-400/70 bg-obsidian-900 p-1">
            <img src="/brand/meraqi-monogram.png" alt="M" class="h-full w-full object-contain" />
          </div>
          <div class="leading-none">
            <span class="font-serif text-base font-bold tracking-[0.12em] text-obsidian-900 sm:text-2xl sm:tracking-[0.16em]">MIRA<span class="text-gold-600">KI</span></span>
            <p class="text-[7px] font-bold uppercase tracking-[0.3em] text-gold-700 mt-0.5 sm:text-[8px] sm:tracking-[0.38em]">JEWELS</p>
          </div>
        </a>
      </div>

      <nav class="hidden items-center gap-5 lg:flex pt-1">
        @foreach($navCats as $cat)
          @php
            $isActiveNav = $activeCatSlug === $cat->slug || request()->is('shop/' . $cat->slug);
            $catBadge = $b1gxBadges[$cat->slug] ?? ($b1gxBadges['*'] ?? null);
          @endphp
          <a href="{{ route('shop.category', $cat->slug) }}"
             class="relative text-[13px] tracking-wide transition hover:text-gold-600 {{ $isActiveNav ? 'text-gold-600 font-semibold' : 'font-medium text-obsidian-800' }}">
            @if($catBadge)
              <span class="pointer-events-none absolute -top-3.5 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-rose-600 px-1.5 py-[1px] text-[8px] font-extrabold uppercase tracking-wide text-white shadow-sm">{{ $catBadge }}</span>
            @endif
            {{ $cat->name }}
          </a>
        @endforeach
        <a href="{{ route('exchange') }}" class="text-[13px] tracking-wide transition hover:text-gold-600 {{ request()->routeIs('exchange') ? 'text-gold-600 font-semibold' : 'font-medium text-obsidian-800' }}">Exchange Order</a>
      </nav>

      <div class="flex items-center gap-0.5 sm:gap-2.5 shrink-0">
        <button @click="openSearch()" aria-label="Search" class="rounded-full p-1.5 sm:p-2 text-obsidian-900 hover:bg-gold-100">
          <svg class="h-[18px] w-[18px] sm:h-5 sm:w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        </button>
        <a href="{{ route('wishlist') }}" class="relative rounded-full p-1.5 sm:p-2 text-obsidian-900 hover:bg-gold-100">
          <svg class="h-[18px] w-[18px] sm:h-5 sm:w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 21s-7-4.5-9.5-8.5C.7 9.4 2.4 5 6.8 5c2.2 0 3.9 1.2 5.2 2.8C13.3 6.2 15 5 17.2 5c4.4 0 6.1 4.4 4.3 7.5C19 16.5 12 21 12 21z"/></svg>
          <span x-show="wishlist.length > 0" x-text="wishlist.length" class="absolute right-0 top-0 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-rose-700 px-1 text-[9px] font-bold text-white"></span>
        </a>
        <a href="{{ route('cart') }}" class="relative rounded-full p-1.5 sm:p-2 text-obsidian-900 hover:bg-gold-100">
          <svg class="h-[18px] w-[18px] sm:h-5 sm:w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M6 7h12l1 13H5L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
          <span x-show="cartCount > 0" x-text="cartCount" class="absolute right-0 top-0 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-obsidian-900 px-1 text-[9px] font-bold text-gold-300"></span>
        </a>

        @auth
          <div class="relative shrink-0" x-data="{ open: false }" @click.outside="open = false">
            <button @click="open = !open" aria-label="Account menu" class="flex items-center gap-1 rounded-full border border-gold-400 bg-obsidian-900 px-2 py-1.5 sm:px-3.5 text-[11px] font-semibold text-gold-200 hover:bg-gold-600 hover:text-white whitespace-nowrap">
              <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
              <span class="hidden sm:inline max-w-[78px] truncate">{{ explode(' ', auth()->user()->name)[0] }}</span>
              <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div x-show="open" x-cloak class="absolute right-0 mt-2 w-56 overflow-hidden rounded-2xl border border-gold-300 bg-white shadow-xl z-50">
              <div class="border-b border-ivory-200 bg-ivory-50 px-4 py-2.5">
                <p class="truncate text-xs font-bold">{{ auth()->user()->name }}</p>
                <p class="truncate text-[10px] text-obsidian-700/70">{{ auth()->user()->email }}</p>
              </div>
              <div class="py-1 text-xs font-medium">
                @if(auth()->user()->isAdmin())
                  <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 font-bold text-gold-700 hover:bg-gold-50">Admin ERP Dashboard</a>
                @endif
                <a href="{{ route('account', ['tab' => 'profile']) }}" class="block px-4 py-2 hover:bg-gold-50">My Profile</a>
                <a href="{{ route('account', ['tab' => 'orders']) }}" class="block px-4 py-2 hover:bg-gold-50">My Orders &amp; History</a>
                <a href="{{ route('account', ['tab' => 'addresses']) }}" class="block px-4 py-2 hover:bg-gold-50">Shipping Addresses</a>
                <a href="{{ route('track.order') }}" class="block px-4 py-2 hover:bg-gold-50">Track Order</a>
              </div>
              <form method="POST" action="{{ route('logout') }}" class="border-t border-ivory-200 p-1.5">
                @csrf
                <button class="w-full rounded-xl px-3.5 py-2 text-left text-xs font-bold text-rose-700 hover:bg-rose-50">Logout</button>
              </form>
            </div>
          </div>
        @else
          <a href="{{ route('login') }}" class="shrink-0 whitespace-nowrap rounded-full border border-gold-400 bg-obsidian-900 px-3 py-1.5 text-[11px] font-semibold text-gold-200 hover:bg-gold-600 hover:text-white">Sign In</a>
        @endauth
      </div>
    </div>
  </header>

  {{-- Mobile Drawer --}}
  <div x-show="mobileNav" x-cloak class="fixed inset-0 z-50 flex lg:hidden">
    <div @click="mobileNav = false" class="fixed inset-0 bg-obsidian-950/60"></div>
    <div class="relative z-10 flex w-72 flex-col bg-ivory-50 p-5 shadow-2xl">
      <div class="flex items-center justify-between border-b border-gold-200 pb-3">
        <span class="font-serif text-xl font-bold tracking-widest">MIRA<span class="text-gold-600">KI</span> JEWELS</span>
        <button @click="mobileNav = false" class="text-lg">✕</button>
      </div>
      <div class="mt-4 space-y-1">
        @foreach($navCats as $cat)
          <a href="{{ route('shop.category', $cat->slug) }}" class="block rounded-lg px-3 py-2 text-sm font-medium hover:bg-ivory-200">{{ $cat->name }}</a>
        @endforeach
        <a href="{{ route('exchange') }}" class="block rounded-lg px-3 py-2 text-sm font-medium hover:bg-ivory-200">Exchange Order</a>
        <a href="{{ route('track.order') }}" class="block rounded-lg px-3 py-2 text-sm font-medium hover:bg-ivory-200">Track Order</a>
      </div>
      <div class="mt-auto border-t border-gold-200 pt-4 space-y-2">
        @auth
          <a href="{{ route('account') }}" class="block rounded-full bg-obsidian-900 py-2 text-center text-xs font-bold uppercase text-gold-200">My Account &amp; Orders</a>
          <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full rounded-full bg-rose-700 py-2 text-xs font-bold uppercase text-white">Logout</button></form>
        @else
          <a href="{{ route('login') }}" class="block rounded-full bg-obsidian-900 py-2 text-center text-xs font-bold uppercase text-gold-200">Sign In</a>
        @endauth
      </div>
    </div>
  </div>

  {{-- Visual Predictive Search Overlay --}}
  <div x-show="searchOpen" x-cloak class="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm" @click.self="searchOpen = false">
    <div class="bg-white shadow-2xl border-b border-gold-300">
      <div class="mx-auto max-w-6xl px-4 py-5">
        <div class="flex items-center gap-3 border-b border-gold-200 pb-3">
          <svg class="h-5 w-5 text-gold-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
          <input x-model="searchQuery" @input.debounce.250ms="doSearch()" type="text" placeholder="Search necklaces, earrings, rings, SKU..." class="flex-1 bg-transparent text-base focus:outline-none" autofocus />
          <button @click="searchOpen = false" class="text-xl text-obsidian-700">✕</button>
        </div>
        <div class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
          <template x-for="p in searchResults" :key="p.id">
            <a :href="'/products/' + p.slug" class="group text-center">
              <div class="relative aspect-[4/5] overflow-hidden rounded-lg bg-ivory-100">
                <img :src="p.image" :alt="p.name" class="h-full w-full object-cover transition group-hover:scale-105" />
                <span x-show="p.discount > 0" x-text="'SAVE ' + p.discount + '%'" class="absolute left-2 top-2 rounded bg-rose-800 px-2 py-0.5 text-[10px] font-bold text-white"></span>
              </div>
              <p class="mt-2 line-clamp-2 text-xs font-semibold" x-text="p.name"></p>
              <p class="mt-1 text-xs font-bold text-rose-800" x-text="'₹' + Number(p.price).toLocaleString('en-IN')"></p>
            </a>
          </template>
        </div>
      </div>
    </div>
  </div>

  {{-- Flash messages --}}
  @if(session('success'))
    <div class="mx-auto max-w-7xl px-4 pt-4">
      <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">{{ session('success') }}</div>
    </div>
  @endif

  <main>@yield('content')</main>

  {{-- Toast --}}
  <div x-show="toast" x-cloak x-text="toast" class="fixed bottom-6 left-1/2 z-50 -translate-x-1/2 rounded-full bg-obsidian-900 px-6 py-2.5 text-xs font-semibold text-gold-200 shadow-2xl"></div>

  {{-- Footer (SS 3) --}}
  <footer class="mt-16 bg-obsidian-900 text-ivory-100 border-t border-gold-500/30">
    <div class="border-b border-white/10">
      <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-6 px-4 py-10 text-center lg:flex-row lg:px-6 lg:text-left">
        <div>
          <p class="text-[10px] font-bold uppercase tracking-[0.26em] text-gold-400">The Private Circle</p>
          <h3 class="mt-1 font-serif text-3xl text-white sm:text-4xl">Early Access to New Anti-Tarnish Drops</h3>
          <p class="mt-1 text-xs text-ivory-200/70">Receive new launches, exclusive offers, and festive jewellery previews.</p>
        </div>
        <form method="POST" action="{{ route('newsletter') }}" class="flex w-full max-w-md flex-col gap-2 sm:flex-row">
          @csrf
          <input type="email" name="email" required placeholder="Enter your email address" class="flex-1 rounded-full border border-gold-500/35 bg-obsidian-800 px-5 py-3 text-sm text-white placeholder:text-ivory-200/45 focus:border-gold-400 focus:outline-none" />
          <button class="rounded-full bg-gold-500 px-7 py-3 text-[11px] font-bold uppercase tracking-[0.16em] text-obsidian-950 transition hover:bg-gold-300">Subscribe</button>
        </form>
      </div>
    </div>

    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:grid-cols-2 lg:grid-cols-4 lg:px-6">
      <div>
        <img src="/brand/meraqi-logo-dark.png" alt="MIRAKI JEWELS" class="h-14 w-auto object-contain" />
        <p class="mt-4 text-xs leading-relaxed text-ivory-200/75">Modern anti-tarnish, skin-safe jewellery designed for effortless everyday and festive elegance. Crafted for lasting shine and comfortable all-day wear.</p>
        <div class="mt-4 flex flex-wrap gap-2">
          <span class="inline-flex items-center gap-1 rounded-full border border-gold-500/35 bg-obsidian-800/80 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-gold-200">💧 Anti-Tarnish</span>
          <span class="inline-flex items-center gap-1 rounded-full border border-gold-500/35 bg-obsidian-800/80 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-gold-200">🛡 Skin Safe</span>
        </div>
      </div>
      <div>
        <h4 class="font-serif text-xl text-gold-300">Collections</h4>
        <ul class="mt-3 space-y-2 text-xs text-ivory-200/80">
          <li><a href="{{ route('shop') }}" class="hover:text-gold-300">Shop All Jewellery</a></li>
          @foreach($navCats as $cat)
            <li><a href="{{ route('shop.category', $cat->slug) }}" class="hover:text-gold-300">{{ $cat->name }}</a></li>
          @endforeach
        </ul>
      </div>
      <div>
        <h4 class="font-serif text-xl text-gold-300">Customer Care</h4>
        <ul class="mt-3 space-y-2 text-xs text-ivory-200/80">
          <li><a href="{{ route('about') }}" class="hover:text-gold-300">Our Story</a></li>
          <li><a href="{{ route('track.order') }}" class="hover:text-gold-300">Track Your Order</a></li>
          <li><a href="{{ route('contact') }}" class="hover:text-gold-300">Contact Concierge</a></li>
          <li><a href="{{ route('policy', 'shipping') }}" class="hover:text-gold-300">Shipping Policy</a></li>
          <li><a href="{{ route('policy', 'returns') }}" class="hover:text-gold-300">Exchange &amp; Return Policy</a></li>
          <li><a href="{{ route('policy', 'privacy') }}" class="hover:text-gold-300">Privacy Policy</a></li>
          <li><a href="{{ route('policy', 'terms') }}" class="hover:text-gold-300">Terms of Service</a></li>
        </ul>
      </div>
      <div>
        <h4 class="font-serif text-xl text-gold-300">Customer Support</h4>
        <ul class="mt-3 space-y-2.5 text-xs text-ivory-200/80">
          <li class="flex items-center gap-2"><span class="text-gold-400">📍</span><span>Online store only</span></li>
          <li class="flex items-center gap-2"><span class="text-gold-400">📞</span><a href="tel:{{ preg_replace('/\s/', '', $storeProfile['phone'] ?? '+918169426418') }}" class="hover:text-gold-300">{{ $storeProfile['phone'] ?? '+91 8169426418' }}</a></li>
          <li class="flex items-center gap-2"><span class="text-gold-400">✉️</span><a href="mailto:{{ $storeProfile['email'] ?? 'mirakijewels.india@gmail.com' }}" class="hover:text-gold-300 break-all">{{ $storeProfile['email'] ?? 'mirakijewels.india@gmail.com' }}</a></li>
          <li class="flex flex-wrap gap-2 pt-2 text-[11px]">
            <a href="{{ $waHref }}" target="_blank" class="rounded-full border border-emerald-500/45 px-3.5 py-1 text-emerald-300 transition hover:bg-emerald-600 hover:text-white">WhatsApp</a>
            @if(!empty($socialLinks['instagram']))
              <a href="{{ $socialLinks['instagram'] }}" target="_blank" class="rounded-full border border-pink-400/45 px-3.5 py-1 text-pink-300 transition hover:bg-pink-600 hover:text-white">Instagram</a>
            @endif
            @if(!empty($socialLinks['facebook']))
              <a href="{{ $socialLinks['facebook'] }}" target="_blank" class="rounded-full border border-blue-400/45 px-3.5 py-1 text-blue-300 transition hover:bg-blue-600 hover:text-white">Facebook</a>
            @endif
            @if(!empty($socialLinks['youtube']))
              <a href="{{ $socialLinks['youtube'] }}" target="_blank" class="rounded-full border border-red-400/45 px-3.5 py-1 text-red-300 transition hover:bg-red-600 hover:text-white">YouTube</a>
            @endif
            @if(!empty($socialLinks['pinterest']))
              <a href="{{ $socialLinks['pinterest'] }}" target="_blank" class="rounded-full border border-rose-400/45 px-3.5 py-1 text-rose-300 transition hover:bg-rose-600 hover:text-white">Pinterest</a>
            @endif
            @if(!empty($socialLinks['twitter']))
              <a href="{{ $socialLinks['twitter'] }}" target="_blank" class="rounded-full border border-ivory-200/35 px-3.5 py-1 text-ivory-200 transition hover:bg-white hover:text-obsidian-950">X</a>
            @endif
          </li>
        </ul>
      </div>
    </div>
    <div class="border-t border-white/10 py-4 text-center text-[11px] text-ivory-200/60">
      © {{ date('Y') }} {{ $storeProfile['storeName'] ?? 'MIRAKI JEWELS' }}. All rights reserved.
    </div>
  </footer>

  {{-- Floating WhatsApp --}}
  <a href="{{ $waHref }}" target="_blank" aria-label="Chat on WhatsApp" class="fixed bottom-5 right-5 z-40 flex h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-xl transition hover:scale-110">
    <svg class="h-7 w-7 fill-current" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.5 14.1c-.2.6-1.3 1.1-1.9 1.2-.5.1-1.1.1-1.8-.1-.4-.1-.9-.3-1.6-.6-2.8-1.2-4.6-4.1-4.7-4.3-.1-.2-1.1-1.5-1.1-2.8 0-1.3.7-2 1-2.3.2-.2.5-.3.7-.3h.5c.2 0 .4 0 .6.4l.8 1.9c.1.2.1.3 0 .5l-.4.5c-.2.2-.3.4-.1.7.2.3.8 1.3 1.7 2.1 1.2 1 2.2 1.3 2.5 1.5.3.1.5.1.7-.1l.6-.7c.2-.2.4-.2.6-.1l1.9.9c.2.1.4.2.5.4 0 .2 0 .8-.2 1.4z"/></svg>
  </a>

  <script>
    // Global image fallback so NO broken-image/404 icon ever appears anywhere on the storefront
    (function () {
      const MIRAKI_IMG_FALLBACK = 'data:image/svg+xml;utf8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400"><rect width="400" height="400" fill="#F7F3EC"/><circle cx="200" cy="182" r="46" fill="none" stroke="#C0A97C" stroke-width="2.5"/><text x="200" y="192" text-anchor="middle" font-family="Georgia,serif" font-size="38" fill="#8A6F42">M</text><text x="200" y="256" text-anchor="middle" font-family="Arial,sans-serif" font-size="13" letter-spacing="4" fill="#8A6F42">MIRAKI JEWELS</text></svg>');
      document.addEventListener('error', function (e) {
        const el = e.target;
        if (el && el.tagName === 'IMG' && !el.dataset.mirakiFallback) {
          el.dataset.mirakiFallback = '1';
          el.src = MIRAKI_IMG_FALLBACK;
          el.classList.remove('opacity-0');
          el.classList.add('opacity-100');
        }
      }, true);
    })();

    function mirakiStore() {
      return {
        cart: [],
        wishlist: [],
        mobileNav: false,
        searchOpen: false,
        searchQuery: '',
        searchResults: [],
        toast: '',
        init() {
          try { this.cart = JSON.parse(localStorage.getItem('miraki_cart') || '[]'); } catch { this.cart = []; }
          try { this.wishlist = JSON.parse(localStorage.getItem('miraki_wishlist') || '[]'); } catch { this.wishlist = []; }
        },
        get cartCount() { return this.cart.reduce((s, i) => s + Number(i.quantity || 1), 0); },
        get cartSubtotal() { return this.cart.reduce((s, i) => s + (Number(i.price) * Number(i.quantity || 1)), 0); },
        addToCart(item) {
          const existing = this.cart.find(c => c.product_id === item.product_id);
          if (existing) existing.quantity += (item.quantity || 1);
          else this.cart.push({ ...item, quantity: item.quantity || 1 });
          localStorage.setItem('miraki_cart', JSON.stringify(this.cart));
          this.showToast('Added to bag: ' + item.name);
        },
        updateQty(idx, delta) {
          this.cart[idx].quantity = Math.max(1, this.cart[idx].quantity + delta);
          localStorage.setItem('miraki_cart', JSON.stringify(this.cart));
        },
        removeFromCart(idx) {
          this.cart.splice(idx, 1);
          localStorage.setItem('miraki_cart', JSON.stringify(this.cart));
        },
        toggleWishlist(id, name) {
          if (this.wishlist.includes(id)) {
            this.wishlist = this.wishlist.filter(x => x !== id);
            this.showToast('Removed from wishlist');
          } else {
            this.wishlist.push(id);
            this.showToast('Saved to wishlist' + (name ? ': ' + name : ''));
          }
          localStorage.setItem('miraki_wishlist', JSON.stringify(this.wishlist));
        },
        showToast(msg) {
          this.toast = msg;
          setTimeout(() => { if (this.toast === msg) this.toast = ''; }, 2600);
        },
        openSearch() {
          this.searchOpen = true;
          this.doSearch();
        },
        async doSearch() {
          const res = await fetch('/search/json?q=' + encodeURIComponent(this.searchQuery || ''));
          const json = await res.json();
          this.searchResults = json.products || [];
        }
      }
    }
  </script>
</body>
</html>
