@extends('layouts.admin')
@section('title', 'Accounting, GST & CA Return Pack')
@section('heading', '🧾 Accounting, GST & CA Return Pack')

@section('content')
<div class="space-y-6" x-data="{ tab: 'gst' }">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <p class="-mt-3 text-xs text-obsidian-700/70">Complete jewellery accounting: Day Book, P&amp;L, GST Summary, GSTR-1 &amp; one-click CA filing bundle.</p>
    <div class="flex flex-wrap gap-2">
      <a href="{{ route('admin.accounting.export', ['format' => 'csv']) }}" class="rounded-full bg-obsidian-950 px-4 py-2 text-[11px] font-bold uppercase tracking-wider text-gold-200 hover:bg-gold-600 hover:text-white">📄 CA GST Pack (CSV)</a>
      <a href="{{ route('admin.accounting.export', ['format' => 'json']) }}" class="rounded-full border border-gold-400 bg-white px-4 py-2 text-[11px] font-bold hover:bg-gold-50">GSTR-1 JSON</a>
      <a href="{{ route('admin.accounting.export', ['format' => 'tally']) }}" class="rounded-full border border-gold-400 bg-white px-4 py-2 text-[11px] font-bold hover:bg-gold-50">↓ Tally CSV</a>
    </div>
  </div>

  {{-- Filing Period Bar (SS 15) --}}
  <form method="GET" action="{{ route('admin.accounting') }}" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gold-200 bg-white p-4 shadow-sm">
    <div class="flex flex-wrap items-center gap-2">
      <span class="text-[10px] font-bold uppercase tracking-wider text-obsidian-700/65 mr-1">Filing Period:</span>
      <a href="{{ route('admin.accounting', ['period' => 'month']) }}" class="rounded-full px-3.5 py-1 text-xs font-bold {{ $period === 'month' ? 'bg-obsidian-950 text-gold-200' : 'border border-gold-300 hover:bg-gold-50' }}">This Month</a>
      <a href="{{ route('admin.accounting', ['period' => 'fy']) }}" class="rounded-full px-3.5 py-1 text-xs font-bold {{ $period === 'fy' ? 'bg-obsidian-950 text-gold-200' : 'border border-gold-300 hover:bg-gold-50' }}">FY {{ now()->month >= 4 ? now()->year . '-' . now()->addYear()->format('y') : (now()->year - 1) . '-' . now()->format('y') }}</a>
      <a href="{{ route('admin.accounting', ['period' => 'all']) }}" class="rounded-full px-3.5 py-1 text-xs font-bold {{ $period === 'all' ? 'bg-obsidian-950 text-gold-200' : 'border border-gold-300 hover:bg-gold-50' }}">All Time</a>
    </div>
    <div class="flex flex-wrap items-center gap-2 text-xs">
      <input type="hidden" name="period" value="custom" />
      <input type="date" name="from" value="{{ $from }}" class="rounded-lg border border-gold-200 px-2.5 py-1.5" />
      <span class="text-obsidian-700/50">to</span>
      <input type="date" name="to" value="{{ $to }}" class="rounded-lg border border-gold-200 px-2.5 py-1.5" />
      <button class="rounded-full bg-gold-600 px-4 py-1.5 text-xs font-bold text-white hover:bg-gold-700">Apply</button>
    </div>
  </form>

  {{-- 6 KPI Cards (SS 15) --}}
  <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
    <div class="rounded-2xl border border-gold-200 bg-white p-4 shadow-sm">
      <p class="text-[9px] font-bold uppercase tracking-wider text-obsidian-700/60">Gross Sales</p>
      <p class="mt-1 text-xl font-extrabold text-obsidian-900">₹{{ number_format($summary['gross'], 0) }}</p>
      <p class="text-[10px] text-obsidian-700/55">Online + POS</p>
    </div>
    <div class="rounded-2xl border border-gold-200 bg-white p-4 shadow-sm">
      <p class="text-[9px] font-bold uppercase tracking-wider text-obsidian-700/60">Output GST</p>
      <p class="mt-1 text-xl font-extrabold text-obsidian-900">₹{{ number_format($summary['output_gst'], 0) }}</p>
      <p class="text-[10px] text-obsidian-700/55">Sales Tax Liability</p>
    </div>
    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 shadow-sm">
      <p class="text-[9px] font-bold uppercase tracking-wider text-emerald-800">Input ITC</p>
      <p class="mt-1 text-xl font-extrabold text-emerald-900">₹{{ number_format($summary['input_itc'], 0) }}</p>
      <p class="text-[10px] text-emerald-700">Purchases + Exp.</p>
    </div>
    <div class="rounded-2xl bg-obsidian-950 p-4 text-white shadow-sm">
      <p class="text-[9px] font-bold uppercase tracking-wider text-gold-300">Net GST Payable</p>
      <p class="mt-1 text-xl font-extrabold">₹{{ number_format($summary['net_gst'], 0) }}</p>
      <p class="text-[10px] text-ivory-200/70">Output minus ITC</p>
    </div>
    <div class="rounded-2xl border border-gold-200 bg-white p-4 shadow-sm">
      <p class="text-[9px] font-bold uppercase tracking-wider text-obsidian-700/60">Expenses &amp; Bills</p>
      <p class="mt-1 text-xl font-extrabold text-obsidian-900">₹{{ number_format($summary['expenses'], 0) }}</p>
      <p class="text-[10px] text-obsidian-700/55">0 Bills</p>
    </div>
    <div class="rounded-2xl border border-gold-200 bg-white p-4 shadow-sm">
      <p class="text-[9px] font-bold uppercase tracking-wider text-obsidian-700/60">Est. Net Profit</p>
      <p class="mt-1 text-xl font-extrabold text-obsidian-900">₹{{ number_format($summary['net_profit'], 0) }}</p>
      <p class="text-[10px] text-obsidian-700/55">Ex-Tax Margin</p>
    </div>
  </div>

  {{-- Tabs --}}
  <div class="flex flex-wrap gap-2">
    <button type="button" @click="tab = 'gst'" :class="tab === 'gst' ? 'bg-obsidian-950 text-gold-200' : 'bg-white border border-gold-300 text-obsidian-800'" class="rounded-full px-4 py-2 text-xs font-bold">CA GST Reconciliation &amp; GSTR-1</button>
    <button type="button" @click="tab = 'daybook'" :class="tab === 'daybook' ? 'bg-obsidian-950 text-gold-200' : 'bg-white border border-gold-300 text-obsidian-800'" class="rounded-full px-4 py-2 text-xs font-bold">Day Book (Ledger)</button>
  </div>

  {{-- Tab 1: GSTR-3B + Table 13 + Table 12 --}}
  <div x-show="tab === 'gst'" class="space-y-6">
    <div class="grid gap-6 lg:grid-cols-2">
      <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm text-xs space-y-2.5">
        <h2 class="font-serif text-2xl font-bold text-obsidian-900 mb-3">GSTR-3B Summary (Output vs ITC)</h2>
        <div class="flex justify-between"><span>Output CGST (1.5%)</span><strong>₹{{ number_format($summary['cgst'], 0) }}</strong></div>
        <div class="flex justify-between"><span>Output SGST (1.5%)</span><strong>₹{{ number_format($summary['sgst'], 0) }}</strong></div>
        <div class="flex justify-between"><span>Output IGST (3.0%)</span><strong>₹{{ number_format($summary['igst'], 0) }}</strong></div>
        <div class="flex justify-between border-t border-ivory-200 pt-2"><strong>Total Output Tax</strong><strong>₹{{ number_format($summary['output_gst'], 0) }}</strong></div>
        <div class="flex justify-between text-emerald-700"><span>Less: Input Tax Credit (Purchases)</span><span>−₹0</span></div>
        <div class="flex justify-between text-emerald-700"><span>Less: Input Tax Credit (Expenses)</span><span>−₹0</span></div>
        <div class="flex justify-between border-t border-gold-300 pt-2 text-sm font-extrabold"><span>Net GST Payable</span><span>₹{{ number_format($summary['net_gst'], 0) }}</span></div>
      </div>

      <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm text-xs space-y-2.5">
        <h2 class="font-serif text-2xl font-bold text-obsidian-900 mb-3">GSTR-1 Table 13 — Document Series</h2>
        <div class="flex justify-between"><span>From Invoice #</span><strong class="font-mono">{{ $summary['from_invoice'] }}</strong></div>
        <div class="flex justify-between"><span>To Invoice #</span><strong class="font-mono">{{ $summary['to_invoice'] }}</strong></div>
        <div class="flex justify-between"><span>Total Issued</span><strong>{{ $summary['total_issued'] }}</strong></div>
        <div class="flex justify-between text-rose-700"><span>Cancelled</span><strong>{{ $summary['cancelled'] }}</strong></div>
        <div class="flex justify-between border-t border-ivory-200 pt-2"><strong>Net Valid Invoices</strong><strong>{{ $summary['total_issued'] }}</strong></div>
        <div class="flex justify-between"><span>B2B Invoices (with GSTIN)</span><strong>{{ $summary['b2b_count'] }}</strong></div>
      </div>
    </div>

    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl font-bold text-obsidian-900 mb-4">GSTR-1 Table 12 — HSN Summary</h2>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
            <tr>
              <th class="px-4 py-2.5">HSN</th>
              <th class="px-4 py-2.5">Description</th>
              <th class="px-4 py-2.5 text-center">Qty</th>
              <th class="px-4 py-2.5 text-right">Taxable</th>
              <th class="px-4 py-2.5 text-right">CGST</th>
              <th class="px-4 py-2.5 text-right">SGST</th>
              <th class="px-4 py-2.5 text-right">IGST</th>
              <th class="px-4 py-2.5 text-right">Total</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-ivory-100">
            @forelse($hsnRows as $r)
              <tr>
                <td class="px-4 py-3 font-mono font-bold">{{ $r->hsn_code }}</td>
                <td class="px-4 py-3">Fashion / Imitation Jewellery</td>
                <td class="px-4 py-3 text-center">{{ $r->qty }}</td>
                <td class="px-4 py-3 text-right">₹{{ number_format($r->taxable, 0) }}</td>
                <td class="px-4 py-3 text-right">₹{{ number_format($r->cgst, 0) }}</td>
                <td class="px-4 py-3 text-right">₹{{ number_format($r->sgst, 0) }}</td>
                <td class="px-4 py-3 text-right">₹{{ number_format($r->igst, 0) }}</td>
                <td class="px-4 py-3 text-right font-bold">₹{{ number_format($r->total, 0) }}</td>
              </tr>
            @empty
              <tr><td colspan="8" class="px-4 py-8 text-center text-obsidian-700/60">No GST invoices in this period.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  {{-- Tab 2: Day Book Ledger --}}
  <div x-show="tab === 'daybook'" x-cloak class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
    <h2 class="font-serif text-2xl font-bold text-obsidian-900 mb-4">Day Book (Sales Ledger)</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
          <tr>
            <th class="px-4 py-2.5">Date</th>
            <th class="px-4 py-2.5">Invoice #</th>
            <th class="px-4 py-2.5">Customer</th>
            <th class="px-4 py-2.5">Mode</th>
            <th class="px-4 py-2.5 text-right">Taxable</th>
            <th class="px-4 py-2.5 text-right">GST</th>
            <th class="px-4 py-2.5 text-right">Total</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-ivory-100">
          @forelse($orders as $o)
            <tr>
              <td class="px-4 py-2.5">{{ $o->created_at->format('d M Y') }}</td>
              <td class="px-4 py-2.5 font-mono font-bold">{{ $o->invoice_number }}</td>
              <td class="px-4 py-2.5">{{ $o->customer_name }}</td>
              <td class="px-4 py-2.5">{{ $o->payment_method }}</td>
              <td class="px-4 py-2.5 text-right">₹{{ number_format($o->taxable_amount, 0) }}</td>
              <td class="px-4 py-2.5 text-right">₹{{ number_format($o->total_tax_amount, 0) }}</td>
              <td class="px-4 py-2.5 text-right font-bold">₹{{ number_format($o->grand_total, 0) }}</td>
            </tr>
          @empty
            <tr><td colspan="7" class="px-4 py-8 text-center text-obsidian-700/60">No ledger entries yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
