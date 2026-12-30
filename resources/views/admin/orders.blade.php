@extends('layouts.admin')
@section('title', 'Orders & Delhivery One')
@section('heading', 'Orders & Delhivery Shipping')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
  <p class="text-xs text-obsidian-700/75">Manage customer orders, dispatch via Delhivery One, print clean PDF invoices, or send manual WhatsApp updates.</p>
  <form method="POST" action="{{ route('admin.orders.sync') }}">
    @csrf
    <button class="rounded-full border border-emerald-400 bg-emerald-50 px-5 py-2 text-xs font-bold text-emerald-800 hover:bg-emerald-600 hover:text-white">🔄 Sync Live Tracking (Delhivery)</button>
  </form>
</div>

<div class="rounded-2xl border border-gold-200 bg-white shadow-sm overflow-x-auto">
  <table class="w-full text-left text-xs">
    <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
      <tr>
        <th class="px-4 py-3">Order / Invoice</th>
        <th class="px-4 py-3">Customer</th>
        <th class="px-4 py-3">Items &amp; Total</th>
        <th class="px-4 py-3">Status</th>
        <th class="px-4 py-3">Delhivery AWB</th>
        <th class="px-4 py-3 text-right">Actions</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-ivory-100">
      @forelse($orders as $order)
        <tr>
          <td class="px-4 py-3">
            <p class="font-mono font-bold">{{ $order->order_number }}</p>
            <p class="text-[10px] text-obsidian-700/60">{{ $order->invoice_number }} • {{ $order->created_at->format('d M Y') }}</p>
          </td>
          <td class="px-4 py-3">
            <p class="font-semibold">{{ $order->customer_name }}</p>
            <p class="text-[10px] text-obsidian-700/70">{{ $order->customer_phone }}</p>
          </td>
          <td class="px-4 py-3">
            <p class="font-bold">₹{{ number_format($order->grand_total) }} <span class="font-normal text-[10px]">({{ $order->payment_method }})</span></p>
            <p class="text-[10px] text-obsidian-700/60">{{ $order->items->count() }} item(s)</p>
          </td>
          <td class="px-4 py-3">
            <form method="POST" action="{{ route('admin.orders.status', $order) }}">
              @csrf @method('PATCH')
              <select name="status" onchange="this.form.submit()" class="rounded-lg border border-gold-300 bg-ivory-50 px-2 py-1 text-[11px] font-bold">
                @foreach(['PENDING','CONFIRMED','PROCESSING','PACKED','SHIPPED','DELIVERED','CANCELLED','RETURNED','REFUNDED'] as $st)
                  <option value="{{ $st }}" {{ $order->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
              </select>
            </form>
          </td>
          <td class="px-4 py-3">
            @if($order->tracking_number)
              <span class="font-mono text-[11px] font-bold text-emerald-700">{{ $order->tracking_number }}</span>
            @else
              <form method="POST" action="{{ route('admin.orders.ship', $order) }}">
                @csrf
                <button class="rounded-full bg-emerald-700 px-3 py-1 text-[10px] font-bold text-white hover:bg-emerald-800">Ship Delhivery</button>
              </form>
            @endif
          </td>
          <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
            <a href="{{ route('invoice.pdf', $order) }}" target="_blank" class="rounded-full bg-obsidian-900 px-3 py-1 text-[10px] font-bold text-gold-200 hover:bg-gold-600 hover:text-white">Invoice PDF</a>
            <a href="https://wa.me/{{ preg_replace('/\D/', '', $order->customer_phone) }}?text={{ urlencode('Hi ' . $order->customer_name . ', your MIRAKI JEWELS order ' . $order->order_number . ' is currently: ' . $order->status . ($order->tracking_number ? ' (AWB: ' . $order->tracking_number . ')' : '') . '. Track here: https://mirakijewels.in/track-order') }}" target="_blank" class="rounded-full bg-[#25D366] px-3 py-1 text-[10px] font-bold text-white">WhatsApp</a>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="px-4 py-10 text-center text-obsidian-700/60">No orders yet.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
