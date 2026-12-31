@extends('layouts.admin')
@section('title', 'Dashboard')
@section('heading', 'Executive Commerce Dashboard')

@section('content')
<div class="space-y-6">
  {{-- Quick Actions Bar --}}
  <div class="flex flex-wrap items-center gap-2">
    <a href="{{ route('admin.orders') }}" class="rounded-full bg-obsidian-950 px-4 py-2 text-xs font-bold text-gold-200 hover:bg-gold-600 hover:text-white">📦 Orders &amp; Dispatch</a>
    <a href="{{ route('admin.products') }}" class="rounded-full border border-gold-300 bg-white px-4 py-2 text-xs font-bold hover:bg-gold-50">💍 Manage Products</a>
    <a href="{{ route('admin.labels') }}" class="rounded-full border border-gold-300 bg-white px-4 py-2 text-xs font-bold hover:bg-gold-50">🏷 Print Barcodes</a>
    <a href="{{ route('admin.inventory') }}" class="rounded-full border border-gold-300 bg-white px-4 py-2 text-xs font-bold hover:bg-gold-50">🗃 Inventory Ledger</a>
    <a href="{{ route('admin.storefront.labels') }}" class="rounded-full border border-gold-300 bg-white px-4 py-2 text-xs font-bold hover:bg-gold-50">✨ Storefront &amp; Labels</a>
    <a href="{{ route('admin.accounting') }}" class="rounded-full border border-gold-300 bg-white px-4 py-2 text-xs font-bold hover:bg-gold-50">🧾 CA GST Pack</a>
  </div>

  {{-- Primary KPIs --}}
  <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl bg-obsidian-950 p-5 text-white shadow-sm">
      <p class="text-[10px] font-bold uppercase tracking-wider text-gold-300">Total Revenue</p>
      <p class="mt-1 font-serif text-3xl font-bold">₹{{ number_format($stats['total_sales']) }}</p>
      <p class="mt-1 text-[11px] font-semibold text-emerald-400">Today: ₹{{ number_format($stats['today_sales']) }} • AOV: ₹{{ number_format($stats['avg_order_value']) }}</p>
    </div>
    <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
      <p class="text-[10px] font-bold uppercase tracking-wider text-obsidian-700/60">Total Orders</p>
      <p class="mt-1 font-serif text-3xl font-bold text-obsidian-900">{{ $stats['total_orders'] }}</p>
      <p class="mt-1 text-[11px] font-semibold text-amber-700">Pending: {{ $stats['pending_orders'] }} • Shipped: {{ $stats['shipped_orders'] }} • Delivered: {{ $stats['delivered_orders'] }}</p>
    </div>
    <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
      <p class="text-[10px] font-bold uppercase tracking-wider text-obsidian-700/60">Inventory Vault</p>
      <p class="mt-1 font-serif text-3xl font-bold text-obsidian-900">₹{{ number_format($stats['vault_valuation']) }}</p>
      <p class="mt-1 text-[11px] font-semibold text-rose-700">{{ $stats['total_products'] }} SKUs • Low: {{ $stats['low_stock'] }} • Out: {{ $stats['out_of_stock'] }}</p>
    </div>
    <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
      <p class="text-[10px] font-bold uppercase tracking-wider text-obsidian-700/60">Customers &amp; Alerts</p>
      <p class="mt-1 font-serif text-3xl font-bold text-obsidian-900">{{ $stats['total_customers'] }} <span class="font-sans text-xs font-normal text-obsidian-700/60">registered</span></p>
      <p class="mt-1 text-[11px] font-semibold text-rose-700">Enquiries: {{ $stats['unread_enquiries'] }} • Returns: {{ $stats['pending_returns'] }}</p>
    </div>
  </div>

  {{-- Payment Mix Pill Bar --}}
  <div class="grid gap-4 sm:grid-cols-2">
    <div class="flex items-center justify-between rounded-2xl border border-emerald-200 bg-emerald-50/70 px-5 py-4">
      <div>
        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">Prepaid Orders (Cashfree / Razorpay)</p>
        <p class="text-2xl font-extrabold text-emerald-900">{{ $stats['prepaid_orders'] }}</p>
      </div>
      <span class="text-3xl">💳</span>
    </div>
    <div class="flex items-center justify-between rounded-2xl border border-amber-200 bg-amber-50/70 px-5 py-4">
      <div>
        <p class="text-[10px] font-bold uppercase tracking-wider text-amber-800">Cash on Delivery (COD)</p>
        <p class="text-2xl font-extrabold text-amber-900">{{ $stats['cod_orders'] }}</p>
      </div>
      <span class="text-3xl">💵</span>
    </div>
  </div>

  <div class="grid gap-6 lg:grid-cols-3">
    {{-- Recent Orders --}}
    <div class="lg:col-span-2 rounded-2xl border border-gold-200 bg-white shadow-sm overflow-hidden">
      <div class="flex items-center justify-between border-b border-ivory-200 px-5 py-3.5">
        <h2 class="font-serif text-2xl font-bold">Recent Orders</h2>
        <a href="{{ route('admin.orders') }}" class="text-xs font-bold text-gold-700 hover:underline">View All →</a>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
            <tr>
              <th class="px-4 py-2.5">Order #</th>
              <th class="px-4 py-2.5">Customer</th>
              <th class="px-4 py-2.5">Amount</th>
              <th class="px-4 py-2.5">Status</th>
              <th class="px-4 py-2.5 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-ivory-100">
            @forelse($recentOrders as $order)
              <tr>
                <td class="px-4 py-3 font-mono font-bold">{{ $order->order_number }}</td>
                <td class="px-4 py-3">{{ $order->customer_name }}<br><span class="text-[10px] text-obsidian-700/60">{{ $order->customer_phone }}</span></td>
                <td class="px-4 py-3 font-bold">₹{{ number_format($order->grand_total) }}</td>
                <td class="px-4 py-3"><span class="rounded-full bg-gold-100 px-2.5 py-0.5 text-[10px] font-bold uppercase">{{ $order->status }}</span></td>
                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                  <a href="{{ route('invoice.pdf', $order) }}" target="_blank" class="font-bold text-gold-700 underline">PDF</a>
                  <a href="https://wa.me/{{ preg_replace('/\D/', '', $order->customer_phone) }}" target="_blank" class="font-bold text-emerald-700 underline">WA</a>
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="px-4 py-8 text-center text-obsidian-700/60">No orders yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    {{-- Right Column: Low Stock + Top Products --}}
    <div class="space-y-6">
      <div class="rounded-2xl border border-gold-200 bg-white shadow-sm overflow-hidden">
        <div class="flex items-center justify-between border-b border-ivory-200 px-5 py-3.5">
          <h2 class="font-serif text-xl font-bold">Low Stock Alert</h2>
          <a href="{{ route('admin.inventory') }}" class="text-xs font-bold text-gold-700 hover:underline">Ledger →</a>
        </div>
        <div class="divide-y divide-ivory-100">
          @forelse($lowStockProducts as $lp)
            <div class="flex items-center justify-between px-4 py-2.5 text-xs">
              <div class="min-w-0 pr-2">
                <p class="truncate font-semibold">{{ $lp->name }}</p>
                <p class="font-mono text-[10px] text-obsidian-700/60">{{ $lp->sku }}</p>
              </div>
              <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $lp->stock_qty <= 0 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' }}">{{ $lp->stock_qty }} left</span>
            </div>
          @empty
            <div class="p-5 text-center text-xs text-obsidian-700/60">All products well stocked!</div>
          @endforelse
        </div>
      </div>

      <div class="rounded-2xl border border-gold-200 bg-white shadow-sm overflow-hidden">
        <div class="flex items-center justify-between border-b border-ivory-200 px-5 py-3.5">
          <h2 class="font-serif text-xl font-bold">Top Selling Pieces</h2>
          <a href="{{ route('admin.analytics') }}" class="text-xs font-bold text-gold-700 hover:underline">Analytics →</a>
        </div>
        <div class="divide-y divide-ivory-100">
          @forelse($topProducts as $tp)
            <div class="flex items-center justify-between px-4 py-2.5 text-xs">
              <div class="min-w-0 pr-2">
                <p class="truncate font-semibold">{{ $tp->product_name }}</p>
                <p class="font-mono text-[10px] text-obsidian-700/60">{{ $tp->sku }}</p>
              </div>
              <span class="shrink-0 font-bold text-emerald-700">{{ $tp->sold_qty }} sold</span>
            </div>
          @empty
            <div class="p-5 text-center text-xs text-obsidian-700/60">No sales data yet.</div>
          @endforelse
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
