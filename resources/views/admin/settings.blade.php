@extends('layouts.admin')
@section('title', 'Settings & Invoice Controls')
@section('heading', 'Store, Invoice, Sale Timer & Category Banners')

@section('content')
<div class="space-y-8 max-w-4xl">
  <form method="POST" action="{{ route('admin.settings.save') }}" class="space-y-6">
    @csrf

    {{-- Invoice & Brand Profile --}}
    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl font-bold mb-1">Brand &amp; Invoice Settings</h2>
      <p class="text-xs text-obsidian-700/70 mb-4">Address and GSTIN remain hidden on PDF invoices until you fill them AND check "Visible on Invoice".</p>
      <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="mb-1 block text-xs font-semibold">Brand Name</label><input type="text" name="storeName" value="{{ $profile['storeName'] ?? 'MIRAKI JEWELS' }}" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" /></div>
        <div><label class="mb-1 block text-xs font-semibold">Legal Entity Name (optional)</label><input type="text" name="legalName" value="{{ $profile['legalName'] ?? '' }}" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" /></div>
        <div><label class="mb-1 block text-xs font-semibold">Support Phone</label><input type="text" name="phone" value="{{ $profile['phone'] ?? '+91 8169426418' }}" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" /></div>
        <div><label class="mb-1 block text-xs font-semibold">Support Email</label><input type="email" name="email" value="{{ $profile['email'] ?? 'mirakijewels.india@gmail.com' }}" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" /></div>
        <div class="sm:col-span-2">
          <label class="mb-1 block text-xs font-semibold">Business Address (Optional)</label>
          <input type="text" name="address" value="{{ $profile['address'] ?? '' }}" placeholder="Leave blank for Online Store Only" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" />
          <label class="mt-1.5 inline-flex items-center gap-2 text-xs font-semibold text-gold-800">
            <input type="checkbox" name="showAddressOnInvoice" value="1" {{ !empty($profile['showAddressOnInvoice']) ? 'checked' : '' }} /> Visible on Invoice PDF
          </label>
        </div>
        <div>
          <label class="mb-1 block text-xs font-semibold">GSTIN (Optional)</label>
          <input type="text" name="gstin" value="{{ $profile['gstin'] ?? '' }}" placeholder="e.g. 24ABCDE1234F1Z5" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm uppercase" />
          <label class="mt-1.5 inline-flex items-center gap-2 text-xs font-semibold text-gold-800">
            <input type="checkbox" name="showGstinOnInvoice" value="1" {{ !empty($profile['showGstinOnInvoice']) ? 'checked' : '' }} /> Visible on Invoice PDF (shows TAX INVOICE)
          </label>
        </div>
        <div class="grid grid-cols-2 gap-2">
          <div><label class="mb-1 block text-xs font-semibold">State</label><input type="text" name="state" value="{{ $profile['state'] ?? '' }}" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" /></div>
          <div><label class="mb-1 block text-xs font-semibold">State Code</label><input type="text" name="stateCode" value="{{ $profile['stateCode'] ?? '27' }}" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-sm" /></div>
        </div>
      </div>
    </div>

    {{-- SALE ENDS IN Countdown Timer --}}
    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl font-bold mb-1">Sale Countdown Timer ("SALE ENDS IN")</h2>
      <p class="text-xs text-obsidian-700/70 mb-4">Shown on Homepage &amp; Product Detail pages when enabled.</p>
      <div class="grid gap-4 sm:grid-cols-3 items-end">
        <label class="flex items-center gap-2 text-xs font-bold pb-2">
          <input type="checkbox" name="sale_timer_enabled" value="1" {{ !empty($saleTimer['enabled']) ? 'checked' : '' }} /> Enable Countdown Timer
        </label>
        <div>
          <label class="mb-1 block text-xs font-semibold">Label</label>
          <input type="text" name="sale_timer_label" value="{{ $saleTimer['label'] ?? 'SALE ENDS IN' }}" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-semibold">End Date &amp; Time</label>
          <input type="datetime-local" name="sale_timer_ends_at" value="{{ $saleTimer['ends_at'] ?? '' }}" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" />
        </div>
      </div>
    </div>

    {{-- Payment Gateways --}}
    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl font-bold mb-3">Payment Gateways (Cashfree Default)</h2>
      <div class="flex flex-wrap gap-6 text-xs font-semibold">
        <label class="flex items-center gap-2"><input type="checkbox" name="cashfree_enabled" value="1" {{ !empty($gateways['cashfree_enabled']) ? 'checked' : '' }} /> Cashfree Enabled (Default)</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="razorpay_enabled" value="1" {{ !empty($gateways['razorpay_enabled']) ? 'checked' : '' }} /> Razorpay Enabled</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="cod_enabled" value="1" {{ !empty($gateways['cod_enabled']) ? 'checked' : '' }} /> Cash on Delivery (COD) Enabled</label>
      </div>
    </div>

    {{-- Top Header Announcements --}}
    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl font-bold mb-1">Top Header Offer Slider</h2>
      <p class="text-xs text-obsidian-700/70 mb-3">One announcement message per line.</p>
      <textarea name="announcements" rows="3" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs">{{ $announcements }}</textarea>
    </div>

    {{-- Social Links --}}
    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl font-bold mb-3">Social Media Links</h2>
      <div class="grid gap-3 sm:grid-cols-2">
        <div><label class="mb-1 block text-xs font-semibold">WhatsApp Number</label><input type="text" name="whatsapp" value="{{ $social['whatsapp'] ?? '918169426418' }}" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
        <div><label class="mb-1 block text-xs font-semibold">Instagram URL</label><input type="url" name="instagram" value="{{ $social['instagram'] ?? '' }}" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
        <div><label class="mb-1 block text-xs font-semibold">Facebook URL</label><input type="url" name="facebook" value="{{ $social['facebook'] ?? '' }}" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
        <div><label class="mb-1 block text-xs font-semibold">YouTube URL</label><input type="url" name="youtube" value="{{ $social['youtube'] ?? '' }}" class="w-full rounded-xl border border-gold-300 px-3 py-2 text-xs" /></div>
      </div>
    </div>

    <button class="rounded-full bg-obsidian-900 px-10 py-3.5 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Save All Settings</button>
  </form>

  {{-- Per-Category Page Banners --}}
  <div class="rounded-2xl border border-gold-300 bg-white p-6 shadow-sm">
    <h2 class="font-serif text-2xl font-bold mb-1">Category Page Banners</h2>
    <p class="text-xs text-obsidian-700/70 mb-4">Customize banner image, badge, heading &amp; description shown at the top of each category page (e.g. <code>/shop/necklaces</code>).</p>

    <div class="space-y-4">
      @foreach($categories as $cat)
        @php $cb = $categoryBanners[$cat->slug] ?? []; @endphp
        <form method="POST" action="{{ route('admin.settings.catBanner') }}" enctype="multipart/form-data" class="rounded-2xl border border-ivory-200 bg-ivory-50 p-4 space-y-3">
          @csrf
          <input type="hidden" name="category_slug" value="{{ $cat->slug }}" />
          <div class="flex items-center justify-between gap-3">
            <h3 class="font-serif text-xl font-bold text-obsidian-900">{{ $cat->name }} <span class="font-sans text-[11px] font-normal text-obsidian-700/60">(/shop/{{ $cat->slug }})</span></h3>
            @if(!empty($cb['image_url']))
              <img src="{{ $cb['image_url'] }}" class="h-10 w-24 rounded-lg object-cover border border-gold-300" />
            @endif
          </div>
          <div class="grid gap-3 sm:grid-cols-2">
            <div><label class="mb-1 block text-[11px] font-semibold">Badge</label><input type="text" name="badge" value="{{ $cb['badge'] ?? 'MIRAKI Collection' }}" class="w-full rounded-xl border border-gold-300 bg-white px-3 py-1.5 text-xs" /></div>
            <div><label class="mb-1 block text-[11px] font-semibold">Heading</label><input type="text" name="title" value="{{ $cb['title'] ?? $cat->name }}" class="w-full rounded-xl border border-gold-300 bg-white px-3 py-1.5 text-xs" /></div>
            <div class="sm:col-span-2"><label class="mb-1 block text-[11px] font-semibold">Description / Subtitle</label><input type="text" name="subtitle" value="{{ $cb['subtitle'] ?? '' }}" placeholder="Anti-tarnish, waterproof & skin-safe luxury pieces." class="w-full rounded-xl border border-gold-300 bg-white px-3 py-1.5 text-xs" /></div>
            <div><label class="mb-1 block text-[11px] font-semibold">Banner Image (optional)</label><input type="file" name="image" accept="image/*" class="w-full rounded-xl border border-gold-300 bg-white px-2.5 py-1 text-xs" /></div>
            <div class="flex items-end"><button class="w-full rounded-full bg-obsidian-900 py-2 text-xs font-bold uppercase tracking-wider text-gold-200 hover:bg-gold-600 hover:text-white">Save {{ $cat->name }} Banner</button></div>
          </div>
        </form>
      @endforeach
    </div>
  </div>
</div>
@endsection
