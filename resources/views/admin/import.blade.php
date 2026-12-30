@extends('layouts.admin')
@section('title', 'Bulk Excel & Image Import')
@section('heading', 'Bulk Excel & SKU Media Import')

@section('content')
<div class="grid gap-6 lg:grid-cols-2">
  {{-- Step 1: Excel Import --}}
  <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
    <span class="rounded-full bg-gold-100 px-3 py-1 text-[10px] font-bold uppercase text-gold-800">Step 1</span>
    <h2 class="mt-2 font-serif text-3xl font-bold">Upload Products Excel Sheet</h2>
    <p class="mt-1 text-xs text-obsidian-700/75">Exact same format as before: <code>name, sku, category, metalType, purity, Sr. No., fixedSellingPrice, fixedMrp, gstPercent, stockQty, isBestSeller, isNewArrival, tags, imageUrls, videoUrl, shortDesc</code>.</p>
    <p class="mt-1 text-[11px] text-obsidian-700/65"><code>Sr. No.</code> accepts decimals and blank/null values. Products with price 0 are safely saved as Draft.</p>

    <div class="mt-4">
      <a href="{{ route('admin.import.template') }}" class="inline-block rounded-full border border-gold-400 bg-gold-50 px-5 py-2 text-xs font-bold text-obsidian-900 hover:bg-gold-200">⬇ Download Excel Template (.xlsx)</a>
    </div>

    <form method="POST" action="{{ route('admin.import.excel') }}" enctype="multipart/form-data" class="mt-5 space-y-3">
      @csrf
      <input type="file" name="file" required accept=".xlsx,.xls,.csv" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" />
      <button class="w-full rounded-full bg-obsidian-900 py-3 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Import Excel Sheet</button>
    </form>

    @if($res = session('excelResult'))
      <div class="mt-4 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-xs">
        <p class="font-bold text-emerald-900">Created: {{ $res['created'] ?? 0 }} • Updated: {{ $res['updated'] ?? 0 }} • Errors: {{ count($res['errors'] ?? []) }}</p>
        @if(!empty($res['errors']))
          <ul class="mt-2 max-h-40 overflow-y-auto list-disc pl-4 text-rose-700 space-y-1">
            @foreach($res['errors'] as $err)
              <li>{{ is_array($err) ? ('Row ' . ($err['row'] ?? '?') . ': ' . ($err['reason'] ?? json_encode($err))) : $err }}</li>
            @endforeach
          </ul>
        @endif
      </div>
    @endif
  </div>

  {{-- Step 2: Bulk SKU Images & Videos --}}
  <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
    <span class="rounded-full bg-gold-100 px-3 py-1 text-[10px] font-bold uppercase text-gold-800">Step 2</span>
    <h2 class="mt-2 font-serif text-3xl font-bold">Bulk Upload Images &amp; Videos by SKU</h2>
    <p class="mt-1 text-xs text-obsidian-700/75">Name your files by SKU: <code>MJ-SS-RG-5002.jpg</code>, <code>MJ-SS-RG-5002-1.jpg</code>, <code>MJ-SS-RG-5002-2.jpg</code>, <code>MJ-SS-RG-5002_2.jpg</code>, <code>MJ-SS-RG-5002 (2).jpg</code>, or videos <code>.mp4/.webm</code>.</p>

    <form method="POST" action="{{ route('admin.import.images') }}" enctype="multipart/form-data" class="mt-5 space-y-3">
      @csrf
      <input type="file" name="files[]" multiple required accept="image/*,video/mp4,video/webm" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" />
      <button class="w-full rounded-full bg-obsidian-900 py-3 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Upload &amp; Match Media</button>
    </form>

    @if($ires = session('imgResult'))
      @php
        $matchedList = is_array($ires['matched'] ?? null) ? $ires['matched'] : [];
        $matchedCount = $ires['uploadedCount'] ?? count($matchedList);
      @endphp
      <div class="mt-4 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-xs space-y-2">
        <p class="font-bold text-emerald-900">Uploaded &amp; Matched: {{ $matchedCount }}</p>
        @if(!empty($matchedList))
          <ul class="max-h-40 overflow-y-auto list-disc pl-4 text-emerald-800 space-y-0.5">
            @foreach($matchedList as $m)
              <li>{{ is_array($m) ? (($m['file'] ?? '') . ' → ' . ($m['sku'] ?? '') . ' (' . ($m['type'] ?? 'IMAGE') . ')') : $m }}</li>
            @endforeach
          </ul>
        @endif
        @if(!empty($ires['unmatched']))
          <p class="mt-1 text-rose-700">Unmatched files: {{ is_array($ires['unmatched']) ? implode(', ', $ires['unmatched']) : $ires['unmatched'] }}</p>
        @endif
      </div>
    @endif
  </div>
</div>
@endsection
