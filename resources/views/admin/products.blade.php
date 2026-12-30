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
                'id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'sr_no' => $p->sr_no,
                'category_id' => $p->category_id, 'selling_price' => $p->selling_price, 'mrp' => $p->mrp,
                'stock_qty' => $p->stock_qty, 'purity' => $p->purity, 'material_text' => $p->material_text,
                'tags' => is_array($p->tags) ? implode(', ', $p->tags) : '', 'short_desc' => $p->short_desc,
                'is_active' => $p->is_active, 'is_best_seller' => $p->is_best_seller, 'is_new_arrival' => $p->is_new_arrival,
                'images' => $p->images->map(fn($im) => ['id' => $im->id, 'url' => $im->url])->values(),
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

  {{-- Add / Edit Modal --}}
  <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
    <div @click.outside="modalOpen = false" class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl">
      <div class="flex items-center justify-between border-b border-ivory-200 pb-3 mb-4">
        <h2 class="font-serif text-3xl font-bold" x-text="form.id ? 'Edit Product' : 'Add Product'"></h2>
        <button @click="modalOpen = false" class="text-xl">✕</button>
      </div>

      <form :action="form.id ? '/admin/products/' + form.id : '/admin/products'" method="POST" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <div class="grid gap-3 sm:grid-cols-2">
          <div class="sm:col-span-2">
            <label class="mb-1 block text-xs font-semibold">Product Name *</label>
            <input type="text" name="name" x-model="form.name" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold">SKU</label>
            <input type="text" name="sku" x-model="form.sku" placeholder="MJ-SS-RG-5001" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold">Sr. No.</label>
            <input type="text" name="sr_no" x-model="form.sr_no" placeholder="Sr. No." class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold">Category *</label>
            <select name="category_id" x-model="form.category_id" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm bg-white">
              @foreach($categories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold">Stock Qty</label>
            <input type="number" name="stock_qty" x-model="form.stock_qty" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold">Selling Price (₹) *</label>
            <input type="number" step="0.01" name="selling_price" x-model="form.selling_price" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold">MRP (₹)</label>
            <input type="number" step="0.01" name="mrp" x-model="form.mrp" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold">Purity</label>
            <input type="text" name="purity" x-model="form.purity" placeholder="K18 / 925" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold">Material Text</label>
            <input type="text" name="material_text" x-model="form.material_text" placeholder="18K Gold Plated Brass" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" />
          </div>
          <div class="sm:col-span-2">
            <label class="mb-1 block text-xs font-semibold">Tags (comma separated)</label>
            <input type="text" name="tags" x-model="form.tags" placeholder="Anti-Tarnish, Waterproof, Daily Wear" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" />
          </div>
          <div class="sm:col-span-2">
            <label class="mb-1 block text-xs font-semibold">Short Description</label>
            <textarea name="short_desc" x-model="form.short_desc" rows="2" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm"></textarea>
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold">Upload Images (multiple allowed)</label>
            <input type="file" x-ref="imgInput" name="images[]" multiple accept="image/*" @change="onNewImages($event)" class="w-full rounded-xl border border-gold-300 px-3 py-1.5 text-xs" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold">Upload Product Video (MP4/WebM)</label>
            <input type="file" name="video" accept="video/mp4,video/webm,video/quicktime" class="w-full rounded-xl border border-gold-300 px-3 py-1.5 text-xs" />
          </div>
        </div>

        <template x-if="newPreviews.length">
          <div>
            <p class="mb-1.5 text-xs font-semibold text-emerald-700">New Images Selected (Preview — <span x-text="newPreviews.length"></span>)</p>
            <div class="flex flex-wrap gap-2">
              <template x-for="(np, idx) in newPreviews" :key="np.url">
                <div class="relative h-16 w-14 overflow-hidden rounded-lg border-2 border-emerald-400">
                  <img :src="np.url" class="h-full w-full object-cover" />
                  <button type="button" @click="removeNewPreview(idx)" class="absolute right-0.5 top-0.5 rounded-full bg-rose-700 px-1 text-[9px] text-white">✕</button>
                </div>
              </template>
            </div>
          </div>
        </template>

        <div class="flex flex-wrap gap-4 text-xs font-semibold">
          <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" x-model="form.is_active" /> Live on Storefront</label>
          <label class="flex items-center gap-1.5"><input type="checkbox" name="is_best_seller" value="1" x-model="form.is_best_seller" /> Best Seller</label>
          <label class="flex items-center gap-1.5"><input type="checkbox" name="is_new_arrival" value="1" x-model="form.is_new_arrival" /> New Arrival</label>
        </div>

        <template x-if="form.images && form.images.length">
          <div>
            <p class="mb-1.5 text-xs font-semibold">Current Images <span class="font-normal text-obsidian-700/60">(Click × to remove instantly)</span></p>
            <div class="flex flex-wrap gap-2">
              <template x-for="im in form.images" :key="im.id">
                <div class="relative h-16 w-14 overflow-hidden rounded-lg border border-gold-300 bg-ivory-100">
                  <img :src="im.url" onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2280%22 height=%2296%22><rect width=%22100%25%22 height=%22100%25%22 fill=%22%23f7f3ec%22/><text x=%2250%25%22 y=%2252%25%22 font-size=%2210%22 text-anchor=%22middle%22 fill=%22%239a8a70%22>404</text></svg>';" class="h-full w-full object-cover" />
                  <button type="button" @click="deleteImg(im.id)" class="absolute right-0.5 top-0.5 rounded-full bg-rose-700 px-1 text-[9px] text-white hover:bg-rose-800">✕</button>
                </div>
              </template>
            </div>
          </div>
        </template>

        <div class="flex justify-end gap-2 border-t border-ivory-200 pt-3">
          <button type="button" @click="modalOpen = false" class="rounded-full border border-gold-300 px-5 py-2 text-xs font-bold">Cancel</button>
          <button class="rounded-full bg-obsidian-900 px-7 py-2 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Save Product</button>
        </div>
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
    form: { id: null, name: '', sku: '', sr_no: '', category_id: {{ $categories->first()?->id ?? 1 }}, selling_price: '', mrp: '', stock_qty: 10, purity: 'K18', material_text: '', tags: '', short_desc: '', is_active: true, is_best_seller: false, is_new_arrival: true, images: [] },
    newFiles: [],
    newPreviews: [],
    clearNewPreviews() {
      this.newPreviews.forEach(p => URL.revokeObjectURL(p.url));
      this.newPreviews = [];
      this.newFiles = [];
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
    openNew() {
      this.clearNewPreviews();
      this.form = { id: null, name: '', sku: '', sr_no: '', category_id: {{ $categories->first()?->id ?? 1 }}, selling_price: '', mrp: '', stock_qty: 10, purity: 'K18', material_text: '', tags: '', short_desc: '', is_active: true, is_best_seller: false, is_new_arrival: true, images: [] };
      this.modalOpen = true;
    },
    openEdit(p) {
      this.clearNewPreviews();
      this.form = { ...p, is_active: !!p.is_active, is_best_seller: !!p.is_best_seller, is_new_arrival: !!p.is_new_arrival };
      this.modalOpen = true;
    },
    async deleteImg(id) {
      this.form.images = this.form.images.filter(i => i.id !== id);
      await fetch('/admin/product-images/' + id, {
        method: 'DELETE',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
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
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
        body: JSON.stringify({ orderedIds })
      });
      this.saved = true;
      setTimeout(() => this.saved = false, 2200);
    }
  }
}
</script>
@endsection
