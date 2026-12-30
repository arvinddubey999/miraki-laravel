@extends('layouts.admin')
@section('title', 'Customer Reviews')
@section('heading', 'Reviews Manager')

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
  <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm h-fit">
    <h2 class="font-serif text-2xl font-bold mb-3">Publish Customer Review</h2>
    <form method="POST" action="{{ route('admin.reviews.store') }}" class="space-y-3">
      @csrf
      <div>
        <label class="mb-1 block text-xs font-semibold">Select Product *</label>
        <select name="product_id" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs bg-white">
          <option value="">— Choose Product —</option>
          @foreach($products as $p)
            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }})</option>
          @endforeach
        </select>
      </div>
      <div><label class="mb-1 block text-xs font-semibold">Customer Name *</label><input type="text" name="author_name" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
      <div>
        <label class="mb-1 block text-xs font-semibold">Rating *</label>
        <select name="rating" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs bg-white">
          <option value="5">★★★★★ (5 Stars)</option>
          <option value="4">★★★★ (4 Stars)</option>
          <option value="3">★★★ (3 Stars)</option>
          <option value="2">★★ (2 Stars)</option>
          <option value="1">★ (1 Star)</option>
        </select>
      </div>
      <div><label class="mb-1 block text-xs font-semibold">Headline</label><input type="text" name="title" placeholder="Loved the finish!" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
      <div><label class="mb-1 block text-xs font-semibold">Review *</label><textarea name="comment" rows="3" required class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs"></textarea></div>
      <button class="w-full rounded-full bg-obsidian-900 py-2.5 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Publish Review</button>
    </form>
  </div>

  <div class="lg:col-span-2 space-y-3">
    @forelse($reviews as $r)
      <div class="rounded-2xl border border-gold-200 bg-white p-4 shadow-sm flex items-start justify-between gap-3">
        <div>
          <p class="text-xs font-bold text-gold-700">{{ str_repeat('★', $r->rating) }} <span class="text-obsidian-700/60 font-normal">• {{ $r->product?->name ?? 'Deleted Product' }}</span></p>
          <p class="font-semibold text-sm text-obsidian-900 mt-0.5">{{ $r->title ?: $r->author_name }}</p>
          <p class="text-xs text-obsidian-700/80 mt-1">{{ $r->comment }}</p>
          <p class="text-[10px] text-obsidian-700/50 mt-1">By {{ $r->author_name }} • {{ $r->created_at->format('d M Y') }}</p>
        </div>
        <form method="POST" action="{{ route('admin.reviews.delete', $r) }}" onsubmit="return confirm('Delete review?')">
          @csrf @method('DELETE')
          <button class="rounded-full border border-rose-200 px-2.5 py-1 text-[10px] font-bold text-rose-700 hover:bg-rose-50">Delete</button>
        </form>
      </div>
    @empty
      <div class="rounded-2xl border border-gold-200 bg-white p-10 text-center text-sm text-obsidian-700/60">No reviews yet.</div>
    @endforelse
  </div>
</div>
@endsection
