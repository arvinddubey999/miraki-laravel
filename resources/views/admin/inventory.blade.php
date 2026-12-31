@extends('layouts.admin')
@section('title', 'Inventory & Stock Ledger')
@section('heading', '🗃 Inventory & Stock Ledger')

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <p class="-mt-3 text-xs text-obsidian-700/70">Concurrency-safe stock ledger preventing overselling across Online + POS.</p>
      <div class="mt-3 flex flex-wrap gap-3 text-xs font-bold">
        <span class="rounded-full bg-emerald-100 px-3 py-1 text-emerald-800">Total IN: +{{ $inCount }}</span>
        <span class="rounded-full bg-rose-100 px-3 py-1 text-rose-700">Total OUT: −{{ $outCount }}</span>
      </div>
    </div>
    <div class="rounded-2xl bg-obsidian-950 px-6 py-4 text-right text-white shadow">
      <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-gold-300">Vault Valuation</p>
      <p class="mt-0.5 font-sans text-2xl font-extrabold">₹{{ number_format($vaultValuation, 0) }}</p>
    </div>
  </div>

  {{-- Category, Status & Search Filters --}}
  <form method="GET" action="{{ route('admin.inventory') }}" class="flex flex-wrap items-center gap-3 rounded-2xl border border-gold-200 bg-white p-4 shadow-sm">
    <input type="text" name="search" value="{{ $search }}" placeholder="Search SKU or product name..." class="flex-1 min-w-[200px] rounded-full border border-gold-200 bg-ivory-50 px-4 py-2 text-xs" />
    <select name="category" class="rounded-full border border-gold-200 bg-ivory-50 px-4 py-2 text-xs font-semibold">
      <option value="">All Categories</option>
      @foreach($categories as $cat)
        <option value="{{ $cat->slug }}" @selected($catSlug === $cat->slug)>{{ $cat->name }}</option>
      @endforeach
    </select>
    <select name="status" class="rounded-full border border-gold-200 bg-ivory-50 px-4 py-2 text-xs font-semibold">
      <option value="">All Status</option>
      <option value="IN_STOCK" @selected($statusFilter === 'IN_STOCK')>In Stock</option>
      <option value="LOW_STOCK" @selected($statusFilter === 'LOW_STOCK')>Low Stock</option>
      <option value="OUT_OF_STOCK" @selected($statusFilter === 'OUT_OF_STOCK')>Out of Stock</option>
    </select>
    <button class="rounded-full bg-obsidian-950 px-5 py-2 text-xs font-bold uppercase text-gold-200 hover:bg-gold-600 hover:text-white">Filter</button>
    @if($catSlug || $statusFilter || $search)
      <a href="{{ route('admin.inventory') }}" class="text-xs font-semibold text-rose-700 hover:underline">Clear</a>
    @endif
  </form>

  {{-- Stock Ledger Table (SS 2) --}}
  <div class="rounded-2xl border border-gold-200 bg-white shadow-sm overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
        <tr>
          <th class="px-4 py-3">SKU / Jewellery Item</th>
          <th class="px-4 py-3">Category</th>
          <th class="px-4 py-3 text-center">Qty</th>
          <th class="px-4 py-3 text-center">Status</th>
          <th class="px-4 py-3 text-right">Unit Price</th>
          <th class="px-4 py-3 text-right">Valuation</th>
          <th class="px-4 py-3 text-right">Quick Movement</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-ivory-100">
        @forelse($products as $p)
          @php
            $status = $p->stock_qty <= 0 ? 'OUT_OF_STOCK' : ($p->stock_qty <= ($p->low_stock_threshold ?: 3) ? 'LOW_STOCK' : 'IN_STOCK');
            $badge = $status === 'OUT_OF_STOCK' ? 'bg-rose-100 text-rose-700' : ($status === 'LOW_STOCK' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700');
          @endphp
          <tr class="hover:bg-ivory-50">
            <td class="px-4 py-3">
              <p class="font-semibold text-obsidian-900">{{ $p->name }}</p>
              <p class="font-mono text-[10px] text-obsidian-700/60">{{ $p->sku }}</p>
            </td>
            <td class="px-4 py-3">{{ $p->category?->name ?? '—' }}</td>
            <td class="px-4 py-3 text-center font-bold text-sm">{{ $p->stock_qty }}</td>
            <td class="px-4 py-3 text-center"><span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $badge }}">{{ $status }}</span></td>
            <td class="px-4 py-3 text-right">₹{{ number_format($p->selling_price, 0) }}</td>
            <td class="px-4 py-3 text-right font-bold">₹{{ number_format(max(0, $p->stock_qty) * $p->selling_price, 0) }}</td>
            <td class="px-4 py-3 text-right whitespace-nowrap">
              <form method="POST" action="{{ route('admin.inventory.move', $p) }}" class="inline">
                @csrf
                <input type="hidden" name="delta" value="1" />
                <button class="rounded-full bg-emerald-600 px-3 py-1 text-[10px] font-bold text-white hover:bg-emerald-700">+1 In</button>
              </form>
              <form method="POST" action="{{ route('admin.inventory.move', $p) }}" class="inline ml-1">
                @csrf
                <input type="hidden" name="delta" value="-1" />
                <button class="rounded-full border border-rose-300 bg-white px-3 py-1 text-[10px] font-bold text-rose-700 hover:bg-rose-50">−1 Out</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="px-4 py-10 text-center text-obsidian-700/60">No inventory items match your filters.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- Recent Stock Movements Log --}}
  <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
    <h2 class="font-serif text-2xl font-bold mb-3">Recent Stock Movement History</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
          <tr>
            <th class="px-3 py-2">Date</th>
            <th class="px-3 py-2">Product</th>
            <th class="px-3 py-2">Type</th>
            <th class="px-3 py-2 text-center">Change</th>
            <th class="px-3 py-2 text-center">Balance</th>
            <th class="px-3 py-2">Note</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-ivory-100">
          @forelse($recentMovements as $m)
            <tr>
              <td class="px-3 py-2 text-[11px] text-obsidian-700/70">{{ $m->created_at->format('d M, h:i A') }}</td>
              <td class="px-3 py-2 font-semibold">{{ $m->product?->name ?? 'Deleted' }}</td>
              <td class="px-3 py-2 text-[10px] font-bold">{{ $m->type }}</td>
              <td class="px-3 py-2 text-center font-bold {{ $m->quantity_delta >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ $m->quantity_delta >= 0 ? '+' : '' }}{{ $m->quantity_delta }}</td>
              <td class="px-3 py-2 text-center font-mono">{{ $m->balance_before }} → {{ $m->balance_after }}</td>
              <td class="px-3 py-2 text-obsidian-700/70">{{ $m->note }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="px-3 py-6 text-center text-obsidian-700/60">No stock movements logged yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
