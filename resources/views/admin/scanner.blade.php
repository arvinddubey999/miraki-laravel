@extends('layouts.admin')
@section('title', 'Barcode Gun Scanner')
@section('heading', 'Barcode / QR Gun Stock Manager')

@section('content')
<div class="grid gap-6 lg:grid-cols-2" x-data="scannerApp()">
  <div class="rounded-2xl border border-gold-300 bg-white p-6 shadow-sm">
    <h2 class="font-serif text-3xl font-bold mb-1">Scan Barcode or Paste SKU</h2>
    <p class="text-xs text-obsidian-700/70 mb-4">Point your USB barcode/QR gun at a product tag (or type/paste barcode/SKU and press Enter).</p>

    <div class="mb-4 flex gap-2">
      <button type="button" @click="mode = 'IN'" class="flex-1 rounded-xl py-2.5 text-xs font-bold" :class="mode === 'IN' ? 'bg-emerald-700 text-white' : 'border border-gold-300 bg-ivory-50'">+ Stock IN</button>
      <button type="button" @click="mode = 'OUT'" class="flex-1 rounded-xl py-2.5 text-xs font-bold" :class="mode === 'OUT' ? 'bg-rose-700 text-white' : 'border border-gold-300 bg-ivory-50'">− Stock OUT</button>
      <button type="button" @click="mode = 'SET'" class="flex-1 rounded-xl py-2.5 text-xs font-bold" :class="mode === 'SET' ? 'bg-obsidian-900 text-gold-200' : 'border border-gold-300 bg-ivory-50'">= Set Qty</button>
    </div>

    <div class="flex gap-2">
      <input x-model="code" @keydown.enter.prevent="adjust()" type="text" autofocus placeholder="Scan barcode or SKU..." class="flex-1 rounded-xl border-2 border-gold-400 px-4 py-3 text-sm font-mono font-bold focus:border-gold-600 focus:outline-none" />
      <input x-model.number="qty" type="number" min="1" class="w-20 rounded-xl border border-gold-300 px-3 py-3 text-center text-sm font-bold" />
      <button type="button" @click="adjust()" class="rounded-xl bg-obsidian-900 px-5 text-xs font-bold uppercase text-gold-200 hover:bg-gold-600 hover:text-white">Apply</button>
    </div>

    <div x-show="msg" x-cloak class="mt-4 rounded-xl px-4 py-3 text-xs font-bold" :class="ok ? 'bg-emerald-50 text-emerald-800 border border-emerald-300' : 'bg-rose-50 text-rose-800 border border-rose-300'" x-text="msg"></div>

    <div class="mt-5 space-y-1.5 max-h-56 overflow-y-auto">
      <template x-for="(log, i) in logs" :key="i">
        <div class="flex justify-between rounded-lg bg-ivory-50 px-3 py-2 text-xs">
          <span x-text="log.text" :class="log.ok ? 'text-emerald-800 font-semibold' : 'text-rose-700 font-semibold'"></span>
          <span class="text-obsidian-700/50" x-text="log.time"></span>
        </div>
      </template>
    </div>
  </div>

  <div class="rounded-2xl border border-gold-200 bg-white shadow-sm overflow-hidden">
    <div class="border-b border-ivory-200 px-5 py-3.5">
      <h2 class="font-serif text-2xl font-bold">Quick Reference Barcodes</h2>
    </div>
    <table class="w-full text-left text-xs">
      <thead class="bg-ivory-50 text-[10px] uppercase text-obsidian-700/70">
        <tr><th class="px-4 py-2">Product</th><th class="px-4 py-2">SKU</th><th class="px-4 py-2">Barcode</th><th class="px-4 py-2">Stock</th></tr>
      </thead>
      <tbody class="divide-y divide-ivory-100">
        @foreach($recentProducts as $rp)
          <tr>
            <td class="px-4 py-2 font-medium max-w-[160px] truncate">{{ $rp->name }}</td>
            <td class="px-4 py-2 font-mono">{{ $rp->sku }}</td>
            <td class="px-4 py-2"><button type="button" @click="code = '{{ $rp->barcode }}'" class="font-mono text-gold-700 underline">{{ $rp->barcode }}</button></td>
            <td class="px-4 py-2 font-bold">{{ $rp->stock_qty }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>

<script>
function scannerApp() {
  return {
    code: '', mode: 'IN', qty: 1, msg: '', ok: false, logs: [],
    async adjust() {
      if (!this.code.trim()) return;
      const res = await fetch('/admin/scanner/adjust', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
        body: JSON.stringify({ code: this.code.trim(), mode: this.mode, qty: this.qty })
      });
      const json = await res.json();
      this.ok = !!json.ok;
      this.msg = json.ok ? `✓ ${json.sku} (${json.product}) — New Stock: ${json.stock}` : (json.message || 'Not found');
      this.logs.unshift({ ok: this.ok, text: this.msg, time: new Date().toLocaleTimeString() });
      this.code = '';
    }
  }
}
</script>
@endsection
