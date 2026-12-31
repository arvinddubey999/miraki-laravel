@extends('layouts.admin')
@section('title', 'Store, Invoice & Social Settings')
@section('heading', 'Store, Invoice & Social Settings')

@section('content')
<div class="space-y-6">
  <p class="-mt-3 text-xs text-obsidian-700/70">Control whether Office Address and GSTIN appear on customer invoices (hidden by default for online-only stores) and manage social media links.</p>

  <form method="POST" action="{{ route('admin.settings.save') }}" class="space-y-6">
    @csrf

    <div class="grid gap-6 lg:grid-cols-2">
      {{-- Left Card: Invoice Brand, Address & GSTIN (SS 9) --}}
      <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm space-y-4">
        <h2 class="font-serif text-2xl font-bold text-obsidian-900">Invoice Brand, Address &amp; GSTIN</h2>
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-obsidian-700/75">Brand Name</label>
            <input type="text" name="storeName" value="{{ $profile['storeName'] ?? 'MIRAKI JEWELS' }}" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-sm" />
          </div>
          <div>
            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-obsidian-700/75">Legal Name (Optional)</label>
            <input type="text" name="legalName" value="{{ $profile['legalName'] ?? '' }}" placeholder="Leave blank to hide" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-sm" />
          </div>
          <div>
            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-obsidian-700/75">Support Phone</label>
            <input type="text" name="phone" value="{{ $profile['phone'] ?? '+91 8169426418' }}" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-sm" />
          </div>
          <div>
            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-obsidian-700/75">Support Email</label>
            <input type="email" name="email" value="{{ $profile['email'] ?? 'mirakijewels.india@gmail.com' }}" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-sm" />
          </div>
        </div>

        <div class="rounded-xl border border-ivory-200 bg-ivory-50/70 p-4 space-y-2">
          <div class="flex items-center justify-between">
            <label class="text-[11px] font-bold uppercase tracking-wider text-obsidian-800">Office / Business Address</label>
            <label class="flex items-center gap-1.5 text-xs font-medium text-obsidian-700">
              <input type="checkbox" name="showAddressOnInvoice" value="1" {{ !empty($profile['showAddressOnInvoice']) ? 'checked' : '' }} class="accent-gold-600" /> Visible on Invoice
            </label>
          </div>
          <textarea name="address" rows="2" placeholder="Keep blank for online-only store — enter address & enable checkbox when ready" class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2 text-xs">{{ $profile['address'] ?? '' }}</textarea>
        </div>

        <div class="rounded-xl border border-ivory-200 bg-ivory-50/70 p-4 space-y-2">
          <div class="flex items-center justify-between">
            <label class="text-[11px] font-bold uppercase tracking-wider text-obsidian-800">GSTIN Number</label>
            <label class="flex items-center gap-1.5 text-xs font-medium text-obsidian-700">
              <input type="checkbox" name="showGstinOnInvoice" value="1" {{ !empty($profile['showGstinOnInvoice']) ? 'checked' : '' }} class="accent-gold-600" /> Visible on Invoice
            </label>
          </div>
          <input type="text" name="gstin" value="{{ $profile['gstin'] ?? '' }}" placeholder="ENTER GSTIN WHEN REGISTERED (HIDDEN BY DEFAULT)" class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2 text-xs uppercase" />
          <p class="text-[10px] text-obsidian-700/60">When hidden/blank, invoices automatically display <strong>INVOICE</strong> without any GSTIN number or office address.</p>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div><label class="mb-1 block text-[11px] font-bold uppercase text-obsidian-700/75">State</label><input type="text" name="state" value="{{ $profile['state'] ?? '' }}" class="w-full rounded-xl border border-gold-200 px-3 py-2 text-xs" /></div>
          <div><label class="mb-1 block text-[11px] font-bold uppercase text-obsidian-700/75">State Code</label><input type="text" name="stateCode" value="{{ $profile['stateCode'] ?? '27' }}" class="w-full rounded-xl border border-gold-200 px-3 py-2 text-xs" /></div>
        </div>
      </div>

      {{-- Right Card: Social Media Links (SS 9) --}}
      <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm space-y-3">
        <div>
          <h2 class="font-serif text-2xl font-bold text-obsidian-900">🌐 Social Media Links (Footer &amp; Storefront)</h2>
          <p class="text-xs text-obsidian-700/70">Only filled links appear as clickable luxury icons in your website footer.</p>
        </div>
        <div><label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-obsidian-700/75">Instagram Page URL</label><input type="url" name="instagram" value="{{ $social['instagram'] ?? '' }}" placeholder="https://www.instagram.com/miraqijewels/" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" /></div>
        <div><label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-obsidian-700/75">Facebook Page URL</label><input type="url" name="facebook" value="{{ $social['facebook'] ?? '' }}" placeholder="https://www.facebook.com/yourpage/" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" /></div>
        <div><label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-obsidian-700/75">X (Twitter) URL</label><input type="url" name="twitter" value="{{ $social['twitter'] ?? '' }}" placeholder="https://x.com/yourhandle" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" /></div>
        <div><label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-obsidian-700/75">Pinterest URL</label><input type="url" name="pinterest" value="{{ $social['pinterest'] ?? '' }}" placeholder="https://www.pinterest.com/yourpage/" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" /></div>
        <div><label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-obsidian-700/75">YouTube Channel URL</label><input type="url" name="youtube" value="{{ $social['youtube'] ?? '' }}" placeholder="https://www.youtube.com/@yourchannel" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" /></div>
        <div><label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-obsidian-700/75">WhatsApp Number (with 91)</label><input type="text" name="whatsapp" value="{{ $social['whatsapp'] ?? '918169426418' }}" class="w-full rounded-xl border border-gold-200 px-3.5 py-2 text-xs" /></div>
      </div>
    </div>

    {{-- Keep existing Payment Gateways + Announcements preserved cleanly --}}
    <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
      <h2 class="font-serif text-xl font-bold mb-2">Payment Gateways</h2>
      <div class="flex flex-wrap gap-6 text-xs font-semibold">
        <label class="flex items-center gap-2"><input type="checkbox" name="cashfree_enabled" value="1" {{ !empty($gateways['cashfree_enabled']) ? 'checked' : '' }} /> Cashfree Enabled (Default)</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="razorpay_enabled" value="1" {{ !empty($gateways['razorpay_enabled']) ? 'checked' : '' }} /> Razorpay Enabled</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="cod_enabled" value="1" {{ !empty($gateways['cod_enabled']) ? 'checked' : '' }} /> Cash on Delivery (COD) Enabled</label>
      </div>
      <textarea name="announcements" class="hidden">{{ $announcements }}</textarea>
    </div>

    <button class="rounded-full bg-obsidian-950 px-8 py-3 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">
      💾 Save Invoice &amp; Social Settings
    </button>
  </form>

  {{-- Bottom Row: Brand Palette & Active Promotional Coupons (SS 9) --}}
  <div class="grid gap-6 lg:grid-cols-2">
    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <h2 class="font-serif text-2xl font-bold text-obsidian-900 mb-4">Brand Palette</h2>
      <div class="flex flex-wrap gap-4 text-[10px]">
        <div class="text-center"><div class="h-12 w-12 rounded-xl bg-[#C8A97C] shadow-inner"></div><p class="mt-1 font-bold">#C8A97C</p><p class="text-obsidian-700/60">Gold</p></div>
        <div class="text-center"><div class="h-12 w-12 rounded-xl bg-[#A88C5D] shadow-inner"></div><p class="mt-1 font-bold">#A88C5D</p><p class="text-obsidian-700/60">Antique</p></div>
        <div class="text-center"><div class="h-12 w-12 rounded-xl bg-[#E8CEA8] shadow-inner"></div><p class="mt-1 font-bold">#E8CEA8</p><p class="text-obsidian-700/60">Highlight</p></div>
        <div class="text-center"><div class="h-12 w-12 rounded-xl bg-[#1C1D21] shadow-inner"></div><p class="mt-1 font-bold">#1C1D21</p><p class="text-obsidian-700/60">Obsidian</p></div>
        <div class="text-center"><div class="h-12 w-12 rounded-xl border border-gold-200 bg-[#FCFAF6]"></div><p class="mt-1 font-bold">#FCFAF6</p><p class="text-obsidian-700/60">Ivory</p></div>
      </div>
    </div>

    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
      <div class="flex items-center justify-between mb-3">
        <h2 class="font-serif text-2xl font-bold text-obsidian-900">Active Promotional Coupons</h2>
        <a href="{{ route('admin.promotions') }}" class="text-xs font-bold text-gold-700 hover:underline">Manage →</a>
      </div>
      @if($coupons->count())
        <div class="space-y-2">
          @foreach($coupons as $c)
            <div class="flex items-center justify-between rounded-xl border border-ivory-200 bg-ivory-50 px-3.5 py-2 text-xs">
              <span class="font-mono font-bold text-obsidian-900">{{ $c->code }}</span>
              <span class="text-obsidian-700/75">{{ $c->discount_type === 'PERCENTAGE' ? $c->discount_value . '% OFF' : '₹' . $c->discount_value . ' OFF' }} • Min ₹{{ number_format($c->min_order_value) }}</span>
            </div>
          @endforeach
        </div>
      @else
        <p class="text-xs text-obsidian-700/60">No coupons loaded yet.</p>
      @endif
    </div>
  </div>
</div>
@endsection
