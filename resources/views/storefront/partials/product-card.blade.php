@php
  $imgs = ($p->images ?? collect())->pluck('url')->filter()->values()->toArray();
  if (empty($imgs)) { $imgs = [$p->primary_image]; }
  $discount = $p->mrp > $p->selling_price ? round((($p->mrp - $p->selling_price) / $p->mrp) * 100) : 0;
@endphp
<div class="group flex flex-col overflow-hidden rounded-2xl border border-ivory-200 bg-white transition duration-300 hover:-translate-y-1 hover:border-gold-400 hover:shadow-xl"
     x-data="{ imgs: @js($imgs), idx: 0, onMove(e) { if (this.imgs.length <= 1) return; const r = e.currentTarget.getBoundingClientRect(); const p = Math.max(0, Math.min(0.999, (e.clientX - r.left) / r.width)); this.idx = Math.floor(p * this.imgs.length); } }"
     @mouseleave="idx = 0">
  <a href="{{ route('product.show', $p->slug) }}" @mousemove="onMove($event)" class="relative block aspect-square overflow-hidden bg-ivory-100">
    <img :src="imgs[idx]" alt="{{ $p->name }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" />

    @if($discount > 0)
      <span class="absolute left-2.5 top-2.5 rounded bg-rose-800 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">SAVE {{ $discount }}%</span>
    @endif

    <button type="button" @click.prevent.stop="toggleWishlist({{ $p->id }}, @js($p->name))" aria-label="Wishlist" class="absolute right-2.5 top-2.5 flex h-8 w-8 items-center justify-center rounded-full bg-white/95 text-obsidian-900 shadow-sm transition hover:scale-110 hover:text-rose-600">
      <span x-text="wishlist.includes({{ $p->id }}) ? '♥' : '♡'" class="text-sm leading-none"></span>
    </button>

    @if(count($imgs) > 1)
      <div class="absolute bottom-2 left-1/2 flex -translate-x-1/2 gap-1 rounded-full bg-obsidian-950/35 px-2 py-1 opacity-0 backdrop-blur-sm transition group-hover:opacity-100">
        <template x-for="(_, i) in imgs" :key="i">
          <span :class="idx === i ? 'w-3.5 bg-gold-300' : 'w-1.5 bg-white/60'" class="h-1.5 rounded-full transition-all"></span>
        </template>
      </div>
    @endif
  </a>

  <div class="flex flex-1 flex-col p-3.5">
    <a href="{{ route('product.show', $p->slug) }}" class="line-clamp-2 font-serif text-lg font-medium leading-snug text-obsidian-900 transition hover:text-gold-700">{{ $p->name }}</a>
    <div class="mt-auto flex items-center justify-between pt-3">
      <div class="flex items-baseline gap-1.5">
        <span class="text-base font-bold text-rose-800">₹{{ number_format($p->selling_price, 0) }}</span>
        @if($p->mrp > $p->selling_price)
          <span class="text-xs text-obsidian-700/50 line-through">₹{{ number_format($p->mrp, 0) }}</span>
        @endif
      </div>
      <button type="button" @click="addToCart({ product_id: {{ $p->id }}, name: @js($p->name), slug: @js($p->slug), sku: @js($p->sku), price: {{ $p->selling_price }}, mrp: {{ $p->mrp }}, image: @js($imgs[0]) })" class="flex h-9 w-9 items-center justify-center rounded-full border border-gold-300 bg-ivory-50 text-obsidian-900 transition hover:bg-obsidian-900 hover:text-gold-200" title="Add to Bag" aria-label="Add to Bag">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M6 7h12l1 13H5L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
      </button>
    </div>
  </div>
</div>
