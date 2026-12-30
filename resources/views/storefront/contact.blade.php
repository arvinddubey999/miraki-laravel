@extends('layouts.storefront')
@section('title', 'Contact Us | MIRAKI JEWELS')

@section('content')
@php
  $storeProfile = \App\Models\SiteSetting::getValue('store_profile', ['phone' => '+91 8169426418', 'email' => 'mirakijewels.india@gmail.com']);
  $socialLinks = \App\Models\SiteSetting::getValue('social_links', ['instagram' => 'https://www.instagram.com/miraqijewels/', 'whatsapp' => '918169426418']);
@endphp
<div class="mx-auto max-w-5xl px-4 py-12 lg:px-6">
  <div class="text-center mb-10">
    <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-gold-700">Customer Support</p>
    <h1 class="mt-1 font-serif text-5xl text-obsidian-900">Contact MIRAKI JEWELS</h1>
    <p class="mt-2 text-sm text-obsidian-700/75">We're here to assist you with orders, styling, exchanges, and support.</p>
  </div>

  <div class="grid gap-8 md:grid-cols-5">
    <div class="md:col-span-2 rounded-3xl bg-obsidian-900 p-8 text-ivory-100 space-y-6">
      <div>
        <h2 class="font-serif text-3xl text-gold-300">Get in Touch</h2>
        <ul class="mt-4 space-y-3 text-sm text-ivory-200/85">
          <li>Online store only</li>
          <li>📞 {{ $storeProfile['phone'] ?? '+91 8169426418' }}</li>
          <li>✉️ <a href="mailto:{{ $storeProfile['email'] ?? 'mirakijewels.india@gmail.com' }}" class="underline">{{ $storeProfile['email'] ?? 'mirakijewels.india@gmail.com' }}</a></li>
        </ul>
      </div>
      <div class="border-t border-white/10 pt-5">
        <h3 class="font-serif text-xl text-gold-300">Customer Service Hours</h3>
        <p class="mt-1 text-xs text-ivory-200/75">Monday to Saturday | 10:30 AM – 6:30 PM</p>
        <p class="text-[11px] text-ivory-200/50">(Closed on Sundays &amp; National Holidays)</p>
      </div>
      <div class="space-y-2 text-xs">
        <a href="https://wa.me/{{ preg_replace('/\D/', '', $socialLinks['whatsapp'] ?? '918169426418') }}" target="_blank" class="block rounded-full bg-[#25D366] py-2.5 text-center font-bold text-white">Chat on WhatsApp</a>
        @if(!empty($socialLinks['instagram']))
          <a href="{{ $socialLinks['instagram'] }}" target="_blank" class="block rounded-full border border-gold-400/50 py-2.5 text-center font-bold text-gold-200 hover:bg-gold-500 hover:text-obsidian-950">Follow on Instagram</a>
        @endif
      </div>
    </div>

    <div class="md:col-span-3 rounded-3xl border border-gold-200 bg-white p-8 shadow-sm">
      <h2 class="font-serif text-3xl text-obsidian-900 mb-5">Send Us a Message</h2>
      <form method="POST" action="{{ route('contact.submit') }}" class="space-y-4">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="mb-1 block text-xs font-semibold">Your Name *</label>
            <input type="text" name="name" required class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold">Email Address *</label>
            <input type="email" name="email" required class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm" />
          </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="mb-1 block text-xs font-semibold">Phone / WhatsApp Number</label>
            <input type="text" name="phone" class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold">Subject</label>
            <input type="text" name="subject" placeholder="Order query, product question..." class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm" />
          </div>
        </div>
        <div>
          <label class="mb-1 block text-xs font-semibold">Message *</label>
          <textarea name="message" rows="5" required placeholder="Tell us about your order, design query, or assistance you need..." class="w-full rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm"></textarea>
        </div>
        <button class="rounded-full bg-obsidian-900 px-8 py-3 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Send Enquiry</button>
      </form>
    </div>
  </div>
</div>
@endsection
