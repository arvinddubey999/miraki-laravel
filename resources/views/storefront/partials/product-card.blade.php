@php
  $imgs = ($p->images ?? collect())->pluck('url')->filter()->values()->toArray();
  if (empty($imgs)) { $imgs = [$p->primary_image]; }
  $discount = $p->mrp > $p->selling_price ? round((($p->mrp - $p->selling_price) / $p->mrp) * 100) : 0;
  $sfLabels = \App\Services\StorefrontConfig::labels();
  $cornerBadges = \App\Services\StorefrontConfig::resolveBadges($p->category?->slug);
  $leftBadge = $cornerBadges['left'];
  $rightBadge = $cornerBadges['right'];
  $reviewCount = ($p->reviews ?? collect())->count();
  $avgRating = $reviewCount > 0 ? round($p->reviews->avg('rating'), 1) : 0;
  $showRating = empty($sfLabels['showRatingsOnlyIfReviewed']) || $reviewCount > 0;
  $purityLabel = $sfLabels['metalPillText'] ?: trim(($p->purity ? $p->purity . ' Gold' : '18K Gold'));
  $fallbackImg = 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400"><rect width="400" height="400" fill="#F7F3EC"/><circle cx="200" cy="182" r="46" fill="none" stroke="#C0A97C" stroke-width="2.5"/><text x="200" y="192" text-anchor="middle" font-family="Georgia,serif" font-size="38" fill="#8A6F42">M</text><text x="200" y="256" text-anchor="middle" font-family="Arial,sans-serif" font-size="13" letter-spacing="4" fill="#8A6F42">MIRAKI JEWELS</text></svg>');
@endphp
<div class="group flex flex-col overflow-hidden rounded-2xl border border-ivory-200 bg-white transition duration-300 hover:-translate-y-1 hover:border-gold-400 hover:shadow-xl"
     x-data="{ imgs: @js($imgs), idx: 0, loaded: false, fallback: @js($fallbackImg), onMove(e) { if (this.imgs.length <= 1) return; const r = e.currentTarget.getBoundingClientRect(); const pct = Math.max(0, Math.min(0.999, (e.clientX - r.left) / r.width)); const next = Math.floor(pct * this.imgs.length); if (next !== this.idx) { this.idx = next; } } }"
     @mouseleave="idx = 0">

  {{-- Admin-controlled Top Left & Right Corner Strip Badges (SS 11 / SS 12) --}}
  @if($leftBadge || $rightBadge)
    <div class="flex w-full text-[9px] font-extrabold uppercase tracking-wider leading-tight">
      @if($leftBadge)
        <div class="flex-1 truncate px-2 py-1 text-center" style="background-color: {{ $leftBadge['bg'] ?? '#DC2626' }}; color: {{ $leftBadge['color'] ?? '#FFFFFF' }};">{{ $leftBadge['text'] }}</div>
      @endif
      @if($rightBadge)
        <div class="flex-1 truncate px-2 py-1 text-center" style="background-color: {{ $rightBadge['bg'] ?? '#16A34A' }}; color: {{ $rightBadge['color'] ?? '#FFFFFF' }};">{{ $rightBadge['text'] }}</div>
      @endif
    </div>
  @endif

  <a href="{{ route('product.show', $p->slug) }}" @mousemove="onMove($event)" class="product-sheen relative block aspect-square overflow-hidden" :class="loaded ? 'bg-ivory-100' : 'img-shimmer'">
    <img :src="imgs[idx]"
         alt="{{ $p->name }}"
         loading="lazy"
         decoding="async"
         x-on:load="loaded = true"
         x-on:error="loaded = true; if ($event.target.src !== fallback) $event.target.src = fallback"
         :class="loaded ? 'opacity-100' : 'opacity-0'"
         class="h-full w-full object-cover transition duration-500 group-hover:scale-105" />

    {{-- Optional Default Card Labels (controlled in Admin > Storefront & Labels Tab 1) --}}
    <div class="absolute left-2.5 top-2.5 flex flex-col items-start gap-1">
      @if(!empty($sfLabels['showBestseller']) && ($p->is_best_seller || !empty($sfLabels['bestsellerText'])))
        <span class="rounded bg-obsidian-950 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-white">{{ $sfLabels['bestsellerText'] ?: 'BESTSELLER' }}</span>
      @endif
      @if(!empty($sfLabels['showDiscount']) && ($discount > 0 || !empty($sfLabels['discountText'])))
        <span class="rounded bg-white/95 px-2 py-0.5 text-[9px] font-bold text-obsidian-900 shadow-sm">{{ $sfLabels['discountText'] ?: ($discount . '% Off') }}</span>
      @endif
    </div>

    <button type="button" @click.prevent.stop="toggleWishlist({{ $p->id }}, @js($p->name))" aria-label="Wishlist" class="absolute right-2.5 top-2.5 flex h-8 w-8 items-center justify-center rounded-full bg-white/95 text-obsidian-900 shadow-sm transition hover:scale-110 hover:text-rose-600">
      <span x-text="wishlist.includes({{ $p->id }}) ? '♥' : '♡'" class="text-sm leading-none"></span>
    </button>

    @if(!empty($sfLabels['showMetalPill']))
      <span class="absolute bottom-2.5 left-2.5 rounded-full bg-white/95 px-2.5 py-0.5 text-[9px] font-bold text-obsidian-900 shadow-sm">{{ $purityLabel }}</span>
    @endif

    @if(count($imgs) > 1)
      <div class="absolute bottom-2 left-1/2 flex -translate-x-1/2 gap-1 rounded-full bg-obsidian-950/35 px-2 py-1 opacity-0 backdrop-blur-sm transition group-hover:opacity-100">
        <template x-for="(_, i) in imgs" :key="i">
          <span :class="idx === i ? 'w-3.5 bg-gold-300' : 'w-1.5 bg-white/60'" class="h-1.5 rounded-full transition-all"></span>
        </template>
      </div>
    @endif
  </a>

  <div class="flex flex-1 flex-col p-3.5">
    <a href="{{ route('product.show', $p->slug) }}" class="line-clamp-2 font-serif text-[17px] font-medium leading-snug text-obsidian-900 transition hover:text-gold-700">{{ $p->name }}</a>
    @if($showRating && $reviewCount > 0)
      <p class="mt-1 text-[10px] text-amber-500">{{ str_repeat('★', max(1, (int) round($avgRating))) }} <span class="text-obsidian-700/60">({{ $reviewCount }})</span></p>
    @endif
    <div class="mt-auto flex items-center justify-between pt-2.5">
      <div class="flex flex-wrap items-baseline gap-1.5">
        <span class="text-sm font-bold text-rose-800">{{ \App\Services\StorefrontConfig::formatPrice((float) $p->selling_price, $sfLabels['priceFormat'] ?? null) }}</span>
        @if($p->mrp > $p->selling_price)
          <span class="text-[11px] text-obsidian-700/45 line-through">{{ \App\Services\StorefrontConfig::formatPrice((float) $p->mrp, $sfLabels['priceFormat'] ?? null) }}</span>
        @endif
      </div>
      <button type="button" @click="addToCart({ product_id: {{ $p->id }}, name: @js($p->name), slug: @js($p->slug), sku: @js($p->sku), price: {{ $p->selling_price }}, mrp: {{ $p->mrp }}, image: @js($imgs[0]) })" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-gold-300 bg-ivory-50 text-obsidian-900 transition hover:bg-obsidian-900 hover:text-gold-200" title="Add to Bag" aria-label="Add to Bag">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M6 7h12l1 13H5L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
      </button>
    </div>
  </div>
</div>
