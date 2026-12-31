@extends('layouts.storefront')
@section('title', ($currentCategory ? $currentCategory->name : 'Shop All Jewellery') . ' | MIRAKI JEWELS')
@section('content')
@php
  $catSlug = $currentCategory?->slug;
  $catCfg = \App\Services\StorefrontConfig::forCategory($catSlug);
  $catBannersLegacy = \App\Models\SiteSetting::getValue('category_banners', []);
  $cb = $catSlug ? ($catBannersLegacy[$catSlug] ?? []) : [];

  $defaultBannerMap = [
      'necklaces' => '/images/banners/banner-necklaces.jpg',
      'earrings' => '/images/banners/banner-earrings.jpg',
      'mangalsutra' => '/images/banners/banner-mangalsutra.jpg',
      'bangles-bracelets' => '/images/banners/banner-bangles.jpg',
      'rings' => '/images/banners/banner-rings.jpg',
  ];
  $fallbackBannerImg = $catSlug ? ($defaultBannerMap[$catSlug] ?? '') : '/images/banners/banner-necklaces.jpg';

  $slides = !empty($catCfg['slides']) ? $catCfg['slides'] : [];
  if (empty($slides)) {
      $slides[] = [
          'badge' => $cb['badge'] ?? 'MIRAKI Collection',
          'title' => $cb['title'] ?? ($currentCategory ? $currentCategory->name : 'Shop All Jewellery'),
          'subtitle' => $cb['subtitle'] ?? ($currentCategory?->description ?: 'Anti-tarnish, waterproof & skin-safe luxury pieces.'),
          'image_url' => !empty($cb['image_url']) ? $cb['image_url'] : $fallbackBannerImg,
      ];
  } else {
      foreach ($slides as $i => $s) {
          if (empty($s['image_url']) && $fallbackBannerImg) {
              $slides[$i]['image_url'] = $fallbackBannerImg;
          }
      }
  }

  $activeB1gx = \App\Services\StorefrontConfig::activeB1gxForCategory($catSlug);
  $ticker = $catCfg['ticker'] ?? [];
  $tickerTexts = [];
  if (!empty($ticker['texts']) && is_array($ticker['texts'])) {
      $tickerTexts = array_values(array_filter(array_map('trim', $ticker['texts'])));
  } elseif (!empty($ticker['text'])) {
      $tickerTexts = [trim((string) $ticker['text'])];
  }
  $showTicker = !empty($ticker['enabled']) && count($tickerTexts) > 0
      && (empty($ticker['onlyWithB1gx']) || $activeB1gx !== null);

  $timer = $catCfg['timer'] ?? [];
  $showTimer = !empty($timer['enabled']);
  $timerStyle = $timer['style'] ?? 'dark_gold';
  $timerHours = max(1, (int) ($timer['hours'] ?? 12));
@endphp

