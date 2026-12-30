@extends('layouts.storefront')
@section('title', ($currentCategory ? $currentCategory->name : 'Shop All Jewellery') . ' | MIRAKI JEWELS')
@section('content')
@php
  $catBanners = \App\Models\SiteSetting::getValue('category_banners', []);
  $cb = $currentCategory ? ($catBanners[$currentCategory->slug] ?? []) : [];
  $bannerImg = $cb['image_url'] ?? null;
  $bannerBadge = $cb['badge'] ?? 'MIRAKI Collection';
  $bannerTitle = $cb['title'] ?? ($currentCategory ? $currentCategory->name : 'Shop All Jewellery');
  $bannerDesc = $cb['subtitle'] ?? ($currentCategory?->description ?: 'Anti-tarnish, waterproof & skin-safe luxury pieces.');
@endphp
<div class="mx-auto max-w-7xl px-4 py-10 lg:px-6">
  <div class="relative overflow-hidden rounded-3xl bg-obsidian-900 px-8 py-14 text-center text-white">
    @if($bannerImg)
      <img src="{{ $bannerImg }}" alt="{{ $bannerTitle }}" class="absolute inset-0 h-full w-full object-cover opacity-55" />
      <div class="absolute inset-0 bg-gradient-to-t from-obsidian-950/85 via-obsidian-950/50 to-obsidian-950/60"></div>
    @endif
    <div class="relative z-10">
      <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-gold-400">{{ $bannerBadge }}</p>
      <h1 class="mt-1 font-serif text-4xl sm:text-5xl">{{ $bannerTitle }}</h1>
      <p class="mx-auto mt-2 max-w-2xl text-sm text-ivory-200/85">{{ $bannerDesc }}</p>
    </div>
  </div>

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
