@extends('layouts.admin')
@section('title', 'Categories & Sequence')
@section('heading', 'Categories & Sequence')

@section('content')
<div class="grid gap-6 lg:grid-cols-3" x-data="catSorter()">
  <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm h-fit">
    <h2 class="font-serif text-2xl font-bold mb-3">Add Category</h2>
    <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-3">
      @csrf
      <div>
        <label class="mb-1 block text-xs font-semibold">Category Name *</label>
        <input type="text" name="name" required placeholder="e.g. Anklets" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" />
      </div>
      <button class="w-full rounded-full bg-obsidian-900 py-2.5 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Add Category</button>
    </form>
    <p class="mt-4 text-[11px] text-obsidian-700/70">💡 Drag &amp; drop rows on the right to change the Header Menu, Footer Collections, and Shop by Category sequence live!</p>
  </div>

  <div class="lg:col-span-2 rounded-2xl border border-gold-200 bg-white shadow-sm overflow-hidden">
    <div class="flex items-center justify-between border-b border-ivory-200 px-5 py-3.5">
      <h2 class="font-serif text-2xl font-bold">All Categories (Drag to Reorder)</h2>
      <span x-show="saved" x-cloak class="rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-bold text-emerald-700">✓ Order Saved</span>
    </div>
    <ul id="catList" class="divide-y divide-ivory-100">
      @foreach($categories as $cat)
        <li data-id="{{ $cat->id }}" draggable="true"
            @dragstart="dragStart($event)" @dragover.prevent @drop="drop($event)"
            class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 hover:bg-ivory-50 cursor-grab active:cursor-grabbing">
          <div class="flex items-center gap-3">
            <span class="text-obsidian-700/40 select-none">⋮⋮</span>
            <img src="{{ $cat->display_image }}" class="h-12 w-12 rounded-full object-cover border border-gold-300 bg-ivory-100" />
            <div>
              <p class="text-sm font-bold text-obsidian-900">{{ $cat->name }}</p>
              <p class="text-[11px] text-obsidian-700/60">{{ $cat->slug }} • {{ $cat->products_count }} products</p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.categories.image', $cat) }}" enctype="multipart/form-data" class="flex items-center gap-1">
              @csrf
              <label class="cursor-pointer rounded-full border border-gold-400 px-3 py-1 text-[10px] font-bold hover:bg-gold-50">
                Upload Photo
                <input type="file" name="image" accept="image/*" class="hidden" onchange="this.form.submit()" />
              </label>
            </form>
            <form method="POST" action="{{ route('admin.categories.toggle', $cat) }}">
              @csrf @method('PATCH')
              <button class="rounded-full px-3 py-1 text-[10px] font-bold {{ $cat->is_featured ? 'bg-emerald-100 text-emerald-800' : 'bg-ivory-200 text-obsidian-700' }}">{{ $cat->is_featured ? 'Shown' : 'Hidden' }}</button>
            </form>
            <form method="POST" action="{{ route('admin.categories.delete', $cat) }}" onsubmit="return confirm('Delete category?')">
              @csrf @method('DELETE')
              <button class="rounded-full border border-rose-200 px-2.5 py-1 text-[10px] font-bold text-rose-700 hover:bg-rose-50">Delete</button>
            </form>
          </div>
        </li>
      @endforeach
    </ul>
  </div>
</div>

<script>
function catSorter() {
  return {
    dragged: null,
    saved: false,
    dragStart(e) { this.dragged = e.currentTarget; },
    async drop(e) {
      const target = e.currentTarget;
      if (!this.dragged || this.dragged === target) return;
      const list = document.getElementById('catList');
      const items = [...list.children];
      const dIdx = items.indexOf(this.dragged);
      const tIdx = items.indexOf(target);
      if (dIdx < tIdx) target.after(this.dragged);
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