<div class="mx-auto max-w-7xl px-4 py-8 lg:px-6">
  {{-- Category Banner Slider + Flush Attached Moving Marquee Ticker (SS 1 & SS 2) --}}
  <div class="overflow-hidden rounded-3xl shadow-sm">
    @if(!empty($catCfg['showBanner']))
      <div x-data="{ idx: 0, total: {{ count($slides) }}, prev() { this.idx = (this.idx - 1 + this.total) % this.total; }, next() { this.idx = (this.idx + 1) % this.total; } }"
           x-init="if(total > 1) setInterval(() => next(), 5000)"
           class="relative bg-obsidian-900 text-center text-white min-h-[210px] sm:min-h-[260px]">
        @foreach($slides as $si => $slide)
          <div x-show="idx === {{ $si }}" x-transition.opacity.duration.500ms class="relative px-8 py-14 sm:py-16">
            @if(!empty($slide['image_url']))
              <img src="{{ $slide['image_url'] }}" alt="{{ $slide['title'] }}" class="absolute inset-0 h-full w-full object-cover opacity-55" />
              <div class="absolute inset-0 bg-gradient-to-t from-obsidian-950/85 via-obsidian-950/50 to-obsidian-950/60"></div>
            @endif
            <div class="relative z-10">
              @if(!empty($slide['badge']))
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-gold-400">{{ $slide['badge'] }}</p>
              @endif
              <h1 class="mt-1 font-serif text-4xl sm:text-5xl">{{ $slide['title'] ?: ($currentCategory?->name ?? 'Shop All Jewellery') }}</h1>
              @if(!empty($slide['subtitle']))
                <p class="mx-auto mt-2 max-w-2xl text-sm text-ivory-200/85">{{ $slide['subtitle'] }}</p>
              @endif
            </div>
          </div>
        @endforeach
        @if(count($slides) > 1)
          <button type="button" @click="prev()" class="absolute left-3 top-1/2 z-20 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-obsidian-950/60 text-xl text-white hover:bg-obsidian-950">‹</button>
          <button type="button" @click="next()" class="absolute right-3 top-1/2 z-20 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-obsidian-950/60 text-xl text-white hover:bg-obsidian-950">›</button>
        @endif
      </div>
    @endif

    {{-- Moving Marquee Ticker flush on bottom edge of banner (supports multiple texts separated by ○) --}}
    @if($showTicker)
      <div class="w-full overflow-hidden py-2.5" style="background-color: {{ $ticker['bg'] ?? '#E0CEA8' }}; color: {{ $ticker['color'] ?? '#1C1D21' }};">
        <div class="animate-miraki-marquee text-xs font-extrabold uppercase tracking-[0.14em]">
          @for($k = 0; $k < 6; $k++)
            @foreach($tickerTexts as $tText)
              <span class="mx-6 whitespace-nowrap">{{ $tText }}</span>
              <span class="opacity-65">○</span>
            @endforeach
          @endfor
        </div>
      </div>
    @endif
  </div>

  {{-- Active B1GX Pill Notice if ticker disabled --}}
  @if($activeB1gx && !$showTicker)
    <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-center text-xs font-bold text-rose-700">
      🎁 <span class="rounded-full bg-rose-600 px-2 py-0.5 text-[10px] text-white mr-1">{{ $activeB1gx->badge_label }}</span>
      {{ $activeB1gx->title }} — Buy {{ $activeB1gx->buy_qty }} Get {{ $activeB1gx->get_qty }} Free!
    </div>
  @endif

  {{-- Per-Category SALE ENDS IN Timer --}}
  @if($showTimer)
    <div x-data="{ hrs: '11', mins: '59', secs: '59', init() { const k = 'miraki_cat_timer_{{ $catSlug ?? 'all' }}_{{ $timerHours }}'; let end = Number(localStorage.getItem(k)||0); if(!end || end <= Date.now()) { end = Date.now() + {{ $timerHours }} * 3600000; localStorage.setItem(k, String(end)); } const t = () => { let d = Math.max(0, end - Date.now()); if(d <= 0) { end = Date.now() + {{ $timerHours }} * 3600000; localStorage.setItem(k, String(end)); d = end - Date.now(); } this.hrs = String(Math.floor(d/3600000)).padStart(2,'0'); this.mins = String(Math.floor((d%3600000)/60000)).padStart(2,'0'); this.secs = String(Math.floor((d%60000)/1000)).padStart(2,'0'); }; t(); setInterval(t, 1000); } }"
         class="mt-4 flex flex-wrap items-center justify-center gap-4 rounded-2xl px-6 py-4 {{ $timerStyle === 'light_gold' ? 'border border-gold-300 bg-gold-50 text-obsidian-900' : 'border border-gold-500/40 bg-obsidian-950 text-white' }}">
      <div class="text-center sm:text-left">
        <p class="font-serif text-xl font-bold tracking-wide">{{ $timer['title'] ?: 'SALE ENDS IN' }}</p>
        @if(!empty($timer['subtitle']))
          <p class="text-[11px] opacity-75">{{ $timer['subtitle'] }}</p>
        @endif
      </div>
      <div class="flex items-center gap-2 font-mono text-lg font-bold">
        <span class="rounded-lg px-2.5 py-1 {{ $timerStyle === 'light_gold' ? 'bg-white border border-gold-300' : 'bg-white/10 border border-white/15' }}" x-text="hrs + 'h'"></span>
        <span>:</span>
        <span class="rounded-lg px-2.5 py-1 {{ $timerStyle === 'light_gold' ? 'bg-white border border-gold-300' : 'bg-white/10 border border-white/15' }}" x-text="mins + 'm'"></span>
        <span>:</span>
        <span class="rounded-lg px-2.5 py-1 {{ $timerStyle === 'light_gold' ? 'bg-white border border-gold-300' : 'bg-white/10 border border-white/15' }}" x-text="secs + 's'"></span>
      </div>
    </div>
  @endif

  <form method="GET" class="mt-6 flex flex-wrap items-center gap-3 rounded-2xl border border-gold-200 bg-white p-4">
    <input name="search" value="{{ request('search') }}" placeholder="Search designs or SKU..." class="flex-1 min-w-[200px] rounded-full border border-gold-200 bg-ivory-50 px-4 py-2 text-sm focus:outline-none" />
    <select name="sort" class="rounded-full border border-gold-200 bg-ivory-50 px-4 py-2 text-sm">
      <option value="">Sort: Popular</option>
      <option value="price_asc" @selected(request('sort')==='price_asc')>Price: Low to High</option>
      <option value="price_desc" @selected(request('sort')==='price_desc')>Price: High to Low</option>
      <option value="newest" @selected(request('sort')==='newest')>Newest First</option>
    </select>
    <button class="rounded-full bg-obsidian-900 px-6 py-2 text-xs font-bold uppercase tracking-wider text-gold-200">Filter</button>
  </form>

  <p class="mt-5 text-xs text-obsidian-700/75">Showing <strong>{{ $products->total() }}</strong> piece(s)</p>

  <div class="mt-4 grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-4">
    @forelse($products as $p)
      @include('storefront.partials.product-card', ['p' => $p])
    @empty
      <div class="col-span-full rounded-2xl border border-gold-200 bg-white p-12 text-center text-sm">No jewellery pieces found.</div>
    @endforelse
  </div>

  <div class="mt-8">{{ $products->links() }}</div>
</div>
@endsection
