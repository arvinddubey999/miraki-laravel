@extends('layouts.storefront')
@section('content')

{{-- 1. Hero Slider --}}
<section x-data="{ idx: 0, total: {{ max(1, $banners->count()) }} }" x-init="if(total > 1) setInterval(() => idx = (idx + 1) % total, 5500)" class="relative h-[460px] w-full overflow-hidden bg-obsidian-950 sm:h-[540px]">
  @foreach($banners as $i => $b)
    <div x-show="idx === {{ $i }}" x-transition.opacity.duration.700ms class="absolute inset-0">
      <img src="{{ $b->image_url }}" alt="{{ $b->title }}" class="absolute inset-0 h-full w-full object-cover opacity-85" />
      <div class="absolute inset-0 bg-gradient-to-r from-obsidian-950/90 via-obsidian-950/55 to-transparent"></div>
      <div class="relative z-10 mx-auto flex h-full max-w-7xl flex-col justify-center px-6 lg:px-10">
        @if($b->badge_text)
          <p class="mb-3 inline-flex w-fit rounded-full border border-gold-400/50 bg-gold-500/15 px-4 py-1 text-[11px] font-bold uppercase tracking-[0.22em] text-gold-300">{{ $b->badge_text }}</p>
        @endif
        <h1 class="max-w-xl font-serif text-4xl font-semibold leading-tight text-white sm:text-6xl">{{ $b->title }}</h1>
        @if($b->subtitle)
          <p class="mt-3 max-w-lg text-sm text-ivory-200/85 sm:text-base">{{ $b->subtitle }}</p>
        @endif
        <div class="mt-7 flex flex-wrap gap-3">
          <a href="{{ $b->cta_href ?: '/shop' }}" class="rounded-full bg-gold-500 px-8 py-3 text-xs font-bold uppercase tracking-[0.16em] text-obsidian-950 transition hover:bg-gold-300">{{ $b->cta_label ?: 'Shop Now' }} →</a>
          <a href="{{ route('shop') }}" class="rounded-full border border-gold-300/60 px-8 py-3 text-xs font-bold uppercase tracking-[0.16em] text-gold-100 hover:bg-white/10">Explore All</a>
        </div>
      </div>
    </div>
  @endforeach
  @if($banners->count() > 1)
    <div class="absolute bottom-6 left-1/2 z-20 flex -translate-x-1/2 gap-2">
      @foreach($banners as $i => $b)
        <button @click="idx = {{ $i }}" :class="idx === {{ $i }} ? 'w-8 bg-gold-400' : 'w-2 bg-white/40'" class="h-2 rounded-full transition-all"></button>
      @endforeach
    </div>
  @endif
</section>

{{-- 2. Anti-Tarnish Trust Pillars (3 Clean Balanced Pillars — No 7-Day Easy Exchange) --}}
<section class="border-b border-gold-200/70 bg-white">
  <div class="mx-auto grid max-w-6xl grid-cols-1 gap-6 px-4 py-7 sm:grid-cols-3 lg:px-6">
    <div class="flex items-center gap-3.5">
      <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-gold-300 bg-gold-50 text-gold-700 font-bold">✦</div>
      <div><h3 class="text-xs font-bold uppercase tracking-[0.12em]">Anti-Tarnish Finish</h3><p class="text-xs text-obsidian-700/70">Waterproof &amp; long-lasting shine</p></div>
    </div>
    <div class="flex items-center gap-3.5">
      <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-gold-300 bg-gold-50 text-gold-700 font-bold">🛡</div>
      <div><h3 class="text-xs font-bold uppercase tracking-[0.12em]">Skin Safe Jewellery</h3><p class="text-xs text-obsidian-700/70">Hypoallergenic &amp; everyday friendly</p></div>
    </div>
    <div class="flex items-center gap-3.5">
      <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-gold-300 bg-gold-50 text-gold-700 font-bold">🚚</div>
      <div><h3 class="text-xs font-bold uppercase tracking-[0.12em]">Free Pan-India Delivery</h3><p class="text-xs text-obsidian-700/70">Carefully packed, safe doorstep shipping</p></div>
    </div>
  </div>
</section>

{{-- 3. Dynamic Shop by Category (Exact Header sort_order + Distinct Category Circle Images!) --}}
<section class="mx-auto max-w-7xl px-4 py-16 lg:px-6">
  <div class="text-center">
    <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-gold-700">Curated Vault</p>
    <h2 class="mt-1.5 font-serif text-4xl font-medium sm:text-5xl">Shop by Category</h2>
    <div class="luxury-divider mx-auto mt-4 w-32"></div>
  </div>

  <div class="mt-10 grid grid-cols-2 gap-6 sm:grid-cols-3 {{ $categories->count() <= 5 ? 'lg:grid-cols-5 max-w-5xl mx-auto' : 'lg:grid-cols-7' }}">
    @foreach($categories as $cat)
      <a href="{{ route('shop.category', $cat->slug) }}" class="group flex flex-col items-center text-center">
        <div class="aspect-square w-full overflow-hidden rounded-full border-2 border-gold-200 p-1.5 transition group-hover:border-gold-500 group-hover:shadow-lg">
          <img src="{{ $cat->display_image }}" alt="{{ $cat->name }}" class="h-full w-full rounded-full object-cover transition duration-500 group-hover:scale-110" />
        </div>
        <span class="mt-3 text-xs font-semibold uppercase tracking-[0.12em] group-hover:text-gold-700">{{ $cat->name }}</span>
      </a>
    @endforeach
  </div>
</section>

