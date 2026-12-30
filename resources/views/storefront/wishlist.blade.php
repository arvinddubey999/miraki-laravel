@extends('layouts.storefront')
@section('title', 'My Wishlist | MIRAKI JEWELS')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10 lg:px-6" x-data="wishlistPage()" x-init="load()">
  <div class="mb-8 border-b border-gold-200 pb-4 flex items-end justify-between">
    <div>
      <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-gold-700">Saved Pieces</p>
      <h1 class="font-serif text-4xl text-obsidian-900">My Wishlist</h1>
    </div>
    <a href="{{ route('shop') }}" class="text-xs font-semibold text-gold-700 underline">Continue Shopping →</a>
  </div>

  <div x-show="loading" class="py-12 text-center text-sm text-obsidian-700/60">Loading your saved pieces...</div>

  <template x-if="!loading && items.length === 0">
    <div class="rounded-3xl border border-gold-200 bg-white p-14 text-center shadow-sm">
      <h2 class="font-serif text-3xl text-obsidian-900">Your wishlist is empty</h2>
      <p class="mt-2 text-sm text-obsidian-700/70">Tap the heart icon on any jewellery piece to save it for later.</p>
      <a href="{{ route('shop') }}" class="mt-6 inline-block rounded-full bg-obsidian-900 px-8 py-3 text-xs font-bold uppercase tracking-widest text-gold-200">Browse Collections</a>
    </div>
  </template>

  <div x-show="!loading && items.length > 0" class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
    <template x-for="p in items" :key="p.id">
      <div class="group overflow-hidden rounded-2xl border border-gold-200 bg-white shadow-sm">
        <a :href="'/products/' + p.slug" class="relative block aspect-[4/5] overflow-hidden bg-ivory-100">
          <img :src="p.image" :alt="p.name" class="h-full w-full object-cover transition group-hover:scale-105" />
          <span x-show="p.discount > 0" x-text="'-' + p.discount + '%'" class="absolute left-2 top-2 rounded bg-rose-800 px-2 py-0.5 text-[10px] font-bold text-white"></span>
        </a>
        <div class="p-3">
          <a :href="'/products/' + p.slug" class="line-clamp-2 text-xs font-semibold text-obsidian-900 hover:text-gold-700" x-text="p.name"></a>
          <div class="mt-1.5 flex items-baseline gap-2">
            <span class="text-sm font-bold text-obsidian-900" x-text="'₹' + Number(p.price).toLocaleString('en-IN')"></span>
            <span x-show="p.mrp > p.price" class="text-[11px] text-obsidian-700/50 line-through" x-text="'₹' + Number(p.mrp).toLocaleString('en-IN')"></span>
          </div>
          <div class="mt-3 flex gap-2">
            <button @click="addToCart({ product_id: p.id, name: p.name, sku: p.sku, slug: p.slug, price: p.price, mrp: p.mrp, image: p.image, quantity: 1 })" class="flex-1 rounded-full bg-obsidian-900 py-2 text-[10px] font-bold uppercase tracking-wider text-gold-200 hover:bg-gold-600 hover:text-white">Move to Bag</button>
            <button @click="removeItem(p.id)" class="rounded-full border border-rose-200 px-3 py-2 text-[10px] font-bold text-rose-700 hover:bg-rose-50">✕</button>
          </div>
        </div>
      </div>
    </template>
  </div>
</div>

<script>
function wishlistPage() {
  return {
    loading: true,
    items: [],
    async load() {
      let ids = [];
      try { ids = JSON.parse(localStorage.getItem('miraki_wishlist') || '[]'); } catch { ids = []; }
      if (!ids.length) { this.loading = false; return; }
      try {
        const res = await fetch('/api/v1/products?per_page=100');
        const json = await res.json();
        const all = json.data?.data || json.data || [];
        this.items = all
          .filter(p => ids.includes(p.id))
          .map(p => ({
            id: p.id,
            name: p.name,
            sku: p.sku,
            slug: p.slug,
            price: Number(p.selling_price),
            mrp: Number(p.mrp),
            discount: Math.round(Number(p.discount_percent || 0)),
            image: p.primary_image || '/images/placeholder.png'
          }));
      } catch (e) { console.error(e); }
      this.loading = false;
    },
    removeItem(id) {
      this.toggleWishlist(id);
      this.items = this.items.filter(x => x.id !== id);
    }
  }
}
</script>
@endsection
