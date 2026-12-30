@extends('layouts.admin')
@section('title', 'Settings & Invoice Controls')
@section('heading', 'Store, Invoice & Gateway Settings')

@section('content')
<form method="POST" action="{{ route('admin.settings.save') }}" class="space-y-6 max-w-4xl">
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

  {{-- Payment Gateways --}}
  <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
    <h2 class="font-serif text-2xl font-bold mb-3">Payment Gateways (Checkout Visibility)</h2>
    <div class="flex flex-wrap gap-6 text-xs font-semibold">
      <label class="flex items-center gap-2"><input type="checkbox" name="razorpay_enabled" value="1" {{ !empty($gateways['razorpay_enabled']) ? 'checked' : '' }} /> Razorpay Enabled</label>
      <label class="flex items-center gap-2"><input type="checkbox" name="cashfree_enabled" value="1" {{ !empty($gateways['cashfree_enabled']) ? 'checked' : '' }} /> Cashfree Enabled</label>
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
@endsection
