@extends('layouts.admin')
@section('title', 'Hero Banners')
@section('heading', 'Hero Slider Banners')

@section('content')
<div class="grid gap-6 lg:grid-cols-3" x-data="bannerManager()">
  {{-- Add New Banner Form --}}
  <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm h-fit">
    <h2 class="font-serif text-2xl font-bold mb-3">Add Hero Banner</h2>
    <form method="POST" action="{{ route('admin.banners.store') }}" enctype="multipart/form-data" class="space-y-3">
      @csrf
      <div><label class="mb-1 block text-xs font-semibold">Badge Text</label><input type="text" name="badge_text" placeholder="NEW ARRIVALS" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
      <div><label class="mb-1 block text-xs font-semibold">Heading *</label><input type="text" name="title" required placeholder="Anti-Tarnish Everyday Luxury" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
      <div><label class="mb-1 block text-xs font-semibold">Subtitle</label><textarea name="subtitle" rows="2" placeholder="Waterproof, skin-safe 18K gold-plated pieces." class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs"></textarea></div>
      <div class="grid grid-cols-2 gap-2">
        <div><label class="mb-1 block text-xs font-semibold">Button Label</label><input type="text" name="cta_label" value="Shop Now" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
        <div><label class="mb-1 block text-xs font-semibold">Button Link</label><input type="text" name="cta_href" value="/shop" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
      </div>
      <div class="grid grid-cols-2 gap-2 items-center">
        <div><label class="mb-1 block text-xs font-semibold">Sort Order</label><input type="number" name="sort_order" value="{{ $banners->count() + 1 }}" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
        <label class="flex items-center gap-1.5 pt-4 text-xs font-semibold"><input type="checkbox" name="is_active" value="1" checked /> Active</label>
      </div>
      <div><label class="mb-1 block text-xs font-semibold">Banner Image *</label><input type="file" name="image" required accept="image/*" class="w-full rounded-xl border border-gold-300 px-3 py-1.5 text-xs" /></div>
      <button class="w-full rounded-full bg-obsidian-900 py-2.5 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Publish Banner</button>
    </form>
  </div>

  {{-- Existing Banners Grid --}}
  <div class="lg:col-span-2 grid gap-4 sm:grid-cols-2 h-fit">
    @foreach($banners as $b)
      <div class="overflow-hidden rounded-2xl border {{ $b->is_active ? 'border-gold-200' : 'border-ivory-300 opacity-70' }} bg-white shadow-sm">
        <div class="relative h-40 overflow-hidden bg-obsidian-950">
          <img src="{{ $b->image_url }}" class="absolute inset-0 h-full w-full object-cover opacity-80" />
          <div class="absolute inset-0 bg-gradient-to-r from-obsidian-950/85 via-obsidian-950/40 to-transparent"></div>
          <div class="relative z-10 flex h-full flex-col justify-center p-4">
            @if($b->badge_text)<span class="text-[9px] font-bold uppercase tracking-widest text-gold-300">{{ $b->badge_text }}</span>@endif
            <p class="mt-0.5 font-serif text-lg font-bold leading-tight text-white line-clamp-2">{{ $b->title }}</p>
            @if($b->subtitle)<p class="mt-1 text-[10px] text-ivory-200/80 line-clamp-1">{{ $b->subtitle }}</p>@endif
          </div>
          <span class="absolute right-2 top-2 z-10 rounded-full px-2 py-0.5 text-[9px] font-bold {{ $b->is_active ? 'bg-emerald-500 text-white' : 'bg-obsidian-700 text-ivory-200' }}">{{ $b->is_active ? 'LIVE' : 'HIDDEN' }} • #{{ $b->sort_order }}</span>
        </div>
        <div class="p-3.5 flex items-center justify-between gap-2">
          <p class="text-[11px] text-obsidian-700/70 truncate">{{ $b->cta_label }} → {{ $b->cta_href }}</p>
          <div class="flex shrink-0 gap-1.5">
            <button type="button" @click="openEdit(@js([
              'id' => $b->id,
              'badge_text' => $b->badge_text ?? '',
              'title' => $b->title,
              'subtitle' => $b->subtitle ?? '',
              'cta_label' => $b->cta_label ?? 'Shop Now',
              'cta_href' => $b->cta_href ?? '/shop',
              'sort_order' => $b->sort_order ?? 1,
              'is_active' => (bool) $b->is_active,
              'image_url' => $b->image_url,
            ]))" class="rounded-full border border-gold-400 px-3 py-1 text-[10px] font-bold hover:bg-gold-50">Edit</button>
            <form method="POST" action="{{ route('admin.banners.delete', $b) }}" onsubmit="return confirm('Delete banner?')">
              @csrf @method('DELETE')
              <button class="rounded-full border border-rose-200 px-2.5 py-1 text-[10px] font-bold text-rose-700 hover:bg-rose-50">Delete</button>
            </form>
          </div>
        </div>
      </div>
    @endforeach
  </div>

  {{-- Edit Banner Modal --}}
  <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
    <div @click.outside="modalOpen = false" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl">
      <div class="mb-4 flex items-center justify-between border-b border-ivory-200 pb-3">
        <h2 class="font-serif text-3xl font-bold">Edit Hero Banner</h2>
        <button @click="modalOpen = false" class="text-xl">✕</button>
      </div>

      <form :action="'/admin/banners/' + form.id" method="POST" enctype="multipart/form-data" class="space-y-3">
        @csrf
        <img :src="form.image_url" class="h-32 w-full rounded-xl object-cover border border-gold-200" />
        <div><label class="mb-1 block text-xs font-semibold">Badge Text</label><input type="text" name="badge_text" x-model="form.badge_text" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
        <div><label class="mb-1 block text-xs font-semibold">Heading *</label><input type="text" name="title" x-model="form.title" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
        <div><label class="mb-1 block text-xs font-semibold">Subtitle</label><textarea name="subtitle" x-model="form.subtitle" rows="2" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs"></textarea></div>
        <div class="grid grid-cols-2 gap-2">
          <div><label class="mb-1 block text-xs font-semibold">Button Label</label><input type="text" name="cta_label" x-model="form.cta_label" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
          <div><label class="mb-1 block text-xs font-semibold">Button Link</label><input type="text" name="cta_href" x-model="form.cta_href" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
        </div>
        <div class="grid grid-cols-2 gap-2 items-center">
          <div><label class="mb-1 block text-xs font-semibold">Sort Order</label><input type="number" name="sort_order" x-model="form.sort_order" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
          <label class="flex items-center gap-1.5 pt-4 text-xs font-semibold"><input type="checkbox" name="is_active" value="1" x-model="form.is_active" /> Live on Homepage</label>
        </div>
        <div><label class="mb-1 block text-xs font-semibold">Replace Image (optional)</label><input type="file" name="image" accept="image/*" class="w-full rounded-xl border border-gold-300 px-3 py-1.5 text-xs" /></div>
        <div class="flex justify-end gap-2 border-t border-ivory-200 pt-3">
          <button type="button" @click="modalOpen = false" class="rounded-full border border-gold-300 px-5 py-2 text-xs font-bold">Cancel</button>
          <button class="rounded-full bg-obsidian-900 px-7 py-2 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function bannerManager() {
  return {
    modalOpen: false,
    form: { id: null, badge_text: '', title: '', subtitle: '', cta_label: 'Shop Now', cta_href: '/shop', sort_order: 1, is_active: true, image_url: '' },
    openEdit(b) {
      this.form = { ...b };
      this.modalOpen = true;
    }
  }
}
</script>
@endsection
