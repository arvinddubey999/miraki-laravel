@extends('layouts.admin')
@section('title', 'Sales & GST Tax Reports')
@section('heading', '📊 Sales & GST Tax Reports')

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <p class="-mt-3 text-xs text-obsidian-700/70">CGST / SGST / IGST breakdown and HSN 7113 summary ready for GSTR-1 filing.</p>
    <a href="{{ route('admin.reports.export') }}" class="inline-flex items-center gap-2 rounded-full bg-obsidian-950 px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-gold-200 hover:bg-gold-600 hover:text-white">
      ↓ Export Excel (.CSV)
    </a>
  </div>

  {{-- 5 KPI Cards (SS 8) --}}
  <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
    <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
      <p class="text-[10px] font-bold uppercase tracking-wider text-obsidian-700/65">Taxable Value</p>
      <p class="mt-1.5 font-sans text-2xl font-extrabold text-obsidian-900">₹{{ number_format($summary['taxable'], 0) }}</p>
    </div>
    <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
      <p class="text-[10px] font-bold uppercase tracking-wider text-obsidian-700/65">CGST (1.5%)</p>
      <p class="mt-1.5 font-sans text-2xl font-extrabold text-obsidian-900">₹{{ number_format($summary['cgst'], 0) }}</p>
    </div>
    <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
      <p class="text-[10px] font-bold uppercase tracking-wider text-obsidian-700/65">SGST (1.5%)</p>
      <p class="mt-1.5 font-sans text-2xl font-extrabold text-obsidian-900">₹{{ number_format($summary['sgst'], 0) }}</p>
    </div>
    <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
      <p class="text-[10px] font-bold uppercase tracking-wider text-obsidian-700/65">IGST (3.0%)</p>
      <p class="mt-1.5 font-sans text-2xl font-extrabold text-obsidian-900">₹{{ number_format($summary['igst'], 0) }}</p>
    </div>
    <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
      <p class="text-[10px] font-bold uppercase tracking-wider text-obsidian-700/65">Gross Sales</p>
      <p class="mt-1.5 font-sans text-2xl font-extrabold text-obsidian-900">₹{{ number_format($summary['gross'], 0) }}</p>
    </div>
  </div>

  {{-- HSN Summary (GSTR-1 Table 12) --}}
  <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
    <h2 class="font-serif text-2xl font-bold text-obsidian-900 mb-4">HSN Summary (GSTR-1 Table 12)</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
          <tr>
            <th class="px-4 py-3">HSN Code</th>
            <th class="px-4 py-3 text-center">Qty</th>
            <th class="px-4 py-3 text-right">Taxable Value</th>
            <th class="px-4 py-3 text-right">CGST</th>
            <th class="px-4 py-3 text-right">SGST</th>
            <th class="px-4 py-3 text-right">IGST</th>
            <th class="px-4 py-3 text-right">Total</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-ivory-100">
          @forelse($hsnRows as $r)
            <tr>
              <td class="px-4 py-3 font-mono font-bold">{{ $r->hsn_code }}</td>
              <td class="px-4 py-3 text-center">{{ $r->qty }}</td>
              <td class="px-4 py-3 text-right">₹{{ number_format($r->taxable, 0) }}</td>
              <td class="px-4 py-3 text-right">₹{{ number_format($r->cgst, 0) }}</td>
              <td class="px-4 py-3 text-right">₹{{ number_format($r->sgst, 0) }}</td>
              <td class="px-4 py-3 text-right">₹{{ number_format($r->igst, 0) }}</td>
              <td class="px-4 py-3 text-right font-bold">₹{{ number_format($r->total, 0) }}</td>
            </tr>
          @empty
            <tr><td colspan="7" class="px-4 py-8 text-center text-obsidian-700/60">No taxable sales recorded yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
