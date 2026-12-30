@extends('layouts.storefront')
@section('title', $product->name . ' | MIRAKI JEWELS')
@section('content')
@php
  $imgs = $product->images->count() ? $product->images->pluck('url')->toArray() : [$product->primary_image];
  $saleTimer = \App\Models\SiteSetting::getValue('sale_timer', ['enabled' => false, 'label' => 'SALE ENDS IN', 'ends_at' => '']);
@endphp
<div class="mx-auto max-w-7xl px-4 py-10 lg:px-6" x-data="productGallery(@js($imgs), @js(['id' => $product->id, 'name' => $product->name, 'slug' => $product->slug, 'price' => (float)$product->selling_price, 'mrp' => (float)$product->mrp, 'image' => $imgs[0]]))" x-init="initRecent()">
  <nav class="mb-6 text-xs text-obsidian-700/70">
    <a href="{{ route('home') }}" class="hover:text-gold-700">Home</a> /
    <a href="{{ route('shop.category', $product->category->slug) }}" class="hover:text-gold-700">{{ $product->category->name }}</a> /
    <span class="font-medium text-obsidian-900">{{ $product->name }}</span>
  </nav>

  <div class="grid gap-10 lg:grid-cols-2">
    {{-- Gallery with Cursor Hover Zoom + Fullscreen Lightbox + Prev/Next Arrows --}}
    <div>
      <div class="relative aspect-square overflow-hidden rounded-3xl border border-gold-200 bg-ivory-100 cursor-zoom-in"
           @mousemove="onZoom($event)" @mouseenter="zooming = true" @mouseleave="zooming = false"
           @click="if(!showVideo) lightbox = true">
        @if($product->video_url)
          <video x-show="showVideo" src="{{ $product->video_url }}" controls class="h-full w-full bg-black object-contain" @click.stop></video>
        @endif
        <img x-show="!showVideo" :src="imgs[idx]" alt="{{ $product->name }}"
             class="h-full w-full object-cover transition-transform duration-150"
             :style="zooming ? ('transform: scale(2.1); transform-origin: ' + zx + '% ' + zy + '%;') : ''" />

        <span x-show="!showVideo" class="pointer-events-none absolute bottom-3 right-3 rounded-full bg-obsidian-950/65 px-3 py-1 text-[10px] font-semibold uppercase tracking-wider text-gold-200 backdrop-blur-sm">🔍 Hover to Zoom • Click Fullscreen</span>

        <template x-if="imgs.length > 1 && !showVideo">
          <div>
            <button type="button" @click.stop="prev()" class="absolute left-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-obsidian-900 shadow hover:bg-obsidian-900 hover:text-gold-200">‹</button>
            <button type="button" @click.stop="next()" class="absolute right-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-obsidian-900 shadow hover:bg-obsidian-900 hover:text-gold-200">›</button>
          </div>
        </template>
      </div>

      <div class="mt-3 flex gap-2.5 overflow-x-auto pb-2">
        <template x-for="(imgUrl, i) in imgs" :key="i">
          <button type="button" @click="showVideo = false; idx = i" :class="(!showVideo && idx === i) ? 'border-gold-600 ring-2 ring-gold-300' : 'border-gold-200'" class="h-20 w-20 shrink-0 overflow-hidden rounded-xl border-2 transition">
            <img :src="imgUrl" class="h-full w-full object-cover" />
          </button>
        </template>
        @if($product->video_url)
          <button type="button" @click="showVideo = true" :class="showVideo ? 'ring-2 ring-gold-400' : ''" class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl border-2 border-obsidian-900 bg-obsidian-900 text-xs font-bold text-gold-300">▶ Video</button>
        @endif
      </div>
    </div>

    {{-- Details --}}
    <div class="space-y-5">
      <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-gold-700">{{ $product->category->name }} • SKU: {{ $product->sku }}</p>
      <h1 class="font-serif text-4xl font-semibold leading-tight">{{ $product->name }}</h1>

      <div class="flex items-baseline gap-3">
        <span class="text-3xl font-bold text-rose-800">₹{{ number_format($product->selling_price, 0) }}</span>
        @if($product->mrp > $product->selling_price)
          <span class="text-lg text-obsidian-700/50 line-through">₹{{ number_format($product->mrp, 0) }}</span>
          <span class="rounded-full bg-emerald-100 px-3 py-0.5 text-xs font-bold text-emerald-800">SAVE {{ round($product->discount_percent) }}%</span>
        @endif
      </div>

      @if(!empty($saleTimer['enabled']) && !empty($saleTimer['ends_at']))
        <div class="inline-flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-xs font-bold text-rose-800"
             x-data="countdown(@js($saleTimer['ends_at']))" x-show="!expired">
          <span class="uppercase tracking-wider">{{ $saleTimer['label'] ?? 'SALE ENDS IN' }}:</span>
          <span class="font-mono text-sm" x-text="text"></span>
        </div>
      @endif

      <p class="text-sm leading-relaxed text-obsidian-700/85">{{ $product->short_desc }}</p>

      @if($product->tags)
        <div class="flex flex-wrap gap-2">
          @foreach($product->tags as $tag)
            <span class="rounded-full border border-gold-300 bg-gold-50 px-3 py-1 text-[11px] font-semibold text-gold-800">{{ $tag }}</span>
          @endforeach
        </div>
      @endif

      <div class="flex items-center gap-3 pt-2">
        <div class="flex items-center rounded-full border border-gold-300 bg-white">
          <button @click="qty = Math.max(1, qty - 1)" class="px-4 py-2 font-bold">-</button>
          <span class="px-3 text-sm font-bold" x-text="qty"></span>
          <button @click="qty++" class="px-4 py-2 font-bold">+</button>
        </div>
        <button @click="addToCart({ product_id: {{ $product->id }}, name: @js($product->name), slug: @js($product->slug), sku: @js($product->sku), price: {{ $product->selling_price }}, mrp: {{ $product->mrp }}, image: @js($imgs[0]), quantity: qty })" class="flex-1 rounded-full bg-obsidian-900 py-3.5 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">
          Add to Bag
        </button>
      </div>
      <a href="{{ route('checkout') }}" @click="addToCart({ product_id: {{ $product->id }}, name: @js($product->name), slug: @js($product->slug), sku: @js($product->sku), price: {{ $product->selling_price }}, mrp: {{ $product->mrp }}, image: @js($imgs[0]), quantity: qty })" class="block w-full rounded-full bg-gold-500 py-3.5 text-center text-xs font-bold uppercase tracking-widest text-obsidian-950 hover:bg-gold-400">
        Buy It Now
      </a>

      <div class="rounded-2xl border border-gold-200 bg-white p-5 text-xs space-y-2">
        <p><strong>Finish / Material:</strong> {{ $product->material_text ?: 'Anti-tarnish stainless steel, 18K gold plated' }}</p>
        <p><strong>Purity:</strong> {{ $product->purity ?: 'K18' }}</p>
        <p><strong>Availability:</strong> {{ $product->stock_qty > 0 ? 'In Stock — Ready to Dispatch' : 'Currently Out of Stock' }}</p>
        <p><strong>Shipping:</strong> Free Pan-India Delivery (Delhivery One)</p>
      </div>

      {{-- Full Product Description Card --}}
      <div class="rounded-2xl border border-gold-200 bg-ivory-50 p-5">
        <h2 class="font-serif text-2xl font-semibold text-obsidian-900 mb-2">Product Description</h2>
        <div class="text-sm leading-relaxed text-obsidian-800 whitespace-pre-line">{{ $product->description ?: $product->short_desc }}</div>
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

  {{-- Customer Reviews --}}
  <section class="mt-16 border-t border-gold-200 pt-10">
    <h2 class="font-serif text-3xl font-semibold">Customer Reviews ({{ $product->reviews->count() }})</h2>
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
      <div class="space-y-4">
        @forelse($product->reviews as $r)
          <div class="rounded-2xl border border-gold-200 bg-white p-4">
            <p class="text-sm text-amber-500">{{ str_repeat('★', $r->rating) }}</p>
            <p class="mt-1 text-sm font-bold">{{ $r->title ?: 'Verified Buyer' }}</p>
            <p class="mt-1 text-xs text-obsidian-700/80">{{ $r->comment }}</p>
            <p class="mt-2 text-[10px] font-semibold uppercase text-gold-700">— {{ $r->author_name }}</p>
          </div>
        @empty
          <p class="text-sm text-obsidian-700/65">Be the first to review this piece!</p>
        @endforelse
      </div>
      <form method="POST" action="{{ route('product.review', $product) }}" class="rounded-2xl border border-gold-200 bg-white p-5 space-y-3">
        @csrf
        <h3 class="font-serif text-2xl font-semibold">Write a Review</h3>
        <input name="author_name" required placeholder="Your Name" class="w-full rounded-xl border border-gold-200 bg-ivory-50 px-3.5 py-2 text-sm" />
        <select name="rating" class="w-full rounded-xl border border-gold-200 bg-ivory-50 px-3.5 py-2 text-sm">
          <option value="5">5 Stars — Loved It!</option>
          <option value="4">4 Stars — Great Quality</option>
          <option value="3">3 Stars — Good</option>
          <option value="2">2 Stars</option>
          <option value="1">1 Star</option>
        </select>
        <input name="title" placeholder="Headline (optional)" class="w-full rounded-xl border border-gold-200 bg-ivory-50 px-3.5 py-2 text-sm" />
        <textarea name="comment" required rows="3" placeholder="Share your experience..." class="w-full rounded-xl border border-gold-200 bg-ivory-50 px-3.5 py-2 text-sm"></textarea>
        <button class="rounded-full bg-obsidian-900 px-6 py-2.5 text-xs font-bold uppercase tracking-widest text-gold-200">Submit Review</button>
      </form>
    </div>
  </section>

  @if($related->count())
    <section class="mt-16">
      <h2 class="font-serif text-3xl font-semibold">You May Also Love</h2>
      <div class="mt-6 grid grid-cols-2 gap-5 sm:grid-cols-4">
        @foreach($related as $p)
          @include('storefront.partials.product-card', ['p' => $p])
        @endforeach
      </div>
    </section>
  @endif

  {{-- Recently Viewed Products --}}
  <section x-show="recent.length > 0" x-cloak class="mt-16 border-t border-gold-200 pt-10">
    <h2 class="font-serif text-3xl font-semibold">Recently Viewed</h2>
    <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
      <template x-for="rp in recent" :key="rp.id">
        <a :href="'/products/' + rp.slug" class="overflow-hidden rounded-2xl border border-gold-200 bg-white transition hover:shadow-lg">
          <img :src="rp.image" :alt="rp.name" class="aspect-square w-full object-cover" />
          <div class="p-3">
            <p class="line-clamp-1 font-serif text-base font-medium" x-text="rp.name"></p>
            <p class="text-sm font-bold text-rose-800" x-text="'₹' + Number(rp.price).toLocaleString('en-IN')"></p>
          </div>
        </a>
      </template>
    </div>
  </section>
