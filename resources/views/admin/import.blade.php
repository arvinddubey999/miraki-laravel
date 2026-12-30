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

  {{-- Step 2: Chunked Bulk SKU Images & Videos (Uploads 52, 100, 300+ files cleanly in batches of 5!) --}}
  <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm" x-data="bulkMediaUploader()">
    <span class="rounded-full bg-gold-100 px-3 py-1 text-[10px] font-bold uppercase text-gold-800">Step 2</span>
    <h2 class="mt-2 font-serif text-3xl font-bold">Bulk Upload Images &amp; Videos by SKU</h2>
    <p class="mt-1 text-xs text-obsidian-700/75">Select <strong>any number of images (50, 100, 200+)</strong> — they upload automatically in fast batches of 5 so Hostinger never cuts off at 20!</p>
    <p class="mt-1 text-[11px] text-obsidian-700/65">Re-uploading the same SKU filename (e.g. <code>MJ-SS-RG-5002.jpg</code>, <code>-1.jpg</code>, <code>-2.jpg</code>, <code>_2.jpg</code>, <code>(2).jpg</code>) cleanly <strong>updates/replaces</strong> that image slot instead of duplicating.</p>

    <div class="mt-5 space-y-3">
      <input type="file" x-ref="fileInput" @change="onSelect($event)" multiple accept="image/*,video/mp4,video/webm" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" />
      <p x-show="selectedCount > 0 && !uploading" class="text-[11px] font-semibold text-obsidian-700">Selected: <span x-text="selectedCount"></span> file(s)</p>

      <button type="button" @click="startUpload()" :disabled="uploading || selectedCount === 0" class="w-full rounded-full bg-obsidian-900 py-3 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white disabled:opacity-50">
        <span x-text="uploading ? ('Uploading ' + doneCount + ' / ' + totalCount + '...') : 'Upload & Match All Media'"></span>
      </button>
    </div>

    {{-- Progress Bar --}}
    <div x-show="uploading || doneCount > 0" x-cloak class="mt-4">
      <div class="h-2.5 w-full overflow-hidden rounded-full bg-ivory-200">
        <div class="h-full bg-emerald-600 transition-all duration-300" :style="'width:' + (totalCount ? Math.round((doneCount / totalCount) * 100) : 0) + '%'"></div>
      </div>
      <p class="mt-1 text-[11px] font-semibold text-obsidian-700" x-text="doneCount + ' of ' + totalCount + ' processed (' + (totalCount ? Math.round((doneCount / totalCount) * 100) : 0) + '%)'"></p>
    </div>

    {{-- Live Batch Result Summary --}}
    <div x-show="finished" x-cloak class="mt-4 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-xs space-y-2">
      <p class="font-bold text-emerald-900">
        Uploaded / Updated: <span x-text="matched.length"></span> • Unmatched: <span x-text="unmatched.length"></span>
        <span x-show="errors.length > 0" class="text-rose-700"> • Errors: <span x-text="errors.length"></span></span>
      </p>
      <ul x-show="matched.length > 0" class="max-h-40 overflow-y-auto list-disc pl-4 text-emerald-800 space-y-0.5">
        <template x-for="(m, idx) in matched" :key="idx">
          <li x-text="m.file + ' → ' + m.sku + ' (' + m.type + ')'"></li>
        </template>
      </ul>
      <p x-show="unmatched.length > 0" class="text-rose-700">
        <strong>Unmatched files:</strong> <span x-text="unmatched.join(', ')"></span>
      </p>
      <ul x-show="errors.length > 0" class="list-disc pl-4 text-rose-700 space-y-0.5">
        <template x-for="(err, idx) in errors" :key="idx">
          <li x-text="err"></li>
        </template>
      </ul>
    </div>
  </div>
</div>

<script>
function bulkMediaUploader() {
  return {
    files: [],
    selectedCount: 0,
    uploading: false,
    finished: false,
    doneCount: 0,
    totalCount: 0,
    matched: [],
    unmatched: [],
    errors: [],
    onSelect(e) {
      this.files = Array.from(e.target.files || []);
      this.selectedCount = this.files.length;
      this.finished = false;
      this.doneCount = 0;
      this.totalCount = this.files.length;
      this.matched = [];
      this.unmatched = [];
      this.errors = [];
    },
    async startUpload() {
      if (!this.files.length) return;
      this.uploading = true;
      this.finished = false;
      this.doneCount = 0;
      this.totalCount = this.files.length;
      this.matched = [];
      this.unmatched = [];
      this.errors = [];

      const BATCH_SIZE = 5; // Safely below Hostinger PHP max_file_uploads=20
      const csrf = document.querySelector('meta[name=csrf-token]').content;

      for (let i = 0; i < this.files.length; i += BATCH_SIZE) {
        const batch = this.files.slice(i, i + BATCH_SIZE);
        const fd = new FormData();
        batch.forEach(f => fd.append('files[]', f));

        try {
          const res = await fetch('{{ route('admin.import.images') }}', {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: fd
          });
          const json = await res.json();
          if (res.ok) {
            if (Array.isArray(json.matched)) this.matched.push(...json.matched);
            if (Array.isArray(json.unmatched)) this.unmatched.push(...json.unmatched);
          } else {
            this.errors.push('Batch ' + (Math.floor(i / BATCH_SIZE) + 1) + ': ' + (json.message || 'Upload failed'));
          }
        } catch (err) {
          this.errors.push('Batch ' + (Math.floor(i / BATCH_SIZE) + 1) + ': Network error');
        }
        this.doneCount = Math.min(this.totalCount, i + batch.length);
      }

      this.uploading = false;
      this.finished = true;
      this.$refs.fileInput.value = '';
      this.files = [];
      this.selectedCount = 0;
    }
  }
}
</script>
@endsection
