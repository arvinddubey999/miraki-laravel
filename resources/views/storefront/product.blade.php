@extends('layouts.storefront')
@section('title', $product->name . ' | MIRAKI JEWELS')
@section('content')
@php
  $imgs = $product->images->count() ? $product->images->pluck('url')->toArray() : [$product->primary_image];
  $catSlug = $product->category?->slug;
  $catCfg = \App\Services\StorefrontConfig::forCategory($catSlug);
  $sfLabels = \App\Services\StorefrontConfig::labels();
  $prepaidGift = \App\Services\StorefrontConfig::prepaidGift();
  $storeProfile = \App\Models\SiteSetting::getValue('store_profile', ['phone' => '+91 8169426418', 'email' => 'mirakijewels.india@gmail.com']);
  $socialLinks = \App\Models\SiteSetting::getValue('social_links', ['whatsapp' => '918169426418', 'instagram' => 'https://www.instagram.com/miraqijewels/']);
  $waNumber = preg_replace('/\D/', '', $socialLinks['whatsapp'] ?? '918169426418');
  $discountPct = $product->mrp > $product->selling_price ? round((($product->mrp - $product->selling_price) / $product->mrp) * 100) : 0;

  // Per-category SALE ENDS IN timer (only shown if enabled for this category in Admin > Storefront & Labels > Tab 2)
  $showCatTimer = !empty($catCfg['timer']['enabled']);
  $timerHours = max(1, (int) ($catCfg['timer']['hours'] ?? 12));
  $timerStyle = $catCfg['timer']['style'] ?? 'dark_gold';

  // Per-category Prepaid Free Gift Bonus banner (requires global Active + per-category toggle enabled)
  $showPrepaidBonus = !empty($prepaidGift['active']) && !empty($catCfg['showPrepaidBonusOnPdp']);
@endphp

