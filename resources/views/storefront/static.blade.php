@extends('layouts.storefront')
@section('title', $title . ' | MIRAKI JEWELS')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-12 lg:px-6">
  <div class="rounded-3xl border border-gold-200 bg-white p-8 sm:p-12 shadow-sm">
    <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-gold-700">MIRAKI JEWELS</p>
    <h1 class="mt-1 font-serif text-4xl sm:text-5xl text-obsidian-900 border-b border-gold-200 pb-4">{{ $title }}</h1>

    <div class="mt-6 space-y-4 text-sm leading-relaxed text-obsidian-800">
      @if($page === 'about')
        <p>Welcome to <strong>MIRAKI JEWELS</strong> — your trusted online destination for modern anti-tarnish, skin-safe, everyday luxury jewellery.</p>
        <p>Every piece in our curated collection of Necklaces, Earrings, Mangalsutras, Bangles &amp; Bracelets, and Rings is crafted for lasting shine, featherlight comfort, and effortless elegance for both daily wear and festive celebrations.</p>
        <p>We operate online-only with Pan-India doorstep delivery. For any queries, reach us at <a href="mailto:mirakijewels.india@gmail.com" class="font-semibold text-gold-700 underline">mirakijewels.india@gmail.com</a> or WhatsApp <strong>+91 8169426418</strong>.</p>
      @elseif($page === 'shipping')
        <p>We offer <strong>FREE Pan-India Delivery</strong> on all orders placed on mirakijewels.in.</p>
        <p>Orders are typically processed and dispatched within 24–48 business hours via our trusted courier partner <strong>Delhivery One</strong>. Standard delivery takes 3–7 business days depending on your pincode.</p>
        <p>Once shipped, you can track your parcel live on our <a href="{{ route('track.order') }}" class="font-semibold text-gold-700 underline">Track Order</a> page using your mobile number, email, order ID, or AWB number.</p>
      @elseif($page === 'returns')
        <p>For damaged, defective, or incorrect items, please record a quick unboxing video and submit an <a href="{{ route('exchange') }}" class="font-semibold text-gold-700 underline">Exchange / Return Request</a> within 48 hours of delivery.</p>
        <p>Items must be unused, unworn, and returned in original packaging. Once approved, our team will coordinate pickup or replacement promptly.</p>
      @elseif($page === 'privacy')
        <p>MIRAKI JEWELS respects your privacy. We collect only the details necessary (name, mobile number, email, and shipping address) to fulfil your orders and provide customer support.</p>
        <p>We never sell or rent your personal information to third parties. Contact us at <a href="mailto:mirakijewels.india@gmail.com" class="font-semibold text-gold-700 underline">mirakijewels.india@gmail.com</a> for any privacy requests.</p>
      @else
        <p>By placing an order on <strong>https://mirakijewels.in</strong>, you agree to our pricing, shipping, and exchange policies.</p>
        <p>All product photographs are captured to reflect true finish and colour as accurately as possible. Slight variations may occur due to lighting or screen settings.</p>
      @endif
    </div>
  </div>
</div>
@endsection
