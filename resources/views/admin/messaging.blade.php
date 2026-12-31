@extends('layouts.admin')
@section('title', 'Email, SMS & WhatsApp Automation')
@section('heading', '💬 Email, SMS & WhatsApp Automation')

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <p class="-mt-3 text-xs text-obsidian-700/70">Daily Abandoned Cart reminders, Wishlist offer alerts &amp; Order Thank-You messages.</p>
    <div class="flex flex-wrap gap-2">
      <form method="POST" action="{{ route('admin.messaging.wishlist') }}">@csrf
        <button class="rounded-full border border-gold-400 bg-white px-4 py-2 text-xs font-bold hover:bg-gold-50">🔔 Send Wishlist Alerts</button>
      </form>
      <form method="POST" action="{{ route('admin.messaging.sweep') }}">@csrf
        <button class="rounded-full bg-obsidian-950 px-4 py-2 text-xs font-bold text-gold-200 hover:bg-gold-600 hover:text-white">🛒 Run Abandoned Cart Sweep</button>
      </form>
    </div>
  </div>

  <div class="grid gap-6 lg:grid-cols-2">
    {{-- Send Customer Broadcast --}}
    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl font-bold text-obsidian-900 mb-4">Send Customer Broadcast</h2>
      <form method="POST" action="{{ route('admin.messaging.broadcast') }}" class="space-y-3">
        @csrf
        <div class="grid gap-3 sm:grid-cols-2">
          <select name="channel" class="rounded-xl border border-gold-200 bg-white px-3.5 py-2.5 text-xs font-semibold">
            <option value="WHATSAPP">WhatsApp</option>
            <option value="EMAIL">Email</option>
            <option value="SMS">SMS</option>
          </select>
          <select name="audience" class="rounded-xl border border-gold-200 bg-white px-3.5 py-2.5 text-xs font-semibold">
            <option value="ALL_CUSTOMERS">All Customers</option>
            <option value="WISHLISTED">Wishlisted Customers</option>
            <option value="BUYERS">Repeat Buyers</option>
            <option value="SUBSCRIBERS">Newsletter Subscribers</option>
          </select>
        </div>
        <textarea name="message" required rows="3" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs">Namaste @{{name}}, enjoy our festive Mangalsutra collection with complimentary insured shipping!</textarea>
        <button class="w-full rounded-full bg-gold-600 py-3 text-xs font-bold uppercase tracking-widest text-white hover:bg-gold-700">➤ Dispatch Broadcast</button>
      </form>
    </div>

    {{-- Abandoned Carts --}}
    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl font-bold text-obsidian-900">Abandoned Carts ({{ $abandonedCarts->count() }})</h2>
      <p class="text-[11px] text-obsidian-700/60 mt-0.5">Schedule: Next Day (Day 1) &amp; Again After 3 Days (Day 3)</p>
      <div class="py-12 text-center text-xs text-obsidian-700/60">No abandoned carts right now.</div>
    </div>
  </div>

  {{-- Post-Delivery Review Reminders --}}
  <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
    <h2 class="font-serif text-2xl font-bold text-obsidian-900">☆ Post-Delivery Review Reminders ({{ $reviewReminders->count() }})</h2>
    <p class="text-[11px] text-obsidian-700/65 mt-0.5 mb-4">Orders delivered without a customer review yet (auto-flags after 7 days). Click “Send on WhatsApp” manually anytime!</p>
    @forelse($reviewReminders as $ord)
      <div class="flex flex-wrap items-center justify-between gap-2 border-t border-ivory-200 py-3 text-xs">
        <div>
          <p class="font-bold">{{ $ord->customer_name }} <span class="font-mono text-obsidian-700/60">({{ $ord->order_number }})</span></p>
          <p class="text-obsidian-700/65">{{ $ord->customer_phone }} • Delivered</p>
        </div>
        <a href="https://wa.me/{{ preg_replace('/\D/', '', $ord->customer_phone) }}?text={{ urlencode('Namaste ' . $ord->customer_name . '! Thank you for shopping with MIRAKI JEWELS. We would love your review for Order ' . $ord->order_number . '!') }}" target="_blank" class="rounded-full bg-emerald-600 px-4 py-1.5 text-[11px] font-bold text-white hover:bg-emerald-700">Send on WhatsApp</a>
      </div>
    @empty
      <p class="py-6 text-center text-xs text-obsidian-700/60">All delivered orders have been reviewed!</p>
    @endforelse
  </div>

  {{-- Notification Delivery Log --}}
  <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
    <h2 class="font-serif text-2xl font-bold text-obsidian-900 mb-4">Notification Delivery Log</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
          <tr>
            <th class="px-4 py-2.5">Channel</th>
            <th class="px-4 py-2.5">Event</th>
            <th class="px-4 py-2.5">Recipient</th>
            <th class="px-4 py-2.5">Message</th>
            <th class="px-4 py-2.5 text-center">Status</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-ivory-100">
          @forelse($logs as $log)
            <tr>
              <td class="px-4 py-3 font-bold">{{ $log->channel }}</td>
              <td class="px-4 py-3 text-[11px]">{{ $log->event_type }}</td>
              <td class="px-4 py-3 font-mono text-[11px]">{{ $log->recipient }}</td>
              <td class="px-4 py-3 max-w-sm truncate text-obsidian-700/80">{{ $log->body }}</td>
              <td class="px-4 py-3 text-center"><span class="rounded-full bg-gold-100 px-2.5 py-0.5 text-[10px] font-bold text-gold-900">{{ $log->status }}</span></td>
            </tr>
          @empty
            <tr><td colspan="5" class="px-4 py-8 text-center text-obsidian-700/60">No notifications logged yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
