@extends('layouts.admin')
@section('title', 'Dashboard')
@section('heading', 'Dashboard Overview')

@section('content')
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
  <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
    <p class="text-[11px] font-bold uppercase tracking-wider text-obsidian-700/60">Total Sales</p>
    <p class="mt-1 font-serif text-3xl font-bold text-obsidian-900">₹{{ number_format($stats['total_sales']) }}</p>
    <p class="mt-1 text-[11px] text-emerald-700 font-semibold">Today: ₹{{ number_format($stats['today_sales']) }}</p>
  </div>
  <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
    <p class="text-[11px] font-bold uppercase tracking-wider text-obsidian-700/60">Total Orders</p>
    <p class="mt-1 font-serif text-3xl font-bold text-obsidian-900">{{ $stats['total_orders'] }}</p>
    <p class="mt-1 text-[11px] text-amber-700 font-semibold">Pending/Active: {{ $stats['pending_orders'] }}</p>
  </div>
  <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
    <p class="text-[11px] font-bold uppercase tracking-wider text-obsidian-700/60">Catalog Products</p>
    <p class="mt-1 font-serif text-3xl font-bold text-obsidian-900">{{ $stats['total_products'] }}</p>
    <p class="mt-1 text-[11px] text-rose-700 font-semibold">Low: {{ $stats['low_stock'] }} • Out: {{ $stats['out_of_stock'] }}</p>
  </div>
  <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
    <p class="text-[11px] font-bold uppercase tracking-wider text-obsidian-700/60">Alerts &amp; Customers</p>
    <p class="mt-1 font-serif text-3xl font-bold text-obsidian-900">{{ $stats['total_customers'] }} <span class="text-sm font-sans font-normal text-obsidian-700/60">customers</span></p>
    <p class="mt-1 text-[11px] text-rose-700 font-semibold">New Enquiries: {{ $stats['unread_enquiries'] }} • Returns: {{ $stats['pending_returns'] }}</p>
  </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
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
            <th class="px-4 py-2.5">Invoice</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-ivory-100">
          @forelse($recentOrders as $order)
            <tr>
              <td class="px-4 py-3 font-mono font-bold">{{ $order->order_number }}</td>
              <td class="px-4 py-3">{{ $order->customer_name }}<br><span class="text-[10px] text-obsidian-700/60">{{ $order->customer_phone }}</span></td>
              <td class="px-4 py-3 font-bold">₹{{ number_format($order->grand_total) }}</td>
              <td class="px-4 py-3"><span class="rounded-full bg-gold-100 px-2.5 py-0.5 text-[10px] font-bold uppercase">{{ $order->status }}</span></td>
              <td class="px-4 py-3"><a href="{{ route('invoice.pdf', $order) }}" target="_blank" class="font-bold text-gold-700 underline">PDF</a></td>
            </tr>
          @empty
            <tr><td colspan="5" class="px-4 py-8 text-center text-obsidian-700/60">No orders yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="rounded-2xl border border-gold-200 bg-white shadow-sm overflow-hidden">
    <div class="flex items-center justify-between border-b border-ivory-200 px-5 py-3.5">
      <h2 class="font-serif text-2xl font-bold">Low Stock Alert</h2>
      <a href="{{ route('admin.scanner') }}" class="text-xs font-bold text-gold-700 hover:underline">Gun Stock →</a>
    </div>
    <div class="divide-y divide-ivory-100">
      @forelse($lowStockProducts as $lp)
        <div class="flex items-center justify-between px-4 py-3 text-xs">
          <div class="min-w-0 pr-2">
            <p class="truncate font-semibold">{{ $lp->name }}</p>
            <p class="font-mono text-[10px] text-obsidian-700/60">{{ $lp->sku }}</p>
          </div>
          <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $lp->stock_qty <= 0 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' }}">{{ $lp->stock_qty }} left</span>
        </div>
      @empty
        <div class="p-6 text-center text-xs text-obsidian-700/60">All products well stocked!</div>
      @endforelse
    </div>
  </div>
</div>
@endsection