<div class="mx-auto max-w-7xl px-4 py-8 lg:px-6" x-data="productPage(@js($imgs), @js(['id' => $product->id, 'name' => $product->name, 'slug' => $product->slug, 'price' => (float)$product->selling_price, 'mrp' => (float)$product->mrp, 'image' => $imgs[0]]))" x-init="initRecent()">
  <nav class="mb-5 text-xs text-obsidian-700/65">
    <a href="{{ route('home') }}" class="hover:text-gold-700">Home</a> /
    @if($product->category)
      <a href="{{ route('shop.category', $product->category->slug) }}" class="hover:text-gold-700">{{ $product->category->name }}</a> /
    @endif
    <span class="font-medium text-obsidian-900">{{ $product->name }}</span>
  </nav>

  <div class="grid gap-10 lg:grid-cols-2 lg:items-start">
    {{-- Left Column: Gallery (SS 7 / SS 8) --}}
    <div class="lg:sticky lg:top-24">
      <div class="relative aspect-square overflow-hidden rounded-3xl border border-gold-200 cursor-zoom-in touch-pan-y"
           :class="mainImgLoaded ? 'bg-ivory-100' : 'img-shimmer'"
           @mousemove="onZoom($event)" @mouseenter="zooming = true" @mouseleave="zooming = false"
           @touchstart.passive="touchStartX = $event.changedTouches[0].clientX"
           @touchend.passive="onSwipe($event)"
           @click="if(!showVideo && !didSwipe) lightbox = true">
        @if($product->video_url)
          <video x-show="showVideo" src="{{ $product->video_url }}" controls class="h-full w-full bg-black object-contain" @click.stop></video>
        @endif
        <img x-show="!showVideo"
             :src="imgs[idx]"
             alt="{{ $product->name }}"
             decoding="async"
             x-on:load="mainImgLoaded = true"
             x-on:error="mainImgLoaded = true; if ($event.target.src !== fallbackImg) $event.target.src = fallbackImg"
             :class="mainImgLoaded ? 'opacity-100' : 'opacity-0'"
             class="h-full w-full object-cover transition-all duration-300"
             :style="zooming ? ('transform: scale(2.0); transform-origin: ' + zx + '% ' + zy + '%;') : ''" />

        <button type="button" x-show="!showVideo" @click.stop="lightbox = true" class="absolute right-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-obsidian-950/75 px-3.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-white backdrop-blur-sm hover:bg-obsidian-950">
          ⤢ View Large
        </button>

        <template x-if="imgs.length > 1 && !showVideo">
          <div>
            <button type="button" @click.stop="prev()" class="absolute left-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-xl text-obsidian-900 shadow hover:bg-obsidian-900 hover:text-gold-200">‹</button>
            <button type="button" @click.stop="next()" class="absolute right-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-xl text-obsidian-900 shadow hover:bg-obsidian-900 hover:text-gold-200">›</button>
          </div>
        </template>
      </div>

      @if(count($imgs) > 1 || $product->video_url)
        <div class="mt-3 flex gap-2.5 overflow-x-auto pb-2 no-scrollbar">
          <template x-for="(imgUrl, i) in imgs" :key="i">
            <button type="button" @click="showVideo = false; idx = i" :class="(!showVideo && idx === i) ? 'border-gold-600 ring-2 ring-gold-300' : 'border-gold-200'" class="h-20 w-20 shrink-0 overflow-hidden rounded-xl border-2 transition img-shimmer">
              <img :src="imgUrl" x-on:error="$event.target.src = fallbackImg" loading="lazy" class="h-full w-full object-cover" />
            </button>
          </template>
          @if($product->video_url)
            <button type="button" @click="showVideo = true" :class="showVideo ? 'ring-2 ring-gold-400' : ''" class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl border-2 border-obsidian-900 bg-obsidian-900 text-xs font-bold text-gold-300">▶ Video</button>
          @endif
        </div>
      @endif
    </div>

    {{-- Right Column: Details + SS4 + SS5 --}}
    <div class="space-y-4">
      <div class="flex flex-wrap items-center gap-2 text-[11px]">
        @if($product->category)
          <span class="rounded-full bg-gold-100 px-3 py-0.5 font-bold uppercase tracking-wider text-gold-800">{{ $product->category->name }}</span>
        @endif
        <span class="font-mono text-obsidian-700/65">SKU: {{ $product->sku }}</span>
        <span class="font-bold {{ $product->stock_qty > 0 ? 'text-emerald-700' : 'text-rose-700' }}">• {{ $product->stock_qty > 0 ? 'In Stock' : 'Out of Stock' }}</span>
      </div>

      <h1 class="font-serif text-4xl font-semibold leading-tight text-obsidian-900 sm:text-[42px]">{{ $product->name }}</h1>

      <div>
        <div class="flex flex-wrap items-baseline gap-3">
          <span class="text-3xl font-bold text-rose-800">{{ \App\Services\StorefrontConfig::formatPrice((float) $product->selling_price, $sfLabels['priceFormat'] ?? null) }}</span>
          @if($product->mrp > $product->selling_price)
            <span class="text-lg text-obsidian-700/45 line-through">{{ \App\Services\StorefrontConfig::formatPrice((float) $product->mrp, $sfLabels['priceFormat'] ?? null) }}</span>
            <span class="rounded-full bg-emerald-100 px-3 py-0.5 text-xs font-bold text-emerald-800">Save {{ $discountPct }}%</span>
          @endif
        </div>
        <p class="mt-0.5 text-[11px] text-obsidian-700/60">(Incl. of all taxes)</p>
      </div>

      {{-- Qty + Add to Cart + Wishlist --}}
      <div class="flex items-center gap-2.5 pt-2">
        <div class="flex h-12 items-center rounded-full border border-gold-300 bg-white px-2">
          <button type="button" @click="qty = Math.max(1, qty - 1)" class="px-3 text-lg font-bold hover:text-gold-700">−</button>
          <span class="min-w-[24px] text-center text-sm font-bold" x-text="qty"></span>
          <button type="button" @click="qty++" class="px-3 text-lg font-bold hover:text-gold-700">+</button>
        </div>
        <button type="button" @click="addToCart({ product_id: {{ $product->id }}, name: @js($product->name), slug: @js($product->slug), sku: @js($product->sku), price: {{ $product->selling_price }}, mrp: {{ $product->mrp }}, image: @js($imgs[0]), quantity: qty })" class="flex h-12 flex-1 items-center justify-center gap-2 rounded-full bg-obsidian-950 text-xs font-bold uppercase tracking-[0.16em] text-white transition hover:bg-gold-600">
          🛍 Add to Cart
        </button>
        <button type="button" @click="toggleWishlist({{ $product->id }}, @js($product->name))" aria-label="Save to wishlist" class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full border border-gold-300 bg-white text-lg text-obsidian-900 transition hover:border-rose-400 hover:text-rose-600">
          <span x-text="wishlist.includes({{ $product->id }}) ? '♥' : '♡'"></span>
        </button>
      </div>

      <a href="{{ route('checkout') }}" @click="addToCart({ product_id: {{ $product->id }}, name: @js($product->name), slug: @js($product->slug), sku: @js($product->sku), price: {{ $product->selling_price }}, mrp: {{ $product->mrp }}, image: @js($imgs[0]), quantity: qty })" class="block w-full rounded-full border border-obsidian-900 bg-white py-3 text-center text-xs font-bold uppercase tracking-[0.18em] text-obsidian-900 transition hover:bg-obsidian-950 hover:text-gold-200">
        Buy It Now
      </a>

      {{-- Share Product & Copy Direct URL (for Family/Friends & Instagram Shop Now Ads) --}}
      <div class="flex flex-wrap items-center gap-2 pt-0.5">
        <a href="https://wa.me/?text={{ urlencode($product->name . ' — ₹' . number_format($product->selling_price, 0) . ' at MIRAKI JEWELS ✨ ' . url('/products/' . $product->slug)) }}"
           target="_blank"
           class="flex flex-1 min-w-[140px] items-center justify-center gap-1.5 rounded-full bg-[#25D366] px-4 py-2 text-[11px] font-bold text-white shadow-sm transition hover:bg-[#1fb85a]">
          <span>Share on WhatsApp</span>
        </a>
        <button type="button"
                @click="copyProductUrl(@js(url('/products/' . $product->slug)))"
                class="flex flex-1 min-w-[130px] items-center justify-center gap-1.5 rounded-full border border-gold-300 bg-white px-4 py-2 text-[11px] font-bold text-obsidian-900 transition hover:bg-gold-50">
          <span x-text="copiedUrl ? '✓ Link Copied!' : '🔗 Copy Product Link'"></span>
        </button>
        <button type="button"
                x-show="typeof navigator !== 'undefined' && navigator.share"
                @click="nativeShare(@js($product->name), @js('Check out ' . $product->name . ' at MIRAKI JEWELS!'), @js(url('/products/' . $product->slug)))"
                class="flex items-center justify-center rounded-full border border-gold-300 bg-white px-3.5 py-2 text-[11px] font-bold text-obsidian-900 transition hover:bg-gold-50"
                title="Share">
          ↗
        </button>
      </div>

      {{-- SS 4: SALE ENDS IN Timer (ONLY when enabled for this product's category) --}}
      @if($showCatTimer)
        <div x-data="rollingCountdown({{ $timerHours }})"
             class="rounded-2xl p-6 text-center shadow-md {{ $timerStyle === 'light_gold' ? 'border border-gold-300 bg-gold-50 text-obsidian-900' : 'border border-gold-500/40 bg-obsidian-950 text-white' }}">
          <span class="inline-flex items-center gap-1.5 rounded-full border {{ $timerStyle === 'light_gold' ? 'border-gold-400 bg-white text-gold-800' : 'border-gold-400/40 bg-white/5 text-gold-300' }} px-3 py-0.5 text-[10px] font-bold uppercase tracking-[0.2em]">
            ⏱ Sale
          </span>
          <h3 class="mt-3 font-serif text-3xl font-semibold tracking-wide">{{ $catCfg['timer']['title'] ?: 'SALE ENDS IN' }}</h3>
          <p class="mt-1 text-xs {{ $timerStyle === 'light_gold' ? 'text-obsidian-700/75' : 'text-ivory-200/75' }}">{{ $catCfg['timer']['subtitle'] ?: 'Exclusive deals — grab yours before the timer runs out' }}</p>
          <div class="mt-4 flex items-center justify-center gap-3">
            <div class="min-w-[64px] rounded-xl border {{ $timerStyle === 'light_gold' ? 'border-gold-300 bg-white' : 'border-white/15 bg-white/5' }} px-3 py-2.5">
              <p class="font-mono text-2xl font-bold leading-none" x-text="hrs">11</p>
              <p class="mt-1 text-[9px] font-bold uppercase tracking-widest opacity-70">HRS</p>
            </div>
            <span class="text-xl font-bold opacity-60">:</span>
            <div class="min-w-[64px] rounded-xl border {{ $timerStyle === 'light_gold' ? 'border-gold-300 bg-white' : 'border-white/15 bg-white/5' }} px-3 py-2.5">
              <p class="font-mono text-2xl font-bold leading-none" x-text="mins">59</p>
              <p class="mt-1 text-[9px] font-bold uppercase tracking-widest opacity-70">MIN</p>
            </div>
            <span class="text-xl font-bold opacity-60">:</span>
            <div class="min-w-[64px] rounded-xl border {{ $timerStyle === 'light_gold' ? 'border-gold-300 bg-white' : 'border-white/15 bg-white/5' }} px-3 py-2.5">
              <p class="font-mono text-2xl font-bold leading-none" x-text="secs">28</p>
              <p class="mt-1 text-[9px] font-bold uppercase tracking-widest opacity-70">SEC</p>
            </div>
          </div>
        </div>
      @endif

      {{-- SS 4: MIRAKI JEWELS BONUS Banner (ONLY when enabled for this product's category AND global Prepaid Offer is active) --}}
      @if($showPrepaidBonus)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gold-500/40 bg-gradient-to-r from-obsidian-950 via-[#3B2E1E] to-obsidian-950 px-5 py-4 text-white shadow">
          <div>
            <p class="text-[9px] font-bold uppercase tracking-[0.22em] text-gold-300">Miraki Jewels Bonus</p>
            <p class="mt-0.5 text-xs font-extrabold uppercase tracking-wide">🎁 {{ $prepaidGift['bannerText'] }}</p>
          </div>
          <span class="rounded-full bg-gold-300 px-3.5 py-1 text-[10px] font-extrabold uppercase tracking-wider text-obsidian-950">Worth ₹{{ $prepaidGift['giftWorth'] }}</span>
        </div>
      @endif

      {{-- SS 4: Why Choose MIRAKI JEWELS? --}}
      <div class="rounded-2xl border border-gold-200 bg-white p-5 space-y-3 shadow-sm">
        <h3 class="font-serif text-xl italic font-semibold text-obsidian-900">Why Choose MIRAKI JEWELS?</h3>
        <div class="rounded-xl border border-ivory-200 bg-ivory-50/70 px-4 py-3 text-xs leading-relaxed text-obsidian-800">
          <span class="mr-1 rounded-full bg-gold-100 px-2 py-0.5 font-bold text-gold-800">98%</span>
          of customers who wear MIRAKI JEWELS daily report lasting shine &amp; zero dullness.
        </div>
        <div class="grid grid-cols-3 gap-2.5 text-center">
          <div class="rounded-xl border border-ivory-200 bg-white px-2 py-3">
            <p class="text-sm text-gold-700">✦</p>
            <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-obsidian-900">Anti-Tarnish</p>
          </div>
          <div class="rounded-xl border border-ivory-200 bg-white px-2 py-3">
            <p class="text-sm text-gold-700">🛡</p>
            <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-obsidian-900">Skin Safe</p>
          </div>
          <div class="rounded-xl border border-ivory-200 bg-white px-2 py-3">
            <p class="text-sm text-gold-700">🚚</p>
            <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-obsidian-900">Free Shipping</p>
          </div>
        </div>
      </div>

      {{-- SS 5: Check Delivery Availability --}}
      <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
        <p class="mb-2.5 flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.16em] text-obsidian-900">📍 Check Delivery Availability</p>
        <div class="flex gap-2">
          <input type="text" maxlength="6" x-model="pincode" @keydown.enter.prevent="checkPin()" placeholder="Enter 6-digit pincode (e.g. 400001)" class="flex-1 rounded-full border border-gold-200 bg-ivory-50 px-4 py-2 text-xs focus:border-gold-500 focus:outline-none" />
          <button type="button" @click="checkPin()" class="rounded-full border border-gold-400 bg-white px-5 py-2 text-xs font-bold text-obsidian-900 transition hover:bg-obsidian-950 hover:text-gold-200">Check</button>
        </div>
        <p x-show="pinMsg" x-text="pinMsg" class="mt-2 text-xs font-semibold" :class="pinOk ? 'text-emerald-700' : 'text-rose-700'"></p>
      </div>

      {{-- SS 5: Accordions (About / Shipping & Returns / Cancellation Policy) --}}
      <div class="overflow-hidden rounded-2xl border border-gold-200 bg-white divide-y divide-ivory-200 shadow-sm" x-data="{ open: 'about' }">
        {{-- About the Product --}}
        <div>
          <button type="button" @click="open = open === 'about' ? '' : 'about'" class="flex w-full items-center justify-between px-5 py-4 text-left text-xs font-bold uppercase tracking-[0.14em] text-obsidian-900">
            <span class="flex items-center gap-2">📦 About the Product</span>
            <span x-text="open === 'about' ? '⌃' : '⌄'" class="text-base text-gold-700"></span>
          </button>
          <div x-show="open === 'about'" class="px-5 pb-5 text-xs leading-relaxed text-obsidian-800 space-y-3">
            <ul class="list-disc pl-5 space-y-1">
              <li><strong>Category:</strong> {{ $product->category?->name ?? 'Jewellery' }}</li>
              <li><strong>Material / Finish:</strong> {{ $product->material_text ?: 'Anti-tarnish stainless steel, 18K gold plated' }}</li>
              <li><strong>Tone / Purity:</strong> {{ $product->purity ?: '18K Gold' }}</li>
              <li><strong>SKU:</strong> <span class="font-mono">{{ $product->sku }}</span></li>
            </ul>
            <div class="whitespace-pre-line">{{ $product->description ?: $product->short_desc }}</div>
          </div>
        </div>

        {{-- Shipping & Returns --}}
        <div>
          <button type="button" @click="open = open === 'shipping' ? '' : 'shipping'" class="flex w-full items-center justify-between px-5 py-4 text-left text-xs font-bold uppercase tracking-[0.14em] text-obsidian-900">
            <span class="flex items-center gap-2">🚚 Shipping &amp; Returns</span>
            <span x-text="open === 'shipping' ? '⌃' : '⌄'" class="text-base text-gold-700"></span>
          </button>
          <div x-show="open === 'shipping'" x-cloak class="px-5 pb-5 text-xs leading-relaxed text-obsidian-800 space-y-2.5">
            <ul class="list-disc pl-5 space-y-1">
              <li><strong>Free Shipping</strong> on all orders across India.</li>
              <li><strong>Cash on Delivery (COD)</strong> available across serviceable pincodes.</li>
              <li><strong>Dispatch:</strong> Orders ship within 24–48 business hours of confirmation.</li>
              <li><strong>Delivery Timeline:</strong> 4–7 business days (depends on location).</li>
              <li><strong>Returns:</strong> Accepted within <strong>7 days</strong> of delivery. A reverse shipping fee of <strong>₹80</strong> applies per order.</li>
              <li><strong>Exchanges:</strong> Available within <strong>7 days</strong> of delivery (₹80 reverse logistics fee).</li>
              <li><strong>Missing / Damaged Product:</strong> Must be reported within <strong>24 hours</strong> of delivery for replacement.</li>
              <li><strong>Refund Mode:</strong> All returns are processed as <strong>MIRAKI JEWELS Store Credit</strong> (lifetime validity). No direct bank refunds.</li>
            </ul>
            <p class="pt-1">For return/exchange requests, WhatsApp us at <a href="https://wa.me/{{ $waNumber }}" target="_blank" class="font-bold text-emerald-700 underline">{{ $storeProfile['phone'] ?? '+91 8169426418' }}</a> or email <a href="mailto:{{ $storeProfile['email'] ?? 'mirakijewels.india@gmail.com' }}" class="font-bold underline">{{ $storeProfile['email'] ?? 'mirakijewels.india@gmail.com' }}</a> with your Order ID. <a href="{{ route('policy', 'returns') }}" class="font-bold underline">Read full policy</a></p>
          </div>
        </div>

        {{-- Cancellation Policy --}}
        <div>
          <button type="button" @click="open = open === 'cancel' ? '' : 'cancel'" class="flex w-full items-center justify-between px-5 py-4 text-left text-xs font-bold uppercase tracking-[0.14em] text-obsidian-900">
            <span class="flex items-center gap-2">ⓘ What is your cancellation policy?</span>
            <span x-text="open === 'cancel' ? '⌃' : '⌄'" class="text-base text-gold-700"></span>
          </button>
          <div x-show="open === 'cancel'" x-cloak class="px-5 pb-5 text-xs leading-relaxed text-obsidian-800 space-y-2">
            <p>Changed your mind? No worries.</p>
            <p>You can cancel your order anytime <strong>before it is shipped</strong> by contacting us on <a href="https://wa.me/{{ $waNumber }}" target="_blank" class="font-bold text-emerald-700 underline">WhatsApp ({{ $storeProfile['phone'] ?? '+91 8169426418' }})</a> @if(!empty($socialLinks['instagram'])) or <a href="{{ $socialLinks['instagram'] }}" target="_blank" class="font-bold text-amber-800 underline">Instagram</a>@endif.</p>
            <p>Once dispatched, we won't be able to cancel the order as it is already on its way.</p>
            <p>For prepaid orders cancelled before dispatch, we provide a <strong>Gift Card / Store Credit</strong> (no bank refunds).</p>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Fullscreen Lightbox --}}
  <div x-show="lightbox" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4" @click.self="lightbox = false">
    <button @click="lightbox = false" class="absolute right-5 top-5 rounded-full bg-white/15 px-3.5 py-2 text-lg text-white hover:bg-white/30">✕</button>
    <button x-show="imgs.length > 1" @click="prev()" class="absolute left-4 top-1/2 -translate-y-1/2 rounded-full bg-white/15 px-4 py-2 text-3xl text-white hover:bg-white/30">‹</button>
    <img :src="imgs[idx]" class="max-h-[90vh] max-w-[92vw] rounded-2xl object-contain shadow-2xl" />
    <button x-show="imgs.length > 1" @click="next()" class="absolute right-4 top-1/2 -translate-y-1/2 rounded-full bg-white/15 px-4 py-2 text-3xl text-white hover:bg-white/30">›</button>
    <p class="absolute bottom-5 left-1/2 -translate-x-1/2 text-xs font-semibold text-gold-200" x-text="(idx + 1) + ' / ' + imgs.length"></p>
  </div>

  {{-- SS 6: Customer Photos & Reviews --}}
  <section class="mt-16 border-t border-gold-200 pt-10">
    <div class="grid gap-8 lg:grid-cols-3">
      <div class="lg:col-span-2 space-y-4">
        <div>
          <h2 class="font-serif text-3xl font-semibold text-obsidian-900">📷 Customer Photos &amp; Reviews ({{ $product->reviews->count() }})</h2>
          <p class="text-xs text-obsidian-700/65">Verified buyer photographs and honest feedback.</p>
        </div>

        <div class="flex gap-2.5 overflow-x-auto pb-1 no-scrollbar">
          @foreach(array_slice($imgs, 0, 4) as $thumb)
            <img src="{{ $thumb }}" x-on:error="$event.target.src = fallbackImg" loading="lazy" class="h-20 w-20 shrink-0 rounded-xl border border-gold-200 object-cover bg-ivory-100" />
          @endforeach
        </div>

        <div class="space-y-3">
          @forelse($product->reviews as $r)
            <div class="rounded-2xl border border-gold-200 bg-white p-4">
              <p class="text-sm text-amber-500">{{ str_repeat('★', $r->rating) }}</p>
              <p class="mt-1 text-sm font-bold">{{ $r->title ?: 'Verified Buyer' }}</p>
              <p class="mt-1 text-xs text-obsidian-700/80">{{ $r->comment }}</p>
              <p class="mt-2 text-[10px] font-semibold uppercase text-gold-700">— {{ $r->author_name }}</p>
            </div>
          @empty
            <div class="rounded-2xl border border-ivory-200 bg-white px-5 py-4 text-xs text-obsidian-700/65">
              No reviews yet. Be the first to share your experience with this piece!
            </div>
          @endforelse
        </div>
      </div>

      <form method="POST" action="{{ route('product.review', $product) }}" class="h-fit rounded-2xl border border-gold-200 bg-gold-50/40 p-5 space-y-3">
        @csrf
        <h3 class="font-serif text-2xl font-semibold text-obsidian-900">Write a Review</h3>
        <input name="author_name" required placeholder="Your Name" class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2 text-xs" />
        <select name="rating" class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2 text-xs font-medium">
          <option value="5">5 Star Rating</option>
          <option value="4">4 Star Rating</option>
          <option value="3">3 Star Rating</option>
          <option value="2">2 Star Rating</option>
          <option value="1">1 Star Rating</option>
        </select>
        <input name="title" placeholder="Headline" class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2 text-xs" />
        <textarea name="comment" required rows="3" placeholder="Share your experience with this jewellery..." class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2 text-xs"></textarea>
        <button class="w-full rounded-full bg-obsidian-950 py-2.5 text-[11px] font-bold uppercase tracking-widest text-white hover:bg-gold-600">Submit Review</button>
      </form>
    </div>
  </section>

  {{-- SS 6: Pairs Beautifully With (Related) Carousel --}}
  @if($related->count())
    <section class="mt-16" x-data="{ slide(dir) { $refs.relTrack.scrollBy({ left: dir * 320, behavior: 'smooth' }); } }">
      <h2 class="font-serif text-3xl font-semibold text-obsidian-900">Pairs Beautifully With (Related)</h2>
      <div class="relative mt-6">
        <button type="button" @click="slide(-1)" aria-label="Previous" class="absolute -left-2 top-1/2 z-20 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-ivory-200 bg-white text-2xl text-obsidian-900 shadow-lg hover:bg-obsidian-900 hover:text-gold-200 sm:flex lg:-left-4">‹</button>
        <div x-ref="relTrack" class="no-scrollbar flex gap-5 overflow-x-auto pb-2 snap-x snap-mandatory scroll-smooth">
          @foreach($related as $p)
            <div class="w-[62%] shrink-0 snap-start sm:w-[32%] lg:w-[23.5%]">
              @include('storefront.partials.product-card', ['p' => $p])
            </div>
          @endforeach
        </div>
        <button type="button" @click="slide(1)" aria-label="Next" class="absolute -right-2 top-1/2 z-20 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-ivory-200 bg-white text-2xl text-obsidian-900 shadow-lg hover:bg-obsidian-900 hover:text-gold-200 sm:flex lg:-right-4">›</button>
      </div>
    </section>
  @endif

  {{-- SS 6: Recently Viewed Pieces Carousel --}}
  <section x-show="recent.length > 0" x-cloak class="mt-16 border-t border-gold-200 pt-10" x-data="{ slide(dir) { $refs.recTrack.scrollBy({ left: dir * 320, behavior: 'smooth' }); } }">
    <h2 class="font-serif text-3xl font-semibold text-obsidian-900">Recently Viewed Pieces</h2>
    <div class="relative mt-6">
      <button type="button" @click="slide(-1)" aria-label="Previous" class="absolute -left-2 top-1/2 z-20 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-ivory-200 bg-white text-2xl text-obsidian-900 shadow-lg hover:bg-obsidian-900 hover:text-gold-200 sm:flex lg:-left-4">‹</button>
      <div x-ref="recTrack" class="no-scrollbar flex gap-5 overflow-x-auto pb-2 snap-x snap-mandatory scroll-smooth">
        <template x-for="rp in recent" :key="rp.id">
          <a :href="'/products/' + rp.slug" class="w-[62%] shrink-0 snap-start overflow-hidden rounded-2xl border border-ivory-200 bg-white transition hover:border-gold-400 hover:shadow-lg sm:w-[32%] lg:w-[23.5%]">
            <img :src="rp.image" :alt="rp.name" x-on:error="$event.target.src = fallbackImg" loading="lazy" class="aspect-square w-full object-cover bg-ivory-100" />
            <div class="p-3.5">
              <p class="line-clamp-2 font-serif text-base font-medium leading-snug" x-text="rp.name"></p>
              <p class="mt-1.5 text-sm font-bold text-rose-800" x-text="'Rs. ' + Number(rp.price).toLocaleString('en-IN', { minimumFractionDigits: 2 })"></p>
            </div>
          </a>
        </template>
      </div>
      <button type="button" @click="slide(1)" aria-label="Next" class="absolute -right-2 top-1/2 z-20 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-ivory-200 bg-white text-2xl text-obsidian-900 shadow-lg hover:bg-obsidian-900 hover:text-gold-200 sm:flex lg:-right-4">›</button>
    </div>
  </section>
</div>

<script>
function productPage(imgs, current) {
  return {
    imgs, idx: 0, qty: 1, showVideo: false, lightbox: false,
    zooming: false, zx: 50, zy: 50, recent: [],
    mainImgLoaded: false,
    fallbackImg: 'data:image/svg+xml;utf8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400"><rect width="400" height="400" fill="#F7F3EC"/><circle cx="200" cy="182" r="46" fill="none" stroke="#C0A97C" stroke-width="2.5"/><text x="200" y="192" text-anchor="middle" font-family="Georgia,serif" font-size="38" fill="#8A6F42">M</text><text x="200" y="256" text-anchor="middle" font-family="Arial,sans-serif" font-size="13" letter-spacing="4" fill="#8A6F42">MIRAKI JEWELS</text></svg>'),
    touchStartX: 0, didSwipe: false, copiedUrl: false,
    pincode: '', pinMsg: '', pinOk: true,
    copyProductUrl(url) {
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(() => {
          this.copiedUrl = true;
          this.showToast('Product link copied!');
          setTimeout(() => { this.copiedUrl = false; }, 2200);
        });
      } else {
        const el = document.createElement('textarea');
        el.value = url;
        document.body.appendChild(el);
        el.select();
        document.execCommand('copy');
        document.body.removeChild(el);
        this.copiedUrl = true;
        this.showToast('Product link copied!');
        setTimeout(() => { this.copiedUrl = false; }, 2200);
      }
    },
    nativeShare(title, text, url) {
      if (navigator.share) navigator.share({ title, text, url }).catch(() => {});
    },
    prev() { this.idx = (this.idx - 1 + this.imgs.length) % this.imgs.length; },
    next() { this.idx = (this.idx + 1) % this.imgs.length; },
    onSwipe(e) {
      if (this.showVideo || this.imgs.length <= 1) return;
      const dx = e.changedTouches[0].clientX - this.touchStartX;
      if (Math.abs(dx) > 40) {
        this.didSwipe = true;
        dx < 0 ? this.next() : this.prev();
        setTimeout(() => { this.didSwipe = false; }, 120);
      }
    },
    onZoom(e) {
      if (this.showVideo) return;
      const r = e.currentTarget.getBoundingClientRect();
      this.zx = Math.max(0, Math.min(100, ((e.clientX - r.left) / r.width) * 100));
      this.zy = Math.max(0, Math.min(100, ((e.clientY - r.top) / r.height) * 100));
    },
    async checkPin() {
      const pin = (this.pincode || '').replace(/\D/g, '');
      if (pin.length !== 6) {
        this.pinOk = false;
        this.pinMsg = 'Please enter a valid 6-digit pincode.';
        return;
      }
      this.pinMsg = 'Checking...';
      try {
        const res = await fetch('/shipping/pincode/' + pin);
        const data = await res.json();
        this.pinOk = data.serviceable !== false;
        this.pinMsg = data.message || (this.pinOk ? 'Delivery available at ' + pin + ' (4–7 business days)' : 'Sorry, not serviceable.');
      } catch (e) {
        this.pinOk = true;
        this.pinMsg = 'Free delivery available at ' + pin + ' (4–7 business days).';
      }
    },
    initRecent() {
      try {
        let list = JSON.parse(localStorage.getItem('miraki_recent') || '[]');
        this.recent = list.filter(x => x.id !== current.id).slice(0, 8);
        list = [current, ...list.filter(x => x.id !== current.id)].slice(0, 10);
        localStorage.setItem('miraki_recent', JSON.stringify(list));
      } catch (e) {}
    }
  }
}
function rollingCountdown(hours) {
  return {
    hrs: '11', mins: '59', secs: '59',
    init() {
      const key = 'miraki_sale_end_' + hours;
      let end = Number(localStorage.getItem(key) || 0);
      if (!end || end <= Date.now()) {
        end = Date.now() + hours * 3600 * 1000;
        localStorage.setItem(key, String(end));
      }
      const tick = () => {
        let diff = Math.max(0, end - Date.now());
        if (diff <= 0) {
          end = Date.now() + hours * 3600 * 1000;
          localStorage.setItem(key, String(end));
          diff = end - Date.now();
        }
        this.hrs = String(Math.floor(diff / 3600000)).padStart(2, '0');
        this.mins = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
        this.secs = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
      };
      tick();
      setInterval(tick, 1000);
    }
  }
}
</script>
@endsection
