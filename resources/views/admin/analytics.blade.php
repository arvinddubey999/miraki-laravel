@extends('layouts.admin')
@section('title', 'Deep Analytics')
@section('heading', '📈 Customer, Product, Replacement & Review Analytics')

@section('content')
<div class="space-y-6">
  <p class="-mt-3 text-xs text-obsidian-700/70">Track repeat customer orders, most ordered products, most replaced/returned items, and review ratings.</p>

  {{-- Which Customer Ordered Which Product (Frequency) --}}
  <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
    <h2 class="font-serif text-2xl font-bold text-obsidian-900 mb-4">Which Customer Ordered Which Product (Frequency)</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
          <tr>
            <th class="px-4 py-2.5">Customer</th>
            <th class="px-4 py-2.5">Product / SKU</th>
            <th class="px-4 py-2.5 text-center">Orders</th>
            <th class="px-4 py-2.5 text-center">Total Qty</th>
            <th class="px-4 py-2.5 text-right">Total Spend</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-ivory-100">
          @forelse($customerProduct as $row)
            <tr>
              <td class="px-4 py-3 font-semibold">{{ $row->customer_name }}<br><span class="text-[10px] font-normal text-obsidian-700/60">{{ $row->customer_phone }}</span></td>
              <td class="px-4 py-3">{{ $row->product_name }}<br><span class="font-mono text-[10px] text-obsidian-700/60">{{ $row->sku }}</span></td>
              <td class="px-4 py-3 text-center font-bold">{{ $row->orders_count }}</td>
              <td class="px-4 py-3 text-center">{{ $row->total_qty }}</td>
              <td class="px-4 py-3 text-right font-bold">₹{{ number_format($row->total_spend, 0) }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="px-4 py-8 text-center text-obsidian-700/60">No order analytics yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  {{-- Most Ordered & Most Replaced --}}
  <div class="grid gap-6 lg:grid-cols-2">
    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl font-bold text-obsidian-900 mb-4">Most Ordered Products</h2>
      <div class="space-y-2.5">
        @forelse($mostOrdered as $p)
          <div class="flex items-center justify-between rounded-xl border border-ivory-200 bg-ivory-50 px-4 py-2.5 text-xs">
            <div class="min-w-0 pr-3">
              <p class="truncate font-semibold text-obsidian-900">{{ $p->product_name }}</p>
              <p class="font-mono text-[10px] text-obsidian-700/60">{{ $p->sku }}</p>
            </div>
            <div class="text-right shrink-0">
              <p class="font-bold text-obsidian-900">{{ $p->total_qty }} sold</p>
              <p class="text-[10px] text-emerald-700">₹{{ number_format($p->revenue, 0) }}</p>
            </div>
          </div>
        @empty
          <p class="py-6 text-center text-xs text-obsidian-700/60">No orders placed yet.</p>
        @endforelse
      </div>
    </div>

    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl font-bold text-obsidian-900 mb-4">Most Replaced / Returned Products</h2>
      <div class="space-y-2.5">
        @forelse($mostReturned as $r)
          <div class="flex items-center justify-between rounded-xl border border-rose-100 bg-rose-50/50 px-4 py-2.5 text-xs">
            <div class="min-w-0 pr-3">
              <p class="truncate font-semibold text-obsidian-900">{{ $r->product_name }}</p>
              <p class="font-mono text-[10px] text-obsidian-700/60">{{ $r->sku ?: '—' }}</p>
            </div>
            <span class="rounded-full bg-rose-100 px-3 py-1 text-[10px] font-bold text-rose-700">{{ $r->return_count }} req</span>
          </div>
        @empty
          <p class="py-6 text-center text-xs text-obsidian-700/60">Zero replacements logged yet.</p>
        @endforelse
      </div>
    </div>
  </div>

  {{-- Product Review Count & Ratings --}}
  <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
    <h2 class="font-serif text-2xl font-bold text-obsidian-900 mb-4">Product Review Count &amp; Ratings</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
          <tr>
            <th class="px-4 py-2.5">Product</th>
            <th class="px-4 py-2.5">SKU</th>
            <th class="px-4 py-2.5 text-center">Reviews</th>
            <th class="px-4 py-2.5 text-right">Avg Rating</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-ivory-100">
          @forelse($reviewStats as $rs)
            <tr>
              <td class="px-4 py-3 font-semibold">{{ $rs->name }}</td>
              <td class="px-4 py-3 font-mono text-[11px]">{{ $rs->sku }}</td>
              <td class="px-4 py-3 text-center font-bold">{{ $rs->reviews_count }}</td>
              <td class="px-4 py-3 text-right">
                @if($rs->reviews_count > 0)
                  <span class="font-bold text-amber-600">★ {{ number_format($rs->reviews_avg_rating, 1) }}</span>
                @else
                  <span class="text-obsidian-700/45">—</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="4" class="px-4 py-8 text-center text-obsidian-700/60">No products yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
