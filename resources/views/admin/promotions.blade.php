@extends('layouts.admin')
@section('title', 'B1G1 / B1G2 / B1G3 Offers & Coupons')
@section('heading', '🎁 B1G1 / B1G2 / B1G3 Offers & Coupons')

@section('content')
<div class="space-y-6">
  <p class="-mt-3 text-xs text-obsidian-700/70">Create Buy-1-Get-1/2/3 header badge offers &amp; coupon codes. Red pill badges appear right above the category menu link in the storefront navbar (Zeraki style).</p>

  <div class="grid gap-6 lg:grid-cols-2">
    {{-- Create B1GX Offer (SS 15) --}}
    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl font-bold mb-4">Create B1G1 / B1G2 / B1G3 Offer</h2>
      <form method="POST" action="{{ route('admin.offers.store') }}" class="space-y-3" x-data="{ scope: 'CATEGORY', buy: 1, get: 2 }">
        @csrf
        <input type="text" name="title" required placeholder="e.g. Festive Mangalsutra B1G2" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs" />
        <div class="grid grid-cols-3 gap-2.5">
          <div><label class="mb-1 block text-[10px] font-bold uppercase text-obsidian-700/75">Buy Qty</label><input type="number" name="buy_qty" x-model="buy" min="1" required class="w-full rounded-xl border border-gold-200 px-3 py-2 text-xs" /></div>
          <div><label class="mb-1 block text-[10px] font-bold uppercase text-obsidian-700/75">Free Qty</label><input type="number" name="get_qty" x-model="get" min="1" required class="w-full rounded-xl border border-gold-200 px-3 py-2 text-xs" /></div>
          <div><label class="mb-1 block text-[10px] font-bold uppercase text-obsidian-700/75">Header Badge</label><input type="text" name="badge_label" required value="B1G2 FREE" class="w-full rounded-xl border border-rose-200 px-3 py-2 text-xs font-bold text-rose-700" /></div>
        </div>
        <select name="scope" x-model="scope" class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2.5 text-xs font-semibold">
          <option value="CATEGORY">Apply to Category</option>
          <option value="ALL">Apply Storewide (All Categories)</option>
        </select>
        <div x-show="scope === 'CATEGORY'">
          <select name="target_category_slug" class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2.5 text-xs">
            @foreach($categories as $cat)
              <option value="{{ $cat->slug }}">{{ $cat->name }} (/shop/{{ $cat->slug }})</option>
            @endforeach
          </select>
        </div>
        <label class="flex items-center gap-2 text-xs font-semibold text-obsidian-800">
          <input type="checkbox" name="show_header_badge" value="1" checked class="h-4 w-4 accent-gold-600" />
          Show red pill badge above header menu link
        </label>
        <button class="w-full rounded-full bg-obsidian-950 py-3 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">+ Launch B1GX Offer</button>
      </form>
    </div>

    {{-- Active B1GX Offers --}}
    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl font-bold mb-4">Active B1GX Offers</h2>
      @if($offers->count())
        <div class="space-y-3">
          @foreach($offers as $o)
            <div class="flex items-center justify-between rounded-xl border border-ivory-200 bg-ivory-50 p-4 text-xs">
              <div>
                <div class="flex items-center gap-2">
                  <span class="rounded-full bg-rose-600 px-2.5 py-0.5 text-[10px] font-bold uppercase text-white">{{ $o->badge_label }}</span>
                  @if($o->show_header_badge)
                    <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[9px] font-bold text-emerald-800">MENU BADGE ON</span>
                  @endif
                </div>
                <p class="mt-1.5 font-bold text-obsidian-900">{{ $o->title }}</p>
                <p class="text-obsidian-700/70">Buy {{ $o->buy_qty }} Get {{ $o->get_qty }} • {{ $o->target_category_slug ? $o->target_category_slug : 'Storewide' }}</p>
              </div>
              <form method="POST" action="{{ route('admin.offers.delete', $o) }}" onsubmit="return confirm('Remove this offer?')">@csrf @method('DELETE')
                <button class="rounded-full border border-rose-200 px-3 py-1 text-[10px] font-bold text-rose-700 hover:bg-rose-50">Delete</button>
              </form>
            </div>
          @endforeach
        </div>
      @else
        <p class="text-xs text-obsidian-700/60">No active B1GX offers yet.</p>
      @endif
    </div>

    {{-- Create Coupon Discount (SS 15) --}}
    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl font-bold mb-4">🏷 Create Coupon Discount</h2>
      <form method="POST" action="{{ route('admin.coupons.store') }}" class="space-y-3">
        @csrf
        <input type="text" name="code" required placeholder="COUPON CODE (E.G. FESTIVE15)" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs uppercase" />
        <input type="text" name="description" placeholder="Description" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs" />
        <div class="grid grid-cols-3 gap-2.5">
          <select name="discount_type" class="rounded-xl border border-gold-200 bg-white px-3 py-2 text-xs font-semibold">
            <option value="PERCENTAGE">% Off</option>
            <option value="FIXED_AMOUNT">₹ Flat Off</option>
          </select>
          <input type="number" step="0.01" name="discount_value" value="10" required class="rounded-xl border border-gold-200 px-3 py-2 text-xs" />
          <input type="number" step="0.01" name="min_order_value" value="2500" placeholder="Min Order" class="rounded-xl border border-gold-200 px-3 py-2 text-xs" />
        </div>
        <button class="w-full rounded-full bg-gold-600 py-3 text-xs font-bold uppercase tracking-widest text-white hover:bg-gold-700">Create Coupon Code</button>
      </form>
    </div>

    {{-- Coupon Directory --}}
    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl font-bold mb-4">Coupon Directory</h2>
      @if($coupons->count())
        <div class="divide-y divide-ivory-200">
          @foreach($coupons as $c)
            <div class="flex items-center justify-between py-3 text-xs">
              <div>
                <p class="font-mono text-sm font-bold text-obsidian-900">{{ $c->code }}</p>
                <p class="text-obsidian-700/70">{{ $c->discount_type === 'PERCENTAGE' ? $c->discount_value . '% OFF' : '₹' . $c->discount_value . ' OFF' }} • Min ₹{{ number_format($c->min_order_value) }} • Used {{ $c->used_count }}x</p>
              </div>
              <form method="POST" action="{{ route('admin.coupons.delete', $c) }}">@csrf @method('DELETE')
                <button class="rounded-full border border-rose-200 px-3 py-1 text-[10px] font-bold text-rose-700 hover:bg-rose-50">Delete</button>
              </form>
            </div>
          @endforeach
        </div>
      @else
        <p class="text-xs text-obsidian-700/60">No coupons yet.</p>
      @endif
    </div>
  </div>
</div>
@endsection
