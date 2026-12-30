@extends('layouts.storefront')
@section('title', $product->name . ' | MIRAKI JEWELS')
@section('content')
@php
  $imgs = $product->images->count() ? $product->images->pluck('url')->toArray() : [$product->primary_image];
@endphp
<div class="mx-auto max-w-7xl px-4 py-10 lg:px-6" x-data="{ activeImg: @js($imgs[0]), showVideo: false, qty: 1 }">
  <nav class="mb-6 text-xs text-obsidian-700/70">
    <a href="{{ route('home') }}" class="hover:text-gold-700">Home</a> /
    <a href="{{ route('shop.category', $product->category->slug) }}" class="hover:text-gold-700">{{ $product->category->name }}</a> /
    <span class="font-medium text-obsidian-900">{{ $product->name }}</span>
  </nav>

  <div class="grid gap-10 lg:grid-cols-2">
    <div>
      <div class="relative aspect-square overflow-hidden rounded-3xl border border-gold-200 bg-ivory-100">
        @if($product->video_url)
          <video x-show="showVideo" src="{{ $product->video_url }}" controls class="h-full w-full bg-black object-contain"></video>
        @endif
        <img x-show="!showVideo" :src="activeImg" alt="{{ $product->name }}" class="h-full w-full object-cover" />
      </div>
      <div class="mt-3 flex gap-2.5 overflow-x-auto pb-2">
        @foreach($imgs as $imgUrl)
          <button type="button" @click="showVideo = false; activeImg = @js($imgUrl)" :class="(!showVideo && activeImg === @js($imgUrl)) ? 'border-gold-600 ring-2 ring-gold-300' : 'border-gold-200'" class="h-20 w-20 shrink-0 overflow-hidden rounded-xl border-2">
            <img src="{{ $imgUrl }}" class="h-full w-full object-cover" />
          </button>
        @endforeach
        @if($product->video_url)
          <button type="button" @click="showVideo = true" class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl border-2 border-obsidian-900 bg-obsidian-900 text-xs font-bold text-gold-300">▶ Video</button>
        @endif
      </div>
    </div>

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
      <p class="text-sm leading-relaxed text-obsidian-700/85">{{ $product->description ?: $product->short_desc }}</p>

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

      <div class="rounded-2xl border border-gold-200 bg-white p-4 text-xs space-y-1.5">
        <p><strong>Finish:</strong> {{ $product->material_text ?: 'Anti-tarnish stainless steel, 18K gold plated' }}</p>
        <p><strong>Stock:</strong> {{ $product->stock_qty > 0 ? 'In Stock — Ready to Dispatch' : 'Currently Out of Stock' }}</p>
        <p><strong>Shipping:</strong> Free Pan-India Delivery</p>
      </div>
    </div>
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
</div>
@endsection
