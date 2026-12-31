@extends('layouts.admin')
@section('title', 'Dynamic Hero Slider & Top Offer Text')
@section('heading', 'Dynamic Hero Slider & Top Offer Text')

@section('content')
<div class="space-y-6" x-data="bannerManager()">
  <p class="-mt-3 text-xs text-obsidian-700/70">Change top header announcement slider text and homepage hero images dynamically.</p>

  {{-- Top Header Announcement Text Slider (SS 10) --}}
  <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm space-y-4">
    <div class="flex items-center justify-between">
      <div>
        <h2 class="font-serif text-2xl font-bold text-obsidian-900">📣 Top Header Announcement Text Slider</h2>
        <p class="text-xs text-obsidian-700/70">These offer messages rotate automatically in the black top bar of the customer website (users can also switch manually with &lt; and &gt; arrows).</p>
      </div>
      <button type="button" @click="lines.push('')" class="rounded-full border border-gold-400 px-4 py-1.5 text-xs font-bold hover:bg-gold-50">+ Add Line</button>
    </div>

    <form method="POST" action="{{ route('admin.banners.announcements') }}" class="space-y-3">
      @csrf
      <template x-for="(line, li) in lines" :key="li">
        <div class="flex items-center gap-2">
          <input type="text" name="lines[]" x-model="lines[li]" placeholder="e.g. Complimentary Insured Shipping Pan-India" class="flex-1 rounded-xl border border-gold-200 px-4 py-2.5 text-xs" />
          <button type="button" @click="lines.splice(li, 1)" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-rose-200 text-rose-600 hover:bg-rose-50" title="Remove">🗑</button>
        </div>
      </template>
      <button class="rounded-full bg-gold-600 px-6 py-2.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-gold-700">Save Top Header Text Slider</button>
    </form>
  </div>

  {{-- Add Hero Slider Image Form (SS 10) --}}
  <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
    <h2 class="font-serif text-2xl font-bold text-obsidian-900 mb-4">Add Hero Slider Image</h2>
    <form method="POST" action="{{ route('admin.banners.store') }}" enctype="multipart/form-data" class="space-y-3">
      @csrf
      <div class="grid gap-3 sm:grid-cols-2">
        <div><label class="mb-1 block text-[11px] font-bold uppercase text-obsidian-700/75">Headline Title *</label><input type="text" name="title" required placeholder="e.g. Sacred Craft, Timeless Vows" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" /></div>
        <div><label class="mb-1 block text-[11px] font-bold uppercase text-obsidian-700/75">Top Badge Text</label><input type="text" name="badge_text" value="SIGNATURE MANGALSUTRA EDIT" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" /></div>
        <div class="sm:col-span-2"><label class="mb-1 block text-[11px] font-bold uppercase text-obsidian-700/75">Subtitle</label><input type="text" name="subtitle" placeholder="Short editorial line under headline" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" /></div>
        <div><label class="mb-1 block text-[11px] font-bold uppercase text-obsidian-700/75">Button Label</label><input type="text" name="cta_label" value="Explore Collection" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" /></div>
        <div><label class="mb-1 block text-[11px] font-bold uppercase text-obsidian-700/75">Button Target Link</label><input type="text" name="cta_href" value="/shop/mangalsutra" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" /></div>
      </div>
      <div class="flex flex-wrap items-center gap-3">
        <input type="text" name="image_url" placeholder="/images/hero-bridal-mangalsutra.jpg (or upload file →)" class="flex-1 min-w-[220px] rounded-xl border border-gold-200 px-3.5 py-2 text-xs" />
        <label class="cursor-pointer rounded-xl border border-gold-400 bg-ivory-50 px-4 py-2 text-xs font-bold hover:bg-gold-100">
          ↑ Upload Image
          <input type="file" name="image" accept="image/*" class="hidden" />
        </label>
      </div>
      <button class="w-full rounded-full bg-obsidian-950 py-3 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">+ Save Banner to Homepage Slider</button>
    </form>
  </div>

  {{-- Existing Banners Grid --}}
  <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
    lines: @js(array_values($announcements)),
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
