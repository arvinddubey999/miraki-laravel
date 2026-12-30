@extends('layouts.storefront')
@section('title', 'Track Your Order | MIRAKI JEWELS')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-12 lg:px-6">
  <div class="text-center">
    <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-gold-700">Live Shipment Tracking</p>
    <h1 class="mt-1 font-serif text-5xl text-obsidian-900">Track Your Order</h1>
    <p class="mt-2 text-sm text-obsidian-700/75">Check live status using your mobile number, email address, order number, or tracking ID.</p>
  </div>

  <form method="GET" action="{{ route('track.order') }}" class="mx-auto mt-8 flex max-w-2xl gap-2">
    <input type="text" name="q" value="{{ $q }}" placeholder="Mobile number, email, order ID, or AWB..." class="flex-1 rounded-full border border-gold-400 bg-white px-5 py-3.5 text-sm shadow-sm focus:border-gold-600 focus:outline-none" />
    <button class="rounded-full bg-obsidian-900 px-8 py-3.5 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Track Order</button>
  </form>

  {{-- Quick Pick for Logged-In Customers --}}
  @if($myOrders->count() && $q === '')
    <div class="mt-10">
      <h2 class="font-serif text-2xl text-obsidian-900 mb-3">Your Recent Orders</h2>
      <div class="grid gap-3 sm:grid-cols-2">
        @foreach($myOrders as $mo)
          <a href="{{ route('track.order', ['q' => $mo->order_number]) }}" class="rounded-2xl border border-gold-200 bg-white p-4 shadow-sm transition hover:border-gold-500">
            <div class="flex items-center justify-between">
              <span class="font-mono text-xs font-bold text-obsidian-900">{{ $mo->order_number }}</span>
              <span class="rounded-full bg-gold-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-gold-800">{{ $mo->status }}</span>
            </div>
            <p class="mt-1 text-xs text-obsidian-700/70">{{ $mo->items->count() }} item(s) • ₹{{ number_format($mo->grand_total) }} • {{ $mo->created_at->format('d M Y') }}</p>
          </a>
        @endforeach
      </div>
    </div>
  @endif

  {{-- Tracking Results --}}
  @if($q !== '')
    <div class="mt-10 space-y-6">
      @forelse($results as $order)
        <div class="rounded-3xl border border-gold-300 bg-white p-6 shadow-sm">
          <div class="flex flex-wrap items-start justify-between gap-4 border-b border-ivory-200 pb-4">
            <div>
              <p class="font-mono text-xs text-obsidian-700/70">{{ $order->order_number }} • {{ $order->invoice_number }}</p>
              <h2 class="mt-1 font-serif text-3xl text-obsidian-900">Order Status: <span class="text-emerald-700">{{ $order->status }}</span></h2>
              <p class="text-xs text-obsidian-700/60">Placed on {{ $order->created_at->format('d/m/Y, g:i a') }}</p>
            </div>
            <a href="{{ route('invoice.pdf', $order) }}" target="_blank" class="rounded-full bg-obsidian-900 px-5 py-2.5 text-xs font-bold text-gold-200 hover:bg-gold-600 hover:text-white">Download Invoice PDF</a>
          </div>

          <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-semibold text-emerald-900">
              <span>🚚 Delhivery One {{ $order->tracking_number ? '— AWB: ' . $order->tracking_number : '• MIRAKI JEWELS Online Store' }}</span>
              @if($order->estimated_delivery)
                <span>Approx. Delivery: {{ $order->estimated_delivery->format('d/m/Y') }}</span>
              @endif
            </div>
            <div class="mt-3 space-y-2 border-l-2 border-emerald-500 pl-3 text-xs">
              @foreach($order->statusHistory as $hist)
                <div>
                  <p class="font-bold text-obsidian-900">{{ $hist->status }} <span class="font-normal text-obsidian-700/60">• {{ $hist->created_at->format('d M Y, g:i a') }}</span></p>
                  @if($hist->note)<p class="text-obsidian-700/75">{{ $hist->note }}</p>@endif
                </div>
              @endforeach
            </div>
          </div>

          <h3 class="mt-6 font-serif text-2xl text-obsidian-900">Items in This Order</h3>
          <div class="mt-3 space-y-2">
            @foreach($order->items as $item)
              <div class="flex items-center gap-3 rounded-xl border border-ivory-200 p-3">
                <img src="{{ $item->image_url ?: '/images/placeholder.png' }}" class="h-14 w-12 rounded-lg object-cover bg-ivory-100" />
                <div>
                  <p class="text-sm font-semibold">{{ $item->product_name }}</p>
                  <p class="text-xs text-obsidian-700/70">SKU: {{ $item->sku }} • Qty: {{ $item->quantity }} • ₹{{ number_format($item->line_total) }}</p>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      @empty
        <div class="rounded-2xl border border-gold-200 bg-white p-10 text-center text-sm text-obsidian-700/75">
          No matching orders found for "<strong>{{ $q }}</strong>".
        </div>
      @endforelse
    </div>
  @endif
</div>
@endsection
