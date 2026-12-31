@extends('layouts.admin')
@section('title', 'Barcode & QR Packaging Studio')
@section('heading', '🏷 Barcode & QR Packaging Studio')

@section('content')
<style>
  @media print {
    aside, header, .no-print { display: none !important; }
    main { padding: 0 !important; }
    body { background: #fff !important; }
    .print-grid { gap: 8px !important; }
    .label-card { break-inside: avoid; page-break-inside: avoid; border-color: #cbd5e1 !important; }
  }
</style>

@php
  $labelProducts = $products->map(fn ($p) => [
      'id' => $p->id,
      'sku' => $p->sku,
      'barcode' => $p->barcode ?: $p->sku,
      'name' => $p->name,
      'slug' => $p->slug,
      'category' => $p->category?->name ?? 'Jewellery',
      'category_slug' => $p->category?->slug ?? '',
      'price' => (float) $p->selling_price,
      'mrp' => (float) $p->mrp,
      'material' => $p->material_text ?: 'Anti-Tarnish • Skin Safe',
  ])->values();
@endphp

<div x-data="labelsStudio(@js($labelProducts))" x-init="init()" class="space-y-5">
  {{-- Header Bar --}}
  <div class="no-print flex flex-wrap items-center justify-between gap-3">
    <p class="-mt-3 text-xs text-obsidian-700/70">Generate scannable Code-128 barcodes &amp; QR codes tailored for Anti-Tarnish online jewellery boxes, velvet tags &amp; outer packaging.</p>
    <button type="button" @click="window.print()" :disabled="totalLabels() === 0" class="rounded-full bg-obsidian-950 px-6 py-2.5 text-xs font-bold uppercase tracking-wider text-gold-200 hover:bg-gold-600 hover:text-white disabled:opacity-40">
      🖨 Print <span x-text="totalLabels()"></span> Label(s)
    </button>
  </div>

  {{-- Studio Controls --}}
  <div class="no-print rounded-2xl border border-gold-200 bg-white p-5 shadow-sm space-y-4">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/75">Label Template (Size)</label>
        <select x-model="template" class="w-full rounded-xl border border-gold-300 bg-ivory-50 px-3 py-2 text-xs font-semibold">
          <option value="compact">Compact Counter Tag (4 / row)</option>
          <option value="box">Jewellery Box Sticker (2 / row — Barcode + QR)</option>
          <option value="a4">A4 Grid Sheet (3 Columns)</option>
        </select>
      </div>
      <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/75">Copies Per SKU</label>
        <input type="number" min="1" max="100" x-model.number="copies" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs font-bold" />
      </div>
      <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/75">Filter By Category</label>
        <select x-model="categoryFilter" class="w-full rounded-xl border border-gold-300 bg-ivory-50 px-3 py-2 text-xs font-semibold">
          <option value="">All Categories</option>
          @foreach($categories as $cat)
            <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/75">Search SKU / Name</label>
        <input type="text" x-model="search" placeholder="Search SKU or name..." class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" />
      </div>
    </div>

    {{-- What to Show Checkboxes --}}
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ivory-200 pt-3">
      <div class="flex flex-wrap gap-4 text-xs font-semibold text-obsidian-800">
        <label class="flex items-center gap-1.5"><input type="checkbox" x-model="opts.barcode" class="accent-gold-600" /> Code-128 Barcode</label>
        <label class="flex items-center gap-1.5"><input type="checkbox" x-model="opts.qr" class="accent-gold-600" /> QR Code (Verify Link)</label>
        <label class="flex items-center gap-1.5"><input type="checkbox" x-model="opts.price" class="accent-gold-600" /> Show Price</label>
        <label class="flex items-center gap-1.5"><input type="checkbox" x-model="opts.mrp" class="accent-gold-600" /> Show MRP</label>
        <label class="flex items-center gap-1.5"><input type="checkbox" x-model="opts.sku" class="accent-gold-600" /> Show SKU</label>
        <label class="flex items-center gap-1.5"><input type="checkbox" x-model="opts.category" class="accent-gold-600" /> Show Category</label>
        <label class="flex items-center gap-1.5"><input type="checkbox" x-model="opts.material" class="accent-gold-600" /> Show Finish/Material</label>
      </div>
      <div class="flex items-center gap-3 text-xs font-bold">
        <button type="button" @click="selectFiltered()" class="text-gold-700 hover:underline">Select Filtered</button>
        <button type="button" @click="selectedIds = []" class="text-rose-700 hover:underline">Clear All</button>
      </div>
    </div>

    {{-- Scalable Filterable Product Selection Table (handles 100s of products cleanly!) --}}
    <div class="max-h-56 overflow-y-auto rounded-xl border border-ivory-200">
      <table class="w-full text-left text-xs">
        <thead class="sticky top-0 bg-ivory-100 text-[10px] uppercase tracking-wider text-obsidian-700/70">
          <tr>
            <th class="px-3 py-2 w-10">Pick</th>
            <th class="px-3 py-2">SKU</th>
            <th class="px-3 py-2">Product Name</th>
            <th class="px-3 py-2">Category</th>
            <th class="px-3 py-2 text-right">Price</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-ivory-100">
          <template x-for="p in filteredProducts()" :key="p.id">
            <tr @click="toggle(p.id)" class="cursor-pointer hover:bg-gold-50/60" :class="selectedIds.includes(p.id) ? 'bg-gold-50' : ''">
              <td class="px-3 py-2"><input type="checkbox" :checked="selectedIds.includes(p.id)" class="accent-obsidian-950" /></td>
              <td class="px-3 py-2 font-mono font-bold" x-text="p.sku"></td>
              <td class="px-3 py-2 font-medium" x-text="p.name"></td>
              <td class="px-3 py-2 text-obsidian-700/70" x-text="p.category"></td>
              <td class="px-3 py-2 text-right font-bold" x-text="'₹' + Number(p.price).toLocaleString('en-IN')"></td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
  </div>

  {{-- Printable Labels Grid (NO Gross/Net gold weight, NO HUID/HSN!) --}}
  <div class="print-grid grid gap-4"
       :class="template === 'box' ? 'grid-cols-1 md:grid-cols-2' : (template === 'a4' ? 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4')">
    <template x-for="(item, li) in expandedLabels()" :key="item.id + '-' + li">
      <div class="label-card flex flex-col justify-between rounded-2xl border border-dashed border-gold-400 bg-white p-4 shadow-sm">
        <div class="flex items-start justify-between gap-2">
          <div class="flex items-center gap-2 min-w-0">
            <img src="/brand/meraqi-monogram.png" alt="M" class="h-7 w-7 rounded-full bg-obsidian-950 p-1 object-contain shrink-0" />
            <div class="min-w-0 leading-tight">
              <p class="font-serif text-xs font-bold tracking-[0.14em] text-obsidian-900">MIRAKI JEWELS</p>
              <p x-show="opts.category" class="text-[9px] font-semibold uppercase tracking-wider text-gold-700 truncate" x-text="item.category"></p>
            </div>
          </div>
          <div class="text-right shrink-0" x-show="opts.price">
            <p class="text-sm font-extrabold text-obsidian-900" x-text="'₹' + Number(item.price).toLocaleString('en-IN')"></p>
            <p x-show="opts.mrp && item.mrp > item.price" class="text-[9px] text-obsidian-700/50 line-through" x-text="'MRP ₹' + Number(item.mrp).toLocaleString('en-IN')"></p>
          </div>
        </div>

        <div class="my-2">
          <p class="text-[11px] font-bold text-obsidian-900 line-clamp-2 leading-snug" x-text="item.name"></p>
          <p class="mt-0.5 text-[9px] text-obsidian-700/70" x-show="opts.sku || opts.material">
            <span x-show="opts.sku" class="font-mono font-semibold" x-text="'SKU: ' + item.sku"></span>
            <span x-show="opts.sku && opts.material"> • </span>
            <span x-show="opts.material" x-text="item.material"></span>
          </p>
        </div>

        <div class="flex items-end justify-between gap-2 pt-1">
          <div x-show="opts.barcode" class="flex-1 min-w-0 overflow-hidden">
            <svg class="jsbarcode h-10 w-full" :data-value="item.barcode"></svg>
          </div>
          <div x-show="opts.qr" class="text-center shrink-0">
            <img :src="'https://api.qrserver.com/v1/create-qr-code/?size=72x72&data=' + encodeURIComponent(window.location.origin + '/products/' + item.slug)" class="h-12 w-12 rounded border border-ivory-200" alt="QR" />
            <p class="text-[7px] font-bold uppercase tracking-wider text-obsidian-700/60 mt-0.5">Scan Verify</p>
          </div>
        </div>
      </div>
    </template>
  </div>

  <div x-show="expandedLabels().length === 0" class="rounded-2xl border border-gold-200 bg-white p-12 text-center text-xs text-obsidian-700/60">
    Select one or more products above to preview &amp; print labels.
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
function labelsStudio(products) {
  return {
    products,
    template: 'compact',
    copies: 1,
    categoryFilter: '',
    search: '',
    selectedIds: products.slice(0, 6).map(p => p.id),
    opts: { barcode: true, qr: true, price: true, mrp: false, sku: true, category: true, material: true },
    init() {
      this.$watch('selectedIds', () => this.$nextTick(() => this.renderBarcodes()));
      this.$watch('copies', () => this.$nextTick(() => this.renderBarcodes()));
      this.$watch('template', () => this.$nextTick(() => this.renderBarcodes()));
      this.$watch('opts.barcode', () => this.$nextTick(() => this.renderBarcodes()));
      this.$nextTick(() => this.renderBarcodes());
    },
    filteredProducts() {
      const term = (this.search || '').trim().toLowerCase();
      return this.products.filter(p => {
        if (this.categoryFilter && p.category_slug !== this.categoryFilter) return false;
        if (term && !p.name.toLowerCase().includes(term) && !p.sku.toLowerCase().includes(term)) return false;
        return true;
      });
    },
    toggle(id) {
      if (this.selectedIds.includes(id)) this.selectedIds = this.selectedIds.filter(x => x !== id);
      else this.selectedIds.push(id);
    },
    selectFiltered() {
      const ids = this.filteredProducts().map(p => p.id);
      this.selectedIds = Array.from(new Set([...this.selectedIds, ...ids]));
    },
    expandedLabels() {
      const c = Math.max(1, Number(this.copies || 1));
      const out = [];
      this.products.filter(p => this.selectedIds.includes(p.id)).forEach(p => {
        for (let i = 0; i < c; i++) out.push(p);
      });
      return out;
    },
    totalLabels() { return this.expandedLabels().length; },
    renderBarcodes() {
      if (typeof JsBarcode === 'undefined') return;
      document.querySelectorAll('svg.jsbarcode').forEach(el => {
        const val = el.getAttribute('data-value') || '000000';
        try {
          JsBarcode(el, val, { format: 'CODE128', width: 1.4, height: 34, displayValue: true, fontSize: 10, margin: 0 });
        } catch (e) {}
      });
    }
  }
}
</script>
@endsection
