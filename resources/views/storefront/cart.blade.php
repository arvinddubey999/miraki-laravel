@extends('layouts.storefront')
@section('title', 'Shopping Bag | MIRAKI JEWELS')

@section('content')
<div class="mx-auto w-full max-w-6xl overflow-x-hidden px-3 py-8 sm:px-4 sm:py-10 lg:px-6" x-data="cartShare()" x-init="loadSharedCart()">
  <div class="mb-6 flex flex-wrap items-end justify-between gap-2 border-b border-gold-200 pb-4 sm:mb-8">
    <div>
      <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-gold-700">Your Selection</p>
      <h1 class="font-serif text-3xl text-obsidian-900 sm:text-4xl">Shopping Bag</h1>
    </div>
    <a href="{{ route('shop') }}" class="text-xs font-semibold text-gold-700 underline hover:text-obsidian-900">Continue Shopping →</a>
  </div>

  @php $prepaidGift = \App\Services\StorefrontConfig::prepaidGift(); @endphp
  @if(!empty($prepaidGift['active']))
    <div class="mb-5 rounded-xl bg-rose-600 px-4 py-3 text-center text-white shadow-sm">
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

  <div x-show="sharedLoaded" x-cloak class="mb-5 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-xs font-semibold text-emerald-800">
    ✓ Shared cart loaded! Review your items below and proceed to checkout.
  </div>

  <template x-if="cart.length === 0">
    <div class="rounded-3xl border border-gold-200 bg-white p-10 text-center shadow-sm sm:p-14">
      <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-gold-50 text-gold-700">
        <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M6 7h12l1 13H5L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
      </div>
      <h2 class="font-serif text-3xl text-obsidian-900">Your bag is empty</h2>
      <p class="mt-2 text-sm text-obsidian-700/70">Explore our anti-tarnish, skin-safe everyday luxury collection.</p>
      <a href="{{ route('shop') }}" class="mt-6 inline-block rounded-full bg-obsidian-900 px-8 py-3 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Explore Jewellery</a>
    </div>
  </template>

  <template x-if="cart.length > 0">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 lg:gap-8">
      <div class="min-w-0 space-y-4 lg:col-span-2">
        <template x-for="(item, idx) in cart" :key="item.product_id">
          <div class="flex w-full min-w-0 gap-3 rounded-2xl border border-gold-200 bg-white p-3.5 shadow-sm sm:gap-4 sm:p-4">
            <a :href="'/products/' + item.slug" class="h-24 w-20 shrink-0 overflow-hidden rounded-xl bg-ivory-100 sm:h-28 sm:w-24">
              <img :src="item.image" :alt="item.name" class="h-full w-full object-cover" />
            </a>
            <div class="flex min-w-0 flex-1 flex-col justify-between">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <a :href="'/products/' + item.slug" class="line-clamp-2 font-serif text-lg font-semibold leading-snug text-obsidian-900 hover:text-gold-700 sm:text-xl" x-text="item.name"></a>
                  <p class="text-[11px] font-medium text-obsidian-700/60" x-text="item.sku ? 'SKU: ' + item.sku : ''"></p>
                </div>
                <button @click="removeFromCart(idx)" class="shrink-0 text-xs font-semibold text-rose-700 hover:underline">Remove</button>
              </div>
              <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex items-center rounded-full border border-gold-300 bg-ivory-50">
                  <button @click="updateQty(idx, -1)" class="px-3 py-1 text-sm font-bold hover:text-gold-700">−</button>
                  <span class="min-w-[26px] text-center text-xs font-bold" x-text="item.quantity"></span>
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

      <div class="h-fit w-full min-w-0 rounded-3xl border border-gold-300 bg-white p-5 shadow-sm sm:p-6">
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

        <a href="{{ route('checkout') }}" class="mt-5 block w-full rounded-full bg-obsidian-900 py-3.5 text-center text-xs font-bold uppercase tracking-widest text-gold-200 transition hover:bg-gold-600 hover:text-white">
          Proceed to Checkout →
        </a>

        {{-- Share Cart & Copy Cart Link (SS 1) --}}
        <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
          <button type="button" @click="shareCartWhatsApp()" class="flex items-center justify-center gap-1.5 rounded-full bg-[#25D366] px-4 py-2.5 text-[11px] font-bold text-white shadow-sm transition hover:bg-[#1fb85a]">
            <span>Share on WhatsApp</span>
          </button>
          <button type="button" @click="copyCartLink()" class="flex items-center justify-center gap-1.5 rounded-full border border-gold-300 bg-white px-4 py-2.5 text-[11px] font-bold text-obsidian-900 transition hover:bg-gold-50">
            <span x-text="copied ? '✓ Link Copied!' : '🔗 Copy cart link'"></span>
          </button>
        </div>

        <button type="button" @click="clearCart()" class="mt-3 block w-full text-center text-[11px] font-semibold text-obsidian-700/60 hover:text-rose-700 hover:underline">
          Clear cart
        </button>

        <div class="mt-4 flex items-center justify-center gap-4 text-[10px] font-semibold uppercase tracking-wider text-obsidian-700/60">
          <span>🔒 Secure Checkout</span>
          <span>🚚 Pan-India Delivery</span>
        </div>
      </div>
    </div>
  </template>
</div>

<script>
function cartShare() {
  return {
    copied: false,
    sharedLoaded: false,
    buildCartUrl() {
      const encoded = this.cart.map(i => i.product_id + ':' + (i.quantity || 1)).join(',');
      return window.location.origin + '/cart?share_cart=' + encodeURIComponent(encoded);
    },
    async loadSharedCart() {
      const params = new URLSearchParams(window.location.search);
      const raw = params.get('share_cart');
      if (!raw) return;
      try {
        const res = await fetch('/cart/shared-json?items=' + encodeURIComponent(raw));
        const json = await res.json();
        if (json.items && json.items.length) {
          this.cart = json.items;
          localStorage.setItem('miraki_cart', JSON.stringify(this.cart));
          this.sharedLoaded = true;
        }
      } catch (e) {}
    },
    copyCartLink() {
      const url = this.buildCartUrl();
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url);
      } else {
        const el = document.createElement('textarea');
        el.value = url;
        document.body.appendChild(el);
        el.select();
        document.execCommand('copy');
        document.body.removeChild(el);
      }
      this.copied = true;
      this.showToast('Cart link copied! Share with anyone.');
      setTimeout(() => { this.copied = false; }, 2200);
    },
    shareCartWhatsApp() {
      const lines = ['*MIRAKI JEWELS — My Shopping Bag* ✨', ''];
      this.cart.forEach((i, idx) => {
        lines.push((idx + 1) + '. ' + i.name + (i.sku ? ' (' + i.sku + ')' : '') + ' × ' + i.quantity + ' = ₹' + Number(i.price * i.quantity).toLocaleString('en-IN'));
      });
      lines.push('');
      lines.push('*Total: ₹' + Number(this.cartSubtotal).toLocaleString('en-IN') + '*');
      lines.push('Open this exact cart: ' + this.buildCartUrl());
      window.open('https://wa.me/?text=' + encodeURIComponent(lines.join('\n')), '_blank');
    },
    clearCart() {
      if (!confirm('Clear all items from your bag?')) return;
      this.cart = [];
      localStorage.setItem('miraki_cart', '[]');
    }
  }
}
</script>
@endsection
