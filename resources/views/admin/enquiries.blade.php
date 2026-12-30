@extends('layouts.admin')
@section('title', 'Enquiries Log')
@section('heading', 'Customer Enquiries Log')

@section('content')
<div class="mb-4 flex items-center justify-between">
  <p class="text-xs text-obsidian-700/75">All website enquiries are logged here and emailed to <code>mirakijewels.india@gmail.com</code> (CC: <code>arvinddubey999@gmail.com</code>).</p>
  <form method="POST" action="{{ route('admin.enquiries.readAll') }}">
    @csrf
    <button class="rounded-full border border-gold-400 bg-white px-4 py-1.5 text-xs font-bold hover:bg-gold-50">✓ Mark All Read</button>
  </form>
</div>

<div class="space-y-3">
  @forelse($enquiries as $eq)
    <div class="rounded-2xl border {{ $eq->status === 'NEW' ? 'border-rose-300 bg-rose-50/40' : 'border-gold-200 bg-white' }} p-5 shadow-sm">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <div class="flex items-center gap-2">
            <h3 class="font-serif text-xl font-bold text-obsidian-900">{{ $eq->subject }}</h3>
            @if($eq->status === 'NEW')
              <span class="rounded-full bg-rose-600 px-2 py-0.5 text-[9px] font-bold uppercase text-white">NEW</span>
            @endif
          </div>
          <p class="text-xs text-obsidian-700/80">{{ $eq->name }} • {{ $eq->email }} {{ $eq->phone ? '• ' . $eq->phone : '' }} • {{ $eq->created_at->format('d M Y, g:i a') }}</p>
        </div>
        <div class="flex flex-wrap gap-2 text-[11px]">
          <a href="mailto:{{ $eq->email }}?subject={{ urlencode('Re: ' . $eq->subject) }}" class="rounded-full bg-obsidian-900 px-3 py-1 font-bold text-gold-200 hover:bg-gold-600 hover:text-white">Reply Email</a>
          @if($eq->phone)
            <a href="https://wa.me/{{ preg_replace('/\D/', '', $eq->phone) }}" target="_blank" class="rounded-full bg-[#25D366] px-3 py-1 font-bold text-white">WhatsApp</a>
          @endif
          @if($eq->status === 'NEW')
            <form method="POST" action="{{ route('admin.enquiries.read', $eq) }}">
              @csrf @method('PATCH')
              <button class="rounded-full border border-gold-400 px-3 py-1 font-bold hover:bg-gold-50">Mark Read</button>
            </form>
          @endif
        </div>
      </div>
      <p class="mt-3 text-xs leading-relaxed text-obsidian-800 whitespace-pre-line">{{ $eq->message }}</p>
    </div>
  @empty
    <div class="rounded-2xl border border-gold-200 bg-white p-12 text-center text-sm text-obsidian-700/60">No enquiries received yet.</div>
  @endforelse
</div>
@endsection
