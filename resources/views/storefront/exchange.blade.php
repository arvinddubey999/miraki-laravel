@extends('layouts.storefront')
@section('title', 'Exchange & Return Request | MIRAKI JEWELS')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-12 lg:px-6">
  <div class="text-center mb-8">
    <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-gold-700">Customer Care</p>
    <h1 class="mt-1 font-serif text-5xl text-obsidian-900">Exchange / Return Request</h1>
    <p class="mt-2 text-sm text-obsidian-700/75">Submit your request below and our team will assist you quickly.</p>
  </div>

  <div class="rounded-3xl border border-gold-200 bg-white p-8 shadow-sm">
    <form method="POST" action="{{ route('exchange.submit') }}" class="space-y-4">
      @csrf
      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="mb-1 block text-xs font-semibold">Order Number *</label>
          <input type="text" name="order_number" required placeholder="e.g. MJORD-..." class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-semibold">Request Type</label>
          <select name="type" class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm bg-white">
            <option value="EXCHANGE">Exchange</option>
            <option value="REPLACEMENT">Replacement</option>
            <option value="RETURN">Return</option>
          </select>
        </div>
      </div>
      <div>
        <label class="mb-1 block text-xs font-semibold">Product Name / SKU *</label>
        <input type="text" name="product_name" required class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm" />
      </div>
      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="mb-1 block text-xs font-semibold">Your Name *</label>
          <input type="text" name="customer_name" required class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-semibold">Mobile Number *</label>
          <input type="text" name="customer_phone" required class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm" />
        </div>
      </div>
      <div>
        <label class="mb-1 block text-xs font-semibold">Email Address</label>
        <input type="email" name="customer_email" class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm" />
      </div>
      <div>
        <label class="mb-1 block text-xs font-semibold">Reason for Exchange / Return *</label>
        <textarea name="reason" rows="4" required placeholder="Size issue, damaged parcel, wrong item, etc..." class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm"></textarea>
      </div>
      <button class="w-full rounded-full bg-obsidian-900 py-3.5 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Submit Request</button>
    </form>
  </div>
</div>
@endsection