{{-- 4. Featured Collection Row --}}
<section class="border-y border-gold-200/70 bg-ivory-100 py-16">
  <div class="mx-auto max-w-7xl px-4 lg:px-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-gold-700">Signature Anti-Tarnish Edit</p>
        <h2 class="mt-1 font-serif text-4xl font-medium sm:text-5xl">Featured Jewellery</h2>
      </div>
      <a href="{{ route('shop') }}" class="rounded-full border border-obsidian-900 px-6 py-2.5 text-xs font-bold uppercase tracking-widest hover:bg-obsidian-900 hover:text-gold-200">View All →</a>
    </div>

    <div class="mt-8 grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-4">
      @foreach($showcase->take(8) as $p)
        @include('storefront.partials.product-card', ['p' => $p])
      @endforeach
    </div>
  </div>
</section>

@php
  $saleTimer = \App\Models\SiteSetting::getValue('sale_timer', ['enabled' => false, 'label' => 'SALE ENDS IN', 'ends_at' => '']);
@endphp

@if(!empty($saleTimer['enabled']) && !empty($saleTimer['ends_at']))
  <div class="bg-obsidian-900 border-b border-gold-500/30 py-2.5 text-center text-xs font-bold text-gold-200"
       x-data="{ text: '', expired: false, init() { const t = () => { const d = new Date(@js($saleTimer['ends_at'])).getTime() - Date.now(); if (isNaN(d) || d <= 0) { this.expired = true; return; } const dd = Math.floor(d/86400000), h = Math.floor((d%86400000)/3600000), m = Math.floor((d%3600000)/60000), s = Math.floor((d%60000)/1000); this.text = (dd>0?dd+'d ':'') + String(h).padStart(2,'0')+'h : '+String(m).padStart(2,'0')+'m : '+String(s).padStart(2,'0')+'s'; }; t(); setInterval(t, 1000); } }"
       x-show="!expired">
    <span class="uppercase tracking-[0.2em] text-gold-400">{{ $saleTimer['label'] ?? 'SALE ENDS IN' }}</span>
    <span class="ml-3 rounded-full border border-gold-400/40 bg-obsidian-950 px-3 py-0.5 font-mono text-white" x-text="text"></span>
  </div>
@endif

@if($bestSellers->count())
<section class="mx-auto max-w-7xl px-4 py-16 lg:px-6" x-data="{ slide(dir) { $refs.bsTrack.scrollBy({ left: dir * 320, behavior: 'smooth' }); } }">
  <div class="relative text-center">
    <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-gold-700">Most Loved</p>
    <h2 class="mt-1 font-serif text-4xl font-medium sm:text-5xl">Best Sellers</h2>
    <div class="luxury-divider mx-auto mt-4 w-32"></div>
    @if($bestSellers->count() > 4)
      <div class="mt-4 flex justify-center gap-2 sm:absolute sm:right-0 sm:top-1/2 sm:mt-0 sm:-translate-y-1/2">
        <button type="button" @click="slide(-1)" aria-label="Previous" class="flex h-10 w-10 items-center justify-center rounded-full border border-gold-400 bg-white text-xl hover:bg-obsidian-900 hover:text-gold-200">‹</button>
        <button type="button" @click="slide(1)" aria-label="Next" class="flex h-10 w-10 items-center justify-center rounded-full border border-gold-400 bg-white text-xl hover:bg-obsidian-900 hover:text-gold-200">›</button>
      </div>
    @endif
  </div>
  <div x-ref="bsTrack" class="mt-10 flex gap-5 overflow-x-auto pb-4 snap-x snap-mandatory scroll-smooth" style="scrollbar-width: thin;">
    @foreach($bestSellers as $p)
      <div class="w-[46%] shrink-0 snap-start sm:w-[31%] lg:w-[23.5%]">
        @include('storefront.partials.product-card', ['p' => $p])
      </div>
    @endforeach
  </div>
</section>
@endif

@if($newArrivals->count())
<section class="border-t border-gold-200/70 bg-ivory-100 py-16" x-data="{ slide(dir) { $refs.naTrack.scrollBy({ left: dir * 320, behavior: 'smooth' }); } }">
  <div class="mx-auto max-w-7xl px-4 lg:px-6">
    <div class="relative text-center">
      <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-gold-700">Fresh Drops</p>
      <h2 class="mt-1 font-serif text-4xl font-medium sm:text-5xl">New Arrivals</h2>
      <div class="luxury-divider mx-auto mt-4 w-32"></div>
      @if($newArrivals->count() > 4)
        <div class="mt-4 flex justify-center gap-2 sm:absolute sm:right-0 sm:top-1/2 sm:mt-0 sm:-translate-y-1/2">
          <button type="button" @click="slide(-1)" aria-label="Previous" class="flex h-10 w-10 items-center justify-center rounded-full border border-gold-400 bg-white text-xl hover:bg-obsidian-900 hover:text-gold-200">‹</button>
          <button type="button" @click="slide(1)" aria-label="Next" class="flex h-10 w-10 items-center justify-center rounded-full border border-gold-400 bg-white text-xl hover:bg-obsidian-900 hover:text-gold-200">›</button>
        </div>
      @endif
    </div>
    <div x-ref="naTrack" class="mt-10 flex gap-5 overflow-x-auto pb-4 snap-x snap-mandatory scroll-smooth" style="scrollbar-width: thin;">
      @foreach($newArrivals as $p)
        <div class="w-[46%] shrink-0 snap-start sm:w-[31%] lg:w-[23.5%]">
          @include('storefront.partials.product-card', ['p' => $p])
        </div>
      @endforeach
    </div>
  </div>
</section>
@endif

@endsection
