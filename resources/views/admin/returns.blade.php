@extends('layouts.admin')
@section('title', 'Returns & Exchanges')
@section('heading', '🔄 Returns & Exchanges')

@section('content')
<div x-data="{ open: false }" class="space-y-5">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <p class="-mt-3 text-xs text-obsidian-700/70">Requests submitted by customers at <a href="{{ route('exchange') }}" target="_blank" class="underline font-semibold text-gold-700">{{ url('/exchange') }}</a> appear here automatically (or log walk-in/phone exchanges manually).</p>
    <button type="button" @click="open = true" class="rounded-full bg-obsidian-950 px-5 py-2.5 text-xs font-bold text-gold-200 hover:bg-gold-600 hover:text-white">
      + Log Manual Return / Exchange
    </button>
  </div>

  <div class="rounded-2xl border border-gold-200 bg-white shadow-sm overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
        <tr>
          <th class="px-4 py-3">REQ # / Order</th>
          <th class="px-4 py-3">Customer</th>
          <th class="px-4 py-3">Product &amp; SKU</th>
          <th class="px-4 py-3">Type / Reason</th>
          <th class="px-4 py-3">Status</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-ivory-100">
        @forelse($returns as $ret)
          <tr>
            <td class="px-4 py-3 font-mono font-bold">{{ $ret->request_number }}<br><span class="font-normal text-[10px] text-obsidian-700/60">{{ $ret->order_number }}</span></td>
            <td class="px-4 py-3">{{ $ret->customer_name }}<br><span class="text-[10px] text-obsidian-700/70">{{ $ret->customer_phone }}</span></td>
            <td class="px-4 py-3 max-w-xs"><p class="font-semibold">{{ $ret->product_name }}</p>@if($ret->sku)<p class="font-mono text-[10px] text-obsidian-700/60">{{ $ret->sku }}</p>@endif</td>
            <td class="px-4 py-3 max-w-xs"><span class="rounded-full bg-gold-100 px-2.5 py-0.5 text-[10px] font-bold">{{ $ret->type }}</span><p class="mt-1 text-[11px] text-obsidian-700/75">{{ $ret->reason }}</p></td>
            <td class="px-4 py-3">
              <form method="POST" action="{{ route('admin.returns.update', $ret) }}" class="flex flex-col gap-1.5 min-w-[180px]">
                @csrf @method('PATCH')
                <select name="status" class="rounded-lg border border-gold-300 bg-ivory-50 px-2 py-1 text-[11px] font-bold">
                  @foreach(['REQUESTED','APPROVED','PICKUP_SCHEDULED','RECEIVED','COMPLETED','REJECTED'] as $st)
                    <option value="{{ $st }}" {{ $ret->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                  @endforeach
                </select>
                <input type="text" name="admin_note" value="{{ $ret->admin_note }}" placeholder="Admin note..." class="rounded-lg border border-gold-200 px-2 py-1 text-[11px]" />
                <button class="rounded-full bg-obsidian-900 py-1 text-[10px] font-bold text-gold-200">Update</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="px-4 py-12 text-center text-obsidian-700/60">No return/exchange requests yet. Click “+ Log Manual Return / Exchange” above.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- Log Manual Return / Exchange Modal (SS 6) --}}
  <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
    <div @click.outside="open = false" class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl">
      <div class="mb-4 flex items-center justify-between">
        <h2 class="font-serif text-2xl font-bold text-obsidian-900">Log Return / Exchange Request</h2>
        <button type="button" @click="open = false" class="rounded-full p-1 text-lg hover:bg-ivory-100">✕</button>
      </div>
      <form method="POST" action="{{ route('admin.returns.store') }}" class="space-y-3.5">
        @csrf
        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/75">Order Number *</label>
            <input type="text" name="order_number" required placeholder="e.g. MJORD-..." class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" />
          </div>
          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/75">Request Type</label>
            <select name="type" class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2 text-xs">
              <option value="EXCHANGE">Exchange</option>
              <option value="RETURN">Return</option>
              <option value="REPLACEMENT">Replacement</option>
            </select>
          </div>
          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/75">Product Name *</label>
            <input type="text" name="product_name" required placeholder="e.g. Earring" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" />
          </div>
          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/75">SKU</label>
            <input type="text" name="sku" placeholder="MJ-SS-EAR-10001" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs font-mono" />
          </div>
          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/75">Customer Name *</label>
            <input type="text" name="customer_name" required placeholder="Customer Name" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" />
          </div>
          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/75">Mobile Number *</label>
            <input type="text" name="customer_phone" required placeholder="10-digit mobile" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" />
          </div>
        </div>
        <div>
          <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/75">Reason *</label>
          <textarea name="reason" required rows="3" placeholder="Exchange / defect / size issue..." class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs"></textarea>
        </div>
        <button class="w-full rounded-full bg-obsidian-950 py-3 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Save Request</button>
      </form>
    </div>
  </div>
</div>
@endsection