</div>

<script>
function productGallery(imgs, current) {
  return {
    imgs, idx: 0, qty: 1, showVideo: false, lightbox: false,
    zooming: false, zx: 50, zy: 50, recent: [],
    prev() { this.idx = (this.idx - 1 + this.imgs.length) % this.imgs.length; },
    next() { this.idx = (this.idx + 1) % this.imgs.length; },
    onZoom(e) {
      if (this.showVideo) return;
      const r = e.currentTarget.getBoundingClientRect();
      this.zx = Math.max(0, Math.min(100, ((e.clientX - r.left) / r.width) * 100));
      this.zy = Math.max(0, Math.min(100, ((e.clientY - r.top) / r.height) * 100));
    },
    initRecent() {
      try {
        let list = JSON.parse(localStorage.getItem('miraki_recent') || '[]');
        this.recent = list.filter(x => x.id !== current.id).slice(0, 4);
        list = [current, ...list.filter(x => x.id !== current.id)].slice(0, 10);
        localStorage.setItem('miraki_recent', JSON.stringify(list));
      } catch (e) {}
    }
  }
}
function countdown(endsAt) {
  return {
    text: '', expired: false,
    init() {
      const tick = () => {
        const diff = new Date(endsAt).getTime() - Date.now();
        if (isNaN(diff) || diff <= 0) { this.expired = true; return; }
        const d = Math.floor(diff / 86400000);
        const h = Math.floor((diff % 86400000) / 3600000);
        const m = Math.floor((diff % 3600000) / 60000);
        const s = Math.floor((diff % 60000) / 1000);
        this.text = (d > 0 ? d + 'd ' : '') + String(h).padStart(2,'0') + 'h : ' + String(m).padStart(2,'0') + 'm : ' + String(s).padStart(2,'0') + 's';
      };
      tick(); setInterval(tick, 1000);
    }
  }
}
</script>
@endsection
