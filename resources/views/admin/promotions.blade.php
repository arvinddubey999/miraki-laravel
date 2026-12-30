@extends('layouts.admin')
@section('title', 'Coupons & B1GX Offers')
@section('heading', 'Coupons & B1GX Promotions')

@section('content')
<div class="grid gap-6 lg:grid-cols-2">
  {{-- Coupons --}}
  <div class="space-y-4">
    <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
      <h2 class="font-serif text-2xl font-bold mb-3">Create Coupon</h2>
      <form method="POST" action="{{ route('admin.coupons.store') }}" class="space-y-3">
        @csrf
        <div class="grid grid-cols-2 gap-3">
          <div><label class="mb-1 block text-xs font-semibold">Code *</label><input type="text" name="code" required placeholder="MIRAKI10" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs uppercase" /></div>
          <div>
            <label class="mb-1 block text-xs font-semibold">Type *</label>
            <select name="discount_type" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs bg-white">
              <option value="PERCENTAGE">Percentage (%)</option>
              <option value="FIXED_AMOUNT">Fixed Amount (₹)</option>
            </select>
          </div>
          <div><label class="mb-1 block text-xs font-semibold">Value *</label><input type="number" step="0.01" name="discount_value" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
          <div><label class="mb-1 block text-xs font-semibold">Min Order (₹)</label><input type="number" step="0.01" name="min_order_value" value="0" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
        </div>
        <button class="w-full rounded-full bg-obsidian-900 py-2.5 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Create Coupon</button>
      </form>
    </div>

    <div class="rounded-2xl border border-gold-200 bg-white shadow-sm divide-y divide-ivory-100">
      @foreach($coupons as $c)
        <div class="flex items-center justify-between p-4 text-xs">
          <div>
            <p class="font-mono text-sm font-bold text-obsidian-900">{{ $c->code }}</p>
            <p class="text-obsidian-700/70">{{ $c->discount_type === 'PERCENTAGE' ? $c->discount_value . '% OFF' : '₹' . $c->discount_value . ' OFF' }} • Min ₹{{ number_format($c->min_order_value) }} • Used {{ $c->used_count }}x</p>
          </div>
          <form method="POST" action="{{ route('admin.coupons.delete', $c) }}">@csrf @method('DELETE')
            <button class="rounded-full border border-rose-200 px-2.5 py-1 text-[10px] font-bold text-rose-700">Delete</button>
          </form>
        </div>
      @endforeach
    </div>
  </div>

  {{-- B1GX Offers --}}
  <div class="space-y-4">
    <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
      <h2 class="font-serif text-2xl font-bold mb-3">Create Buy X Get Y Offer</h2>
      <form method="POST" action="{{ route('admin.offers.store') }}" class="space-y-3">
        @csrf
        <div class="grid grid-cols-2 gap-3">
          <div><label class="mb-1 block text-xs font-semibold">Offer Title *</label><input type="text" name="title" required placeholder="Buy 1 Get 1 Free" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
          <div><label class="mb-1 block text-xs font-semibold">Badge Label *</label><input type="text" name="badge_label" required placeholder="B1G1" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
          <div><label class="mb-1 block text-xs font-semibold">Buy Qty *</label><input type="number" name="buy_qty" value="1" min="1" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
          <div><label class="mb-1 block text-xs font-semibold">Get Qty *</label><input type="number" name="get_qty" value="1" min="1" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
        </div>
        <div>
          <label class="mb-1 block text-xs font-semibold">Category (optional)</label>
          <select name="target_category_slug" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs bg-white">
            <option value="">All Categories</option>
            @foreach($categories as $cat)<option value="{{ $cat->slug }}">{{ $cat->name }}</option>@endforeach
          </select>
        </div>
        <button class="w-full rounded-full bg-obsidian-900 py-2.5 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Create Offer</button>
      </form>
    </div>

    <div class="rounded-2xl border border-gold-200 bg-white shadow-sm divide-y divide-ivory-100">
      @foreach($offers as $o)
        <div class="flex items-center justify-between p-4 text-xs">
          <div>
            <span class="rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">{{ $o->badge_label }}</span>
            <p class="mt-1 font-bold text-obsidian-900">{{ $o->title }}</p>
            <p class="text-obsidian-700/70">Buy {{ $o->buy_qty }} Get {{ $o->get_qty }} {{ $o->target_category_slug ? '• ' . $o->target_category_slug : '• Storewide' }}</p>
          </div>
          <form method="POST" action="{{ route('admin.offers.delete', $o) }}">@csrf @method('DELETE')
            <button class="rounded-full border border-rose-200 px-2.5 py-1 text-[10px] font-bold text-rose-700">Delete</button>
          </form>
        </div>
      @endforeach
    </div>
  </div>
</div>
@endsection
