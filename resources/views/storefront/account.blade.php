@extends('layouts.storefront')
@section('title', 'My Account | MIRAKI JEWELS')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10 lg:px-6">
  <div class="mb-8 flex flex-wrap items-end justify-between gap-4 border-b border-gold-200 pb-4">
    <div>
      <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-gold-700">Customer Account</p>
      <h1 class="font-serif text-4xl text-obsidian-900">Welcome, {{ $user->name }}</h1>
    </div>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button class="rounded-full border border-rose-300 bg-rose-50 px-5 py-2 text-xs font-bold uppercase tracking-wider text-rose-700 hover:bg-rose-700 hover:text-white">Logout</button>
    </form>
  </div>

  {{-- Tabs --}}
  <div class="mb-6 flex flex-wrap gap-2">
    <a href="{{ route('account', ['tab' => 'orders']) }}" class="rounded-full px-5 py-2 text-xs font-bold uppercase tracking-wider {{ $tab === 'orders' ? 'bg-obsidian-900 text-gold-200' : 'border border-gold-300 bg-white text-obsidian-800 hover:bg-gold-50' }}">My Orders ({{ $orders->count() }})</a>
    <a href="{{ route('account', ['tab' => 'profile']) }}" class="rounded-full px-5 py-2 text-xs font-bold uppercase tracking-wider {{ $tab === 'profile' ? 'bg-obsidian-900 text-gold-200' : 'border border-gold-300 bg-white text-obsidian-800 hover:bg-gold-50' }}">My Profile</a>
    <a href="{{ route('account', ['tab' => 'addresses']) }}" class="rounded-full px-5 py-2 text-xs font-bold uppercase tracking-wider {{ $tab === 'addresses' ? 'bg-obsidian-900 text-gold-200' : 'border border-gold-300 bg-white text-obsidian-800 hover:bg-gold-50' }}">Shipping Addresses ({{ $addresses->count() }})</a>
  </div>

  @if($tab === 'orders')
    <div class="space-y-4">
      @forelse($orders as $order)
        <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ivory-200 pb-3">
            <div>
              <p class="font-mono text-xs font-bold text-obsidian-900">{{ $order->order_number }}</p>
              <p class="text-[11px] text-obsidian-700/60">Placed {{ $order->created_at->format('d M Y, g:i a') }} • {{ $order->payment_method }}</p>
            </div>
            <div class="flex items-center gap-2">
              <span class="rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-bold uppercase text-emerald-800">{{ $order->status }}</span>
              <span class="text-sm font-bold text-obsidian-900">₹{{ number_format($order->grand_total) }}</span>
            </div>
          </div>
          <div class="mt-3 space-y-2">
            @foreach($order->items as $item)
              <div class="flex items-center gap-3 text-xs">
                <img src="{{ $item->image_url ?: '/images/placeholder.png' }}" class="h-12 w-10 rounded object-cover bg-ivory-100" />
                <div class="flex-1">
                  <p class="font-semibold">{{ $item->product_name }}</p>
                  <p class="text-obsidian-700/60">SKU: {{ $item->sku }} • Qty: {{ $item->quantity }}</p>
                </div>
                <span class="font-semibold">₹{{ number_format($item->line_total) }}</span>
              </div>
            @endforeach
          </div>
          <div class="mt-4 flex flex-wrap gap-2 border-t border-ivory-200 pt-3">
            <a href="{{ route('track.order', ['q' => $order->order_number]) }}" class="rounded-full border border-gold-400 px-4 py-1.5 text-[11px] font-bold hover:bg-gold-50">Track Order</a>
            <a href="{{ route('invoice.pdf', $order) }}" target="_blank" class="rounded-full bg-obsidian-900 px-4 py-1.5 text-[11px] font-bold text-gold-200 hover:bg-gold-600 hover:text-white">Invoice PDF</a>
          </div>
        </div>
      @empty
        <div class="rounded-2xl border border-gold-200 bg-white p-12 text-center">
          <p class="font-serif text-2xl text-obsidian-900">You haven't placed any orders yet.</p>
          <a href="{{ route('shop') }}" class="mt-4 inline-block rounded-full bg-obsidian-900 px-6 py-2.5 text-xs font-bold uppercase tracking-widest text-gold-200">Start Shopping</a>
        </div>
      @endforelse
    </div>
  @elseif($tab === 'profile')
    <div class="max-w-lg rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl text-obsidian-900 mb-4">Profile Information</h2>
      <form method="POST" action="{{ route('account.profile') }}" class="space-y-4">
        @csrf
        <div>
          <label class="mb-1 block text-xs font-semibold">Full Name</label>
          <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-semibold">Email Address</label>
          <input type="email" value="{{ $user->email }}" disabled class="w-full rounded-xl border border-ivory-200 bg-ivory-50 px-3.5 py-2.5 text-sm text-obsidian-700/60" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-semibold">Mobile Number</label>
          <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" required class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm" />
        </div>
        <button class="rounded-full bg-obsidian-900 px-7 py-2.5 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Save Profile</button>
      </form>
    </div>
  @else
    <div class="grid gap-6 lg:grid-cols-2">
      <div class="space-y-3">
        @forelse($addresses as $addr)
          <div class="rounded-2xl border border-gold-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-obsidian-900">{{ $addr->label }} — {{ $addr->full_name }}</span>
              @if($addr->is_default)
                <span class="rounded-full bg-gold-200 px-2.5 py-0.5 text-[10px] font-bold text-obsidian-900">PRIMARY</span>
              @endif
            </div>
            <p class="mt-1 text-xs text-obsidian-700/80">{{ $addr->line1 }} {{ $addr->landmark ? ', ' . $addr->landmark : '' }}</p>
            <p class="text-xs text-obsidian-700/80">{{ $addr->city }}, {{ $addr->state }} - {{ $addr->pincode }}</p>
            <p class="mt-0.5 text-xs text-obsidian-700/60">{{ $addr->phone }}</p>
            <div class="mt-3 flex gap-2">
              @unless($addr->is_default)
                <form method="POST" action="{{ route('account.addresses.default', $addr) }}">@csrf @method('PATCH')
                  <button class="rounded-full border border-gold-400 px-3 py-1 text-[10px] font-bold hover:bg-gold-50">Set Primary</button>
                </form>
              @endunless
              <form method="POST" action="{{ route('account.addresses.delete', $addr) }}">@csrf @method('DELETE')
                <button class="rounded-full border border-rose-200 px-3 py-1 text-[10px] font-bold text-rose-700 hover:bg-rose-50">Delete</button>
              </form>
            </div>
          </div>
        @empty
          <div class="rounded-2xl border border-gold-200 bg-white p-8 text-center text-sm text-obsidian-700/60">No saved shipping addresses yet.</div>
        @endforelse
      </div>

      <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
        <h2 class="font-serif text-2xl text-obsidian-900 mb-4">Add New Address</h2>
        <form method="POST" action="{{ route('account.addresses.store') }}" class="space-y-3">
          @csrf
          <div class="grid grid-cols-2 gap-3">
            <div><label class="mb-1 block text-xs font-semibold">Label</label><input type="text" name="label" value="Home" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
            <div><label class="mb-1 block text-xs font-semibold">Full Name</label><input type="text" name="full_name" value="{{ $user->name }}" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
          </div>
          <div><label class="mb-1 block text-xs font-semibold">Mobile Number</label><input type="text" name="phone" value="{{ $user->phone }}" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
          <div><label class="mb-1 block text-xs font-semibold">Address Line</label><input type="text" name="line1" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
          <div class="grid grid-cols-2 gap-3">
            <div><label class="mb-1 block text-xs font-semibold">City</label><input type="text" name="city" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
            <div><label class="mb-1 block text-xs font-semibold">State</label><input type="text" name="state" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div><label class="mb-1 block text-xs font-semibold">Pincode</label><input type="text" name="pincode" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
            <label class="flex items-center gap-2 pt-5 text-xs font-semibold"><input type="checkbox" name="is_default" value="1" class="accent-obsidian-900" /> Set as Primary</label>
          </div>
          <button class="w-full rounded-full bg-obsidian-900 py-2.5 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Save Address</button>
        </form>
      </div>
    </div>
  @endif
</div>
@endsection
