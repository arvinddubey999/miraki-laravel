@extends('layouts.storefront')
@section('title', 'Shopping Bag | MIRAKI JEWELS')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10 lg:px-6">
  <div class="mb-8 border-b border-gold-200 pb-4 flex items-end justify-between">
    <div>
      <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-gold-700">Your Selection</p>
      <h1 class="font-serif text-4xl text-obsidian-900">Shopping Bag</h1>
    </div>
    <a href="{{ route('shop') }}" class="text-xs font-semibold text-gold-700 underline hover:text-obsidian-900">Continue Shopping →</a>
  </div>

  @php $prepaidGift = \App\Services\StorefrontConfig::prepaidGift(); @endphp
  @if(!empty($prepaidGift['active']))
    <div class="mb-5 rounded-xl bg-rose-600 px-5 py-3 text-center text-white shadow-sm">
      <p class="text-xs font-extrabold uppercase tracking-wide">🎁 {{ $prepaidGift['bannerText'] }}</p>
      <p class="text-[11px] text-white/90">{{ $prepaidGift['giftName'] }} (Worth ₹{{ $prepaidGift['giftWorth'] }})@if(($prepaidGift['extraDiscount'] ?? 0) > 0) + ₹{{ $prepaidGift['extraDiscount'] }} Extra Off on Prepaid Orders @endif</p>
    </div>
  @endif

  @if($activeOffers->count())
    <div class="mb-6 flex flex-wrap gap-2">
      @foreach($activeOffers as $offer)
        <span class="rounded-full border border-emerald-300 bg-emerald-50 px-3.5 py-1 text-xs font-semibold text-emerald-800">
          🎁 {{ $offer->badge_label }}: {{ $offer->title }}
        </span>
      @endforeach
    </div>
  @endif

  <template x-if="cart.length === 0">
    <div class="rounded-3xl border border-gold-200 bg-white p-14 text-center shadow-sm">
      <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-gold-50 text-gold-700">
        <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M6 7h12l1 13H5L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
      </div>
      <h2 class="font-serif text-3xl text-obsidian-900">Your bag is empty</h2>
      <p class="mt-2 text-sm text-obsidian-700/70">Explore our anti-tarnish, skin-safe everyday luxury collection.</p>
      <a href="{{ route('shop') }}" class="mt-6 inline-block rounded-full bg-obsidian-900 px-8 py-3 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Explore Jewellery</a>
    </div>
  </template>

  <template x-if="cart.length > 0">
    <div class="grid gap-8 lg:grid-cols-3">
      <div class="lg:col-span-2 space-y-4">
        <template x-for="(item, idx) in cart" :key="item.product_id">
          <div class="flex gap-4 rounded-2xl border border-gold-200 bg-white p-4 shadow-sm">
            <a :href="'/products/' + item.slug" class="h-28 w-24 shrink-0 overflow-hidden rounded-xl bg-ivory-100">
              <img :src="item.image" :alt="item.name" class="h-full w-full object-cover" />
            </a>
            <div class="flex flex-1 flex-col justify-between">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <a :href="'/products/' + item.slug" class="font-serif text-xl font-semibold text-obsidian-900 hover:text-gold-700" x-text="item.name"></a>
                  <p class="text-[11px] font-medium text-obsidian-700/60" x-text="item.sku ? 'SKU: ' + item.sku : ''"></p>
                </div>
                <button @click="removeFromCart(idx)" class="text-xs font-semibold text-rose-700 hover:underline">Remove</button>
              </div>
              <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex items-center rounded-full border border-gold-300 bg-ivory-50">
                  <button @click="updateQty(idx, -1)" class="px-3 py-1 text-sm font-bold hover:text-gold-700">−</button>
                  <span class="min-w-[28px] text-center text-xs font-bold" x-text="item.quantity"></span>
                  <button @click="updateQty(idx, 1)" class="px-3 py-1 text-sm font-bold hover:text-gold-700">+</button>
                </div>
                <div class="text-right">
                  <p class="text-sm font-bold text-obsidian-900" x-text="'₹' + Number(item.price * item.quantity).toLocaleString('en-IN')"></p>
                  <p x-show="item.mrp > item.price" class="text-[11px] text-obsidian-700/50 line-through" x-text="'₹' + Number(item.mrp * item.quantity).toLocaleString('en-IN')"></p>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>

      <div class="h-fit rounded-3xl border border-gold-300 bg-white p-6 shadow-sm">
        <h2 class="font-serif text-2xl text-obsidian-900">Order Summary</h2>
        <div class="mt-4 space-y-3 border-b border-ivory-200 pb-4 text-sm">
          <div class="flex justify-between">
            <span class="text-obsidian-700/80">Items (<span x-text="cartCount"></span>)</span>
            <span class="font-semibold" x-text="'₹' + Number(cartSubtotal).toLocaleString('en-IN')"></span>
          </div>
          <div class="flex justify-between">
            <span class="text-obsidian-700/80">Shipping</span>
            <span class="font-semibold text-emerald-700">FREE</span>
          </div>
        </div>
        <div class="mt-4 flex items-center justify-between">
          <span class="font-serif text-xl font-bold">Total</span>
          <span class="text-xl font-bold text-obsidian-900" x-text="'₹' + Number(cartSubtotal).toLocaleString('en-IN')"></span>
        </div>
        <p class="mt-1 text-[11px] text-obsidian-700/60">Inclusive of applicable taxes</p>
        <a href="{{ route('checkout') }}" class="mt-6 block w-full rounded-full bg-obsidian-900 py-3.5 text-center text-xs font-bold uppercase tracking-widest text-gold-200 transition hover:bg-gold-600 hover:text-white">
          Proceed to Checkout →
        </a>
        <div class="mt-4 flex items-center justify-center gap-4 text-[10px] font-semibold uppercase tracking-wider text-obsidian-700/60">
          <span>🔒 Secure Checkout</span>
          <span>🚚 Pan-India Delivery</span>
        </div>
      </div>
    </div>
  </template>
</div>
@endsection
