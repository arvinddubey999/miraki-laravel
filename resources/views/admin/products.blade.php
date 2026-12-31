@extends('layouts.admin')
@section('title', 'Products & Vendor Mixing')
@section('heading', 'Products & Vendor Sequence')

@section('content')
<div x-data="productManager()">
  {{-- Toolbar --}}
  <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gold-200 bg-white p-4 shadow-sm">
    <div class="flex flex-wrap items-center gap-2">
      <a href="{{ route('admin.products') }}" class="rounded-full px-3.5 py-1.5 text-xs font-bold {{ !$activeCategory ? 'bg-obsidian-900 text-gold-200' : 'border border-gold-300 hover:bg-gold-50' }}">All</a>
      @foreach($categories as $cat)
        <a href="{{ route('admin.products', ['category' => $cat->slug, 'vendor' => $activeVendor]) }}" class="rounded-full px-3.5 py-1.5 text-xs font-bold {{ $activeCategory === $cat->slug ? 'bg-obsidian-900 text-gold-200' : 'border border-gold-300 hover:bg-gold-50' }}">{{ $cat->name }} ({{ $cat->products_count }})</a>
      @endforeach
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <form method="GET" action="{{ route('admin.products') }}" class="flex items-center gap-1.5">
        <input type="hidden" name="category" value="{{ $activeCategory }}" />
        <select name="vendor" onchange="this.form.submit()" class="rounded-full border border-gold-300 bg-ivory-50 px-3 py-1.5 text-xs font-semibold">
          <option value="">All Vendors</option>
          @foreach($vendors as $v)
            <option value="{{ $v }}" {{ $activeVendor === $v ? 'selected' : '' }}>Vendor: {{ $v }}</option>
          @endforeach
        </select>
      </form>

      <form method="POST" action="{{ route('admin.products.mix') }}">
        @csrf
        <input type="hidden" name="category" value="{{ $activeCategory }}" />
        <button class="rounded-full border border-emerald-400 bg-emerald-50 px-4 py-1.5 text-xs font-bold text-emerald-800 hover:bg-emerald-600 hover:text-white">🔀 Auto-Mix Vendors</button>
      </form>

      <a href="{{ route('admin.import') }}" class="rounded-full border border-gold-400 bg-gold-50 px-4 py-1.5 text-xs font-bold text-obsidian-900 hover:bg-gold-200">📥 Bulk Excel Import</a>
      <button @click="openNew()" class="rounded-full bg-obsidian-900 px-5 py-1.5 text-xs font-bold text-gold-200 hover:bg-gold-600 hover:text-white">+ Add Product</button>
    </div>
  </div>

  <p class="mb-3 text-[11px] text-obsidian-700/70">💡 Drag &amp; drop product rows to set exact storefront display order. <span x-show="saved" x-cloak class="font-bold text-emerald-700">✓ Sequence Saved!</span></p>

  {{-- Products Table --}}
  <div class="rounded-2xl border border-gold-200 bg-white shadow-sm overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
        <tr>
          <th class="px-3 py-3 w-8"></th>
          <th class="px-3 py-3">Product</th>
          <th class="px-3 py-3">SKU / Vendor</th>
          <th class="px-3 py-3">Category</th>
          <th class="px-3 py-3">Sr. No.</th>
          <th class="px-3 py-3">Price / MRP</th>
          <th class="px-3 py-3">Stock</th>
          <th class="px-3 py-3">Status</th>
          <th class="px-3 py-3 text-right">Actions</th>
        </tr>
      </thead>
      <tbody id="prodList" class="divide-y divide-ivory-100">
        @forelse($products as $p)
          <tr data-id="{{ $p->id }}" draggable="true" @dragstart="dragStart($event)" @dragover.prevent @drop="drop($event)" class="hover:bg-ivory-50 cursor-grab active:cursor-grabbing">
            <td class="px-3 py-2.5 text-obsidian-700/40 select-none">⋮⋮</td>
            <td class="px-3 py-2.5">
              <div class="flex items-center gap-2.5">
                <img src="{{ $p->primary_image }}" class="h-12 w-10 rounded-lg object-cover border border-gold-200 bg-ivory-100 shrink-0" />
                <div class="min-w-0">
                  <p class="font-semibold text-obsidian-900 line-clamp-1 max-w-[220px]">{{ $p->name }}</p>
                  <p class="text-[10px] text-obsidian-700/60">{{ $p->images->count() }} img(s) {{ $p->video_url ? '• 🎬 video' : '' }}</p>
                </div>
              </div>
            </td>
            <td class="px-3 py-2.5">
              <p class="font-mono font-bold">{{ $p->sku }}</p>
              <span class="rounded bg-gold-100 px-1.5 py-0.5 text-[9px] font-bold text-gold-800">{{ $p->vendor_code }}</span>
            </td>
            <td class="px-3 py-2.5">{{ $p->category?->name ?? '-' }}</td>
            <td class="px-3 py-2.5 font-mono font-bold text-obsidian-700">{{ $p->sr_no ?: '-' }}</td>
            <td class="px-3 py-2.5">
              <p class="font-bold">₹{{ number_format($p->selling_price) }}</p>
              @if($p->mrp > $p->selling_price)<p class="text-[10px] text-obsidian-700/50 line-through">₹{{ number_format($p->mrp) }}</p>@endif
            </td>
            <td class="px-3 py-2.5"><span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $p->stock_qty <= 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">{{ $p->stock_qty }}</span></td>
            <td class="px-3 py-2.5"><span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $p->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $p->is_active ? 'Live' : 'Draft' }}</span></td>
            <td class="px-3 py-2.5 text-right whitespace-nowrap space-x-1">
              <button type="button" @click="openEdit(@js([
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'sr_no' => $p->sr_no ?? '',
                'category_id' => $p->category_id,
                'metal_type' => $p->metal_type ?: 'GOLD',
                'material_text' => $p->material_text ?? '',
                'purity' => $p->purity ?: 'K18',
                'selling_price' => (float) $p->selling_price,
                'mrp' => (float) $p->mrp,
                'stock_qty' => (int) $p->stock_qty,
                'gst_percent' => (float) ($p->gst_percent ?: 3),
                'tags' => is_array($p->tags) ? implode(', ', $p->tags) : '',
                'short_desc' => $p->short_desc ?? '',
                'description' => $p->description ?? '',
                'video_url' => $p->video_url ?? '',
                'is_active' => (bool) $p->is_active,
                'is_featured' => (bool) $p->is_featured,
                'is_best_seller' => (bool) $p->is_best_seller,
                'is_new_arrival' => (bool) $p->is_new_arrival,
                'images' => $p->images->sortBy('sort_order')->map(fn($im) => ['id' => $im->id, 'url' => $im->url])->values(),
              ]))" class="rounded-full border border-gold-400 px-3 py-1 text-[10px] font-bold hover:bg-gold-50">Edit</button>
              <form method="POST" action="{{ route('admin.products.delete', $p) }}" class="inline" onsubmit="return confirm('Delete product & clean server images?')">
                @csrf @method('DELETE')
                <button class="rounded-full border border-rose-200 px-2.5 py-1 text-[10px] font-bold text-rose-700 hover:bg-rose-50">Delete</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="9" class="px-4 py-10 text-center text-obsidian-700/60">No products found. Click "+ Add Product" or "Bulk Excel Import".</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- Add / Edit Product Modal (SS 4 & SS 5) --}}
  <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
    <div @click.outside="modalOpen = false" class="max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-3xl bg-white p-6 sm:p-7 shadow-2xl">
      <div class="flex items-start justify-between border-b border-ivory-200 pb-4 mb-5">
        <div>
          <h2 class="font-serif text-3xl font-bold text-obsidian-900" x-text="form.id ? 'Edit Product' : 'Add Product'"></h2>
          <p class="text-xs text-obsidian-700/65 mt-0.5">Set selling price, MRP, material, highlight tags &amp; upload multiple product photos.</p>
        </div>
        <button @click="modalOpen = false" class="rounded-full p-1.5 text-lg hover:bg-ivory-100">✕</button>
      </div>

      <form :action="form.id ? '/admin/products/' + form.id : '/admin/products'" method="POST" enctype="multipart/form-data" class="space-y-4">
        @csrf

        <div class="grid gap-3.5 sm:grid-cols-3">
          <div class="sm:col-span-2">
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/80">Product Name *</label>
            <input type="text" name="name" x-model="form.name" required class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs focus:border-gold-500 focus:outline-none" />
          </div>
          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/80">SKU <span class="font-normal normal-case">(Auto if blank)</span></label>
            <input type="text" name="sku" x-model="form.sku" placeholder="MJ-MGS-22K-1001" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs font-mono" />
          </div>
        </div>

        <div class="grid gap-3.5 sm:grid-cols-2">
          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/80">Sr. No.</label>
            <input type="text" name="sr_no" x-model="form.sr_no" placeholder="Sr. No." class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs" />
          </div>
          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/80">Category *</label>
            <select name="category_id" x-model="form.category_id" required class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2.5 text-xs">
              @foreach($categories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/80">Base Metal Category</label>
            <select name="metal_type" x-model="form.metal_type" class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2.5 text-xs">
              <option value="GOLD">Gold / Gold Plated</option>
              <option value="SILVER">Silver / Silver Plated</option>
              <option value="STAINLESS_STEEL">Stainless Steel (Anti-Tarnish)</option>
              <option value="ROSE_GOLD">Rose Gold</option>
              <option value="DIAMOND">Diamond / American Diamond</option>
              <option value="BRASS">Brass / Alloy</option>
            </select>
          </div>
          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/80">Material / Finish <span class="font-normal normal-case">(Shown in About The Product)</span></label>
            <input type="text" name="material_text" x-model="form.material_text" placeholder="e.g. Anti-Tarnish Stainless Steel, 18K Gold Plated" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs" />
          </div>

          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/80">Purity / Tone</label>
            <select name="purity" x-model="form.purity" class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2.5 text-xs">
              <option value="K22">22K Gold Tone</option>
              <option value="K18">18K Gold Tone</option>
              <option value="K14">14K Gold Tone</option>
              <option value="ROSE_GOLD">Rose Gold Tone</option>
              <option value="RHODIUM">Rhodium Silver</option>
              <option value="925">Sterling Silver 925</option>
            </select>
          </div>
          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/80">Selling Price (₹) * <span class="font-normal normal-case">(Customer pays this)</span></label>
            <input type="number" step="0.01" name="selling_price" x-model="form.selling_price" required class="w-full rounded-xl border border-gold-300 bg-gold-50/40 px-3.5 py-2.5 text-xs font-bold" />
          </div>

          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/80">MRP (₹) <span class="font-normal normal-case">(Strikethrough price)</span></label>
            <input type="number" step="0.01" name="mrp" x-model="form.mrp" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs" />
          </div>
          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/80">Stock Quantity <span class="font-normal normal-case">(Units available)</span></label>
            <input type="number" name="stock_qty" x-model="form.stock_qty" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs" />
          </div>

          <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/80">GST (%)</label>
            <input type="number" step="0.01" name="gst_percent" x-model="form.gst_percent" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs" />
          </div>
        </div>

        {{-- Highlight Tags (SS 4 & SS 5) --}}
        <div class="rounded-2xl border border-gold-200 bg-ivory-50/60 p-4 space-y-2.5">
          <label class="block text-[10px] font-bold uppercase tracking-wider text-obsidian-800">Highlight Tags (Product Details Page Pills) <span class="font-normal normal-case text-obsidian-700/60">(Comma-separated)</span></label>
          <input type="text" name="tags" x-model="form.tags" placeholder="Anti-Tarnish, Skin Safe Jewellery, 18K Gold Tone Plated" class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2 text-xs" />
          <div class="flex flex-wrap gap-1.5">
            <template x-for="chip in quickTags" :key="chip">
              <button type="button" @click="addTag(chip)" class="rounded-full border border-gold-300 bg-white px-2.5 py-1 text-[10px] font-semibold text-obsidian-800 hover:bg-gold-100" x-text="'+ ' + chip"></button>
            </template>
          </div>
        </div>

        <div>
          <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/80">Short Description</label>
          <input type="text" name="short_desc" x-model="form.short_desc" placeholder="Concise summary for cards & search..." class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs" />
        </div>
        <div>
          <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-obsidian-700/80">Full Description</label>
          <textarea name="description" x-model="form.description" rows="3" placeholder="Detailed product story, styling notes & finish details..." class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs"></textarea>
        </div>

        {{-- Checkboxes (SS 5) --}}
        <div class="flex flex-wrap gap-5 text-xs font-semibold pt-1">
          <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="accent-gold-600" /> Active (Visible on Website)</label>
          <label class="flex items-center gap-1.5"><input type="checkbox" name="is_featured" value="1" x-model="form.is_featured" class="accent-gold-600" /> Featured Product</label>
          <label class="flex items-center gap-1.5"><input type="checkbox" name="is_best_seller" value="1" x-model="form.is_best_seller" class="accent-gold-600" /> Best Seller</label>
          <label class="flex items-center gap-1.5"><input type="checkbox" name="is_new_arrival" value="1" x-model="form.is_new_arrival" class="accent-gold-600" /> New Arrival</label>
        </div>

        {{-- Product Images Card (SS 5) --}}
        <div class="rounded-2xl border border-gold-200 bg-ivory-50/40 p-4 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm font-serif font-bold text-obsidian-900">🖼 Product Images (<span x-text="(form.images ? form.images.length : 0) + newPreviews.length"></span>)</p>
            <label class="cursor-pointer rounded-full bg-obsidian-950 px-4 py-1.5 text-[10px] font-bold uppercase tracking-wider text-white hover:bg-gold-600">
              ↑ Upload Multiple Files
              <input type="file" x-ref="imgInput" name="images[]" multiple accept="image/*" @change="onNewImages($event)" class="hidden" />
            </label>
          </div>

          <div class="flex gap-2">
            <input type="text" x-model="imageUrlDraft" placeholder="Or paste image URL (https://... or /images/...)" class="flex-1 rounded-xl border border-gold-200 bg-white px-3.5 py-2 text-xs" />
            <button type="button" @click="addImageByUrl()" class="rounded-xl bg-gold-600 px-4 py-2 text-xs font-bold text-white hover:bg-gold-700">Add URL</button>
          </div>
          <p class="text-[10px] text-obsidian-700/60">Click ← / → arrows to reorder (Position #1 is the Main image shown first).</p>

          <div class="flex flex-wrap gap-2.5">
            <template x-for="(im, idx) in form.images" :key="im.id">
              <div class="overflow-hidden rounded-xl border border-gold-300 bg-white shadow-sm w-[76px]">
                <div class="relative h-[74px] w-full bg-ivory-100">
                  <img :src="im.url" class="h-full w-full object-cover" />
                  <span x-show="idx === 0" class="absolute left-1 top-1 rounded bg-obsidian-950/80 px-1 py-0.5 text-[8px] font-bold text-gold-300">★ #1</span>
                  <button type="button" @click="deleteImg(im.id)" class="absolute right-1 top-1 flex h-4 w-4 items-center justify-center rounded-full bg-rose-600 text-[9px] font-bold text-white">✕</button>
                </div>
                <div class="flex items-center justify-between px-1.5 py-0.5 text-[10px] text-obsidian-700">
                  <button type="button" @click="moveImg(idx, -1)" :disabled="idx === 0" class="disabled:opacity-25 hover:text-gold-700">←</button>
                  <span class="text-[9px] font-bold" x-text="'#' + (idx + 1)"></span>
                  <button type="button" @click="moveImg(idx, 1)" :disabled="idx === form.images.length - 1" class="disabled:opacity-25 hover:text-gold-700">→</button>
                </div>
              </div>
            </template>

            <template x-for="(np, idx) in newPreviews" :key="np.url">
              <div class="relative h-[74px] w-[74px] overflow-hidden rounded-xl border-2 border-emerald-400">
                <img :src="np.url" class="h-full w-full object-cover" />
                <span class="absolute left-1 top-1 rounded bg-emerald-600 px-1 text-[8px] font-bold text-white">NEW</span>
                <button type="button" @click="removeNewPreview(idx)" class="absolute right-1 top-1 flex h-4 w-4 items-center justify-center rounded-full bg-rose-700 text-[9px] text-white">✕</button>
              </div>
            </template>
          </div>
          <template x-for="u in pendingUrls" :key="u">
            <input type="hidden" name="image_urls[]" :value="u" />
          </template>
        </div>

        {{-- Product Video Card (SS 5) --}}
        <div class="rounded-2xl border border-gold-200 bg-ivory-50/40 p-4 space-y-2.5">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm font-serif font-bold text-obsidian-900">🎥 Product Video (Optional)</p>
            <label class="cursor-pointer rounded-full border border-gold-300 bg-white px-3.5 py-1 text-[10px] font-bold hover:bg-gold-50">
              ↑ Upload Video (.mp4 / .webm)
              <input type="file" name="video" accept="video/mp4,video/webm,video/quicktime" class="hidden" />
            </label>
          </div>
          <input type="text" name="video_url" x-model="form.video_url" placeholder="Or paste video URL (https://.../video.mp4)" class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2 text-xs" />
        </div>

        <button class="w-full rounded-full bg-obsidian-950 py-3.5 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white" x-text="form.id ? 'Update Product' : 'Create Product'"></button>
      </form>
    </div>
  </div>
</div>

<script>
function productManager() {
  return {
    modalOpen: false,
    dragged: null,
    saved: false,
    imageUrlDraft: '',
    pendingUrls: [],
    quickTags: ['Anti-Tarnish', 'Skin Safe Jewellery', '18K Gold Tone Plated', 'Waterproof', 'Lightweight', 'Daily Wear'],
    form: { id: null, name: '', sku: '', sr_no: '', category_id: {{ $categories->first()?->id ?? 1 }}, metal_type: 'GOLD', material_text: '', purity: 'K18', selling_price: '', mrp: '', stock_qty: 10, gst_percent: 3, tags: '', short_desc: '', description: '', video_url: '', is_active: true, is_featured: false, is_best_seller: false, is_new_arrival: true, images: [] },
    newFiles: [],
    newPreviews: [],
    csrf() { return document.querySelector('meta[name=csrf-token]').content; },
    addTag(tag) {
      const current = (this.form.tags || '').split(',').map(t => t.trim()).filter(Boolean);
      if (!current.includes(tag)) current.push(tag);
      this.form.tags = current.join(', ');
    },
    clearNewPreviews() {
      this.newPreviews.forEach(p => URL.revokeObjectURL(p.url));
      this.newPreviews = [];
      this.newFiles = [];
      this.pendingUrls = [];
      this.imageUrlDraft = '';
      if (this.$refs.imgInput) this.$refs.imgInput.value = '';
    },
    onNewImages(e) {
      this.newPreviews.forEach(p => URL.revokeObjectURL(p.url));
      this.newFiles = Array.from(e.target.files || []);
      this.newPreviews = this.newFiles.map(f => ({ name: f.name, url: URL.createObjectURL(f) }));
    },
    removeNewPreview(idx) {
      URL.revokeObjectURL(this.newPreviews[idx].url);
      this.newPreviews.splice(idx, 1);
      this.newFiles.splice(idx, 1);
      const dt = new DataTransfer();
      this.newFiles.forEach(f => dt.items.add(f));
      if (this.$refs.imgInput) this.$refs.imgInput.files = dt.files;
    },
    async addImageByUrl() {
      const url = (this.imageUrlDraft || '').trim();
      if (!url) return;
      if (this.form.id) {
        const res = await fetch('/admin/products/' + this.form.id + '/add-image-url', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
          body: JSON.stringify({ url })
        });
        const json = await res.json();
        if (json.ok && json.image) {
          this.form.images.push(json.image);
          this.imageUrlDraft = '';
        }
      } else {
        this.pendingUrls.push(url);
        this.imageUrlDraft = '';
      }
    },
    async moveImg(idx, dir) {
      const nextIdx = idx + dir;
      if (nextIdx < 0 || nextIdx >= this.form.images.length) return;
      const tmp = this.form.images[idx];
      this.form.images[idx] = this.form.images[nextIdx];
      this.form.images[nextIdx] = tmp;
      if (this.form.id) {
        await fetch('/admin/products/' + this.form.id + '/reorder-images', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
          body: JSON.stringify({ orderedIds: this.form.images.map(i => i.id) })
        });
      }
    },
    openNew() {
      this.clearNewPreviews();
      this.form = { id: null, name: '', sku: '', sr_no: '', category_id: {{ $categories->first()?->id ?? 1 }}, metal_type: 'GOLD', material_text: '', purity: 'K18', selling_price: '', mrp: '', stock_qty: 10, gst_percent: 3, tags: '', short_desc: '', description: '', video_url: '', is_active: true, is_featured: false, is_best_seller: false, is_new_arrival: true, images: [] };
      this.modalOpen = true;
    },
    openEdit(p) {
      this.clearNewPreviews();
      this.form = { ...p, is_active: !!p.is_active, is_featured: !!p.is_featured, is_best_seller: !!p.is_best_seller, is_new_arrival: !!p.is_new_arrival };
      this.modalOpen = true;
    },
    async deleteImg(id) {
      this.form.images = this.form.images.filter(i => i.id !== id);
      await fetch('/admin/product-images/' + id, {
        method: 'DELETE',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() }
      });
    },
    dragStart(e) { this.dragged = e.currentTarget; },
    async drop(e) {
      const target = e.currentTarget;
      if (!this.dragged || this.dragged === target) return;
      const list = document.getElementById('prodList');
      const items = [...list.children];
      if (items.indexOf(this.dragged) < items.indexOf(target)) target.after(this.dragged);
      else target.before(this.dragged);
      const orderedIds = [...list.children].map(el => Number(el.dataset.id));
      await fetch('/admin/products/reorder', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
        body: JSON.stringify({ orderedIds })
      });
      this.saved = true;
      setTimeout(() => this.saved = false, 2200);
    }
  }
}
</script>
@endsection
