@extends('layouts.admin')
@section('title', 'Payment Gateways & Transactions')
@section('heading', '💳 Payment Gateways & Transactions')

@section('content')
<div class="space-y-6">
  <p class="-mt-3 text-xs text-obsidian-700/70">Enable or disable Razorpay, Cashfree (₹0 Gateway Fee promotional offer), or COD. Enabled gateways sync automatically to checkout.</p>

  <form method="POST" action="{{ route('admin.payments.save') }}" class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
    @csrf
    <div class="grid gap-4 sm:grid-cols-3">
      <label class="flex items-start gap-3 rounded-xl border border-gold-200 bg-ivory-50 p-4 cursor-pointer">
        <input type="checkbox" name="cashfree_enabled" value="1" {{ !empty($gateways['cashfree_enabled']) ? 'checked' : '' }} class="mt-1 h-4 w-4 accent-gold-600" />
        <div>
          <p class="text-sm font-bold text-obsidian-900">Cashfree Payments</p>
          <p class="text-[11px] text-obsidian-700/70">₹0 Gateway Fee promotional offer (Default)</p>
        </div>
      </label>
      <label class="flex items-start gap-3 rounded-xl border border-gold-200 bg-ivory-50 p-4 cursor-pointer">
        <input type="checkbox" name="razorpay_enabled" value="1" {{ !empty($gateways['razorpay_enabled']) ? 'checked' : '' }} class="mt-1 h-4 w-4 accent-gold-600" />
        <div>
          <p class="text-sm font-bold text-obsidian-900">Razorpay</p>
          <p class="text-[11px] text-obsidian-700/70">UPI, Cards, NetBanking &amp; Wallets</p>
        </div>
      </label>
      <label class="flex items-start gap-3 rounded-xl border border-gold-200 bg-ivory-50 p-4 cursor-pointer">
        <input type="checkbox" name="cod_enabled" value="1" {{ !empty($gateways['cod_enabled']) ? 'checked' : '' }} class="mt-1 h-4 w-4 accent-gold-600" />
        <div>
          <p class="text-sm font-bold text-obsidian-900">Cash on Delivery (COD)</p>
          <p class="text-[11px] text-obsidian-700/70">Pay on doorstep across serviceable pincodes</p>
        </div>
      </label>
    </div>
    <button class="mt-4 rounded-full bg-obsidian-950 px-7 py-2.5 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Save Gateway Settings</button>
  </form>

  {{-- Payment Transaction Ledger (SS 9) --}}
  <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
    <h2 class="font-serif text-2xl font-bold text-obsidian-900 mb-4">Payment Transaction Ledger</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
          <tr>
            <th class="px-4 py-3">Transaction / Gateway ID</th>
            <th class="px-4 py-3">Order</th>
            <th class="px-4 py-3">Provider</th>
            <th class="px-4 py-3 text-right">Amount</th>
            <th class="px-4 py-3 text-center">Status</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-ivory-100">
          @forelse($transactions as $tx)
            <tr>
              <td class="px-4 py-3 font-mono text-[11px]">{{ $tx->gateway_payment_id ?: ($tx->gateway_order_id ?: 'COD-' . $tx->order_number) }}</td>
              <td class="px-4 py-3 font-mono font-bold">{{ $tx->order_number }}</td>
              <td class="px-4 py-3 font-semibold">{{ $tx->payment_method }}</td>
              <td class="px-4 py-3 text-right font-bold">₹{{ number_format($tx->grand_total, 2) }}</td>
              <td class="px-4 py-3 text-center">
                <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $tx->payment_status === 'PAID' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $tx->payment_status }}</span>
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="px-4 py-8 text-center text-obsidian-700/60">No payment transactions yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
