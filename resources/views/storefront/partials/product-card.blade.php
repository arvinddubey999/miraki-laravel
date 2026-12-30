@php
  $imgs = $p->images ?? collect();
  $img1 = $p->primary_image;
  $img2 = $imgs->count() > 1 ? $imgs[1]->url : null;
@endphp
<div class="group flex flex-col overflow-hidden rounded-2xl border border-ivory-200 bg-white transition hover:-translate-y-1 hover:border-gold-400 hover:shadow-xl">
  <a href="{{ route('product.show', $p->slug) }}" class="relative block aspect-square overflow-hidden bg-ivory-100">
    <img src="{{ $img1 }}" alt="{{ $p->name }}" class="h-full w-full object-cover transition duration-500 {{ $img2 ? 'group-hover:opacity-0' : 'group-hover:scale-105' }}" />
    @if($img2)
      <img src="{{ $img2 }}" alt="{{ $p->name }}" class="absolute inset-0 h-full w-full object-cover opacity-0 transition duration-500 group-hover:opacity-100" />
    @endif
    <button type="button" @click.prevent="toggleWishlist({{ $p->id }}, @js($p->name))" class="absolute right-3 top-3 flex h-8 w-8 items-center justify-center rounded-full bg-white/90 text-obsidian-900 shadow hover:text-rose-600">
      <span x-text="wishlist.includes({{ $p->id }}) ? '♥' : '♡'" class="text-sm"></span>
    </button>
  </a>
  <div class="flex flex-1 flex-col p-3.5">
    <a href="{{ route('product.show', $p->slug) }}" class="line-clamp-2 font-serif text-lg font-medium leading-snug text-obsidian-900 hover:text-gold-700">{{ $p->name }}</a>
    <div class="mt-auto flex items-center justify-between pt-3">
      <div class="flex items-baseline gap-1.5">
        <span class="text-base font-bold text-rose-800">₹{{ number_format($p->selling_price, 0) }}</span>
        @if($p->mrp > $p->selling_price)
          <span class="text-xs text-obsidian-700/50 line-through">₹{{ number_format($p->mrp, 0) }}</span>
        @endif
      </div>
      <button type="button" @click="addToCart({ product_id: {{ $p->id }}, name: @js($p->name), slug: @js($p->slug), sku: @js($p->sku), price: {{ $p->selling_price }}, mrp: {{ $p->mrp }}, image: @js($img1) })" class="flex h-9 w-9 items-center justify-center rounded-full border border-gold-300 bg-ivory-50 text-obsidian-900 hover:bg-obsidian-900 hover:text-gold-200" title="Add to Bag">
        🛍
      </button>
    </div>
  </div>
</div>
