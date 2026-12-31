@extends('layouts.admin')
@section('title', 'Categories, Images & Sequence')
@section('heading', 'Categories, Images & Sequence (Drag & Drop)')

@section('content')
<div class="space-y-5" x-data="catSorter()">
  <p class="-mt-3 text-xs text-obsidian-700/70">Drag categories to change sequence, edit names/details &amp; upload each category's circular photo — updates <strong>Header Menu</strong>, <strong>Shop by Category</strong> &amp; <strong>Footer Collections</strong> live!</p>

  {{-- Add Category Inline Bar (SS 11) --}}
  <form method="POST" action="{{ route('admin.categories.store') }}" class="flex flex-wrap gap-3">
    @csrf
    <input type="text" name="name" required placeholder="New Category Name (e.g. Anklets)" class="flex-1 min-w-[240px] rounded-xl border border-gold-300 bg-white px-4 py-3 text-sm focus:border-gold-600 focus:outline-none" />
    <button class="rounded-xl bg-obsidian-950 px-7 py-3 text-xs font-bold uppercase tracking-wider text-gold-200 hover:bg-gold-600 hover:text-white">+ Add</button>
  </form>

  <div class="rounded-2xl border border-gold-200 bg-white p-4 shadow-sm">
    <div class="mb-3 flex items-center justify-between px-1">
      <span class="text-xs font-semibold text-obsidian-700/65">Drag rows using ⋮⋮ handle to reorder</span>
      <span x-show="saved" x-cloak class="rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-bold text-emerald-700">✓ Order Saved</span>
    </div>

    <ul id="catList" class="space-y-3">
      @foreach($categories as $idx => $cat)
        <li data-id="{{ $cat->id }}" draggable="true"
            @dragstart="dragStart($event)" @dragover.prevent @drop="drop($event)"
            class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-ivory-200 bg-ivory-50/40 px-4 py-3 hover:border-gold-300 hover:bg-white cursor-grab active:cursor-grabbing transition">
          <div class="flex items-center gap-3.5">
            <span class="text-obsidian-700/40 select-none text-base">⋮⋮</span>
            <span class="text-xs font-bold text-obsidian-700/55 w-6">#{{ $idx + 1 }}</span>
            <img src="{{ $cat->display_image }}" class="h-12 w-12 rounded-full object-cover border border-gold-300 bg-ivory-100" />
            <div>
              <p class="text-sm font-bold text-obsidian-900">{{ $cat->name }}</p>
              <p class="text-[11px] text-obsidian-700/60">/{{ $cat->slug }} • {{ $cat->products_count }} product(s)</p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="openEdit(@js([
              'id' => $cat->id,
              'name' => $cat->name,
              'slug' => $cat->slug,
              'description' => $cat->description ?? '',
              'is_featured' => (bool) $cat->is_featured,
              'image' => $cat->display_image,
            ]))" class="rounded-full border border-gold-400 bg-white px-3.5 py-1.5 text-[11px] font-bold hover:bg-gold-50">✎ Edit</button>

            <form method="POST" action="{{ route('admin.categories.image', $cat) }}" enctype="multipart/form-data">
              @csrf
              <label class="cursor-pointer inline-flex items-center gap-1 rounded-full border border-ivory-300 bg-white px-3.5 py-1.5 text-[11px] font-semibold hover:bg-gold-50">
                ↑ Upload Image
                <input type="file" name="image" accept="image/*" class="hidden" onchange="this.form.submit()" />
              </label>
            </form>

            <form method="POST" action="{{ route('admin.categories.toggle', $cat) }}">
              @csrf @method('PATCH')
              <button class="rounded-full px-3.5 py-1.5 text-[11px] font-bold {{ $cat->is_featured ? 'bg-emerald-100 text-emerald-800' : 'bg-ivory-200 text-obsidian-700' }}">{{ $cat->is_featured ? 'Shown' : 'Hidden' }}</button>
            </form>

            <form method="POST" action="{{ route('admin.categories.delete', $cat) }}" onsubmit="return confirm('Delete category?')">
              @csrf @method('DELETE')
              <button class="flex h-8 w-8 items-center justify-center rounded-full border border-rose-200 text-rose-600 hover:bg-rose-50" title="Delete">🗑</button>
            </form>
          </div>
        </li>
      @endforeach
    </ul>
  </div>

  {{-- Edit Category Modal --}}
  <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
    <div @click.outside="editOpen = false" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
      <div class="mb-4 flex items-center justify-between border-b border-ivory-200 pb-3">
        <h2 class="font-serif text-2xl font-bold text-obsidian-900">Edit Category</h2>
        <button type="button" @click="editOpen = false" class="rounded-full p-1 text-lg hover:bg-ivory-100">✕</button>
      </div>
      <form :action="'/admin/categories/' + form.id + '/update'" method="POST" enctype="multipart/form-data" class="space-y-3.5">
        @csrf
        <div class="flex items-center gap-3">
          <img :src="form.image" class="h-14 w-14 rounded-full object-cover border border-gold-300" />
          <div class="flex-1">
            <label class="mb-1 block text-[10px] font-bold uppercase text-obsidian-700/75">Replace Photo (optional)</label>
            <input type="file" name="image" accept="image/*" class="w-full text-xs" />
          </div>
        </div>
        <div>
          <label class="mb-1 block text-[10px] font-bold uppercase text-obsidian-700/75">Category Name *</label>
          <input type="text" name="name" x-model="form.name" required class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" />
        </div>
        <div>
          <label class="mb-1 block text-[10px] font-bold uppercase text-obsidian-700/75">URL Slug</label>
          <input type="text" name="slug" x-model="form.slug" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs font-mono" />
        </div>
        <div>
          <label class="mb-1 block text-[10px] font-bold uppercase text-obsidian-700/75">Description</label>
          <textarea name="description" x-model="form.description" rows="2" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs"></textarea>
        </div>
        <label class="flex items-center gap-2 text-xs font-semibold">
          <input type="checkbox" name="is_featured" value="1" x-model="form.is_featured" class="accent-gold-600" /> Show in Header Menu &amp; Homepage
        </label>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" @click="editOpen = false" class="rounded-full border border-gold-300 px-5 py-2 text-xs font-bold">Cancel</button>
          <button class="rounded-full bg-obsidian-950 px-6 py-2 text-xs font-bold uppercase text-gold-200 hover:bg-gold-600 hover:text-white">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function catSorter() {
  return {
    dragged: null,
    saved: false,
    editOpen: false,
    form: { id: null, name: '', slug: '', description: '', is_featured: true, image: '' },
    openEdit(c) {
      this.form = { ...c };
      this.editOpen = true;
    },
    dragStart(e) { this.dragged = e.currentTarget; },
    async drop(e) {
      const target = e.currentTarget;
      if (!this.dragged || this.dragged === target) return;
      const list = document.getElementById('catList');
      const items = [...list.children];
      if (items.indexOf(this.dragged) < items.indexOf(target)) target.after(this.dragged);
      else target.before(this.dragged);
      const orderedIds = [...list.children].map(el => Number(el.dataset.id));
      await fetch('/admin/categories/reorder', {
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
