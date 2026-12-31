@extends('layouts.admin')
@section('title', 'Storefront Display & Labels')
@section('heading', 'Storefront Display & Labels')

@section('content')
<div x-data="storefrontLabelsApp()" class="space-y-6">
  {{-- Subtitle + Top Save --}}
  <div class="flex flex-wrap items-center justify-between gap-4">
    <p class="text-xs text-obsidian-700/75">Control category banners, marquee offer tickers, SALE ENDS IN timers, product card labels, prepaid free gift, and checkout payment offers.</p>
    <button type="button" @click="saveCurrentTab()" :disabled="saving" class="inline-flex items-center gap-2 rounded-full bg-obsidian-950 px-6 py-2.5 text-xs font-bold uppercase tracking-wider text-gold-200 shadow hover:bg-gold-600 hover:text-white disabled:opacity-50">
      <span>💾</span>
      <span x-text="saving ? 'Saving...' : 'Save All Changes'"></span>
    </button>
  </div>

  {{-- Feedback Toast --}}
  <div x-show="notice" x-cloak class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-xs font-semibold text-emerald-800" x-text="notice"></div>

  {{-- Tabs Bar --}}
  <div class="flex flex-wrap gap-2">
    <button type="button" @click="tab = 'labels'" :class="tab === 'labels' ? 'bg-obsidian-950 text-gold-200 border-obsidian-950' : 'bg-white text-obsidian-800 border-gold-300 hover:bg-gold-50'" class="rounded-full border px-4 py-2 text-xs font-bold transition">
      🏷️ Product Card Labels (SS 8)
    </button>
    <button type="button" @click="tab = 'category'" :class="tab === 'category' ? 'bg-obsidian-950 text-gold-200 border-obsidian-950' : 'bg-white text-obsidian-800 border-gold-300 hover:bg-gold-50'" class="rounded-full border px-4 py-2 text-xs font-bold transition">
      🖼️ Category Banners, Ticker &amp; Timer
    </button>
    <button type="button" @click="tab = 'prepaid'" :class="tab === 'prepaid' ? 'bg-obsidian-950 text-gold-200 border-obsidian-950' : 'bg-white text-obsidian-800 border-gold-300 hover:bg-gold-50'" class="rounded-full border px-4 py-2 text-xs font-bold transition">
      🎁 Prepaid Free Gift Offer
    </button>
    <button type="button" @click="tab = 'payment'" :class="tab === 'payment' ? 'bg-obsidian-950 text-gold-200 border-obsidian-950' : 'bg-white text-obsidian-800 border-gold-300 hover:bg-gold-50'" class="rounded-full border px-4 py-2 text-xs font-bold transition">
      💳 Checkout Payment Offers (SS 4)
    </button>
  </div>

  {{-- TAB 1: Product Card Labels & Live Preview (SS 11) --}}
  <div x-show="tab === 'labels'" class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-5">
      <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm space-y-4">
        <div>
          <h2 class="font-serif text-2xl font-bold text-obsidian-900">Default Card Labels (SS 8)</h2>
          <p class="text-xs text-obsidian-700/70">All 3 labels below are <strong>HIDDEN</strong> by default. Enable any label and optionally type custom text to override it on every product card.</p>
        </div>

        <div class="rounded-xl border border-ivory-200 bg-ivory-50/70 p-4 space-y-2">
          <div class="flex items-center justify-between">
            <label class="text-xs font-bold text-obsidian-900">1. BESTSELLER Badge</label>
            <input type="checkbox" x-model="labels.showBestseller" class="h-4 w-4 accent-gold-600" />
          </div>
          <input type="text" x-model="labels.bestsellerText" placeholder="Custom text (leave blank for BESTSELLER)" class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2 text-xs" />
        </div>

        <div class="rounded-xl border border-ivory-200 bg-ivory-50/70 p-4 space-y-2">
          <div class="flex items-center justify-between">
            <label class="text-xs font-bold text-obsidian-900">2. Discount Badge (e.g. 7% Off)</label>
            <input type="checkbox" x-model="labels.showDiscount" class="h-4 w-4 accent-gold-600" />
          </div>
          <input type="text" x-model="labels.discountText" placeholder="Custom text (leave blank for auto e.g. 7% Off)" class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2 text-xs" />
        </div>

        <div class="rounded-xl border border-ivory-200 bg-ivory-50/70 p-4 space-y-2">
          <div class="flex items-center justify-between">
            <label class="text-xs font-bold text-obsidian-900">3. Metal Purity &amp; Weight Pill (e.g. 22K Gold • 21.8g)</label>
            <input type="checkbox" x-model="labels.showMetalPill" class="h-4 w-4 accent-gold-600" />
          </div>
          <input type="text" x-model="labels.metalPillText" placeholder="Custom text (leave blank for auto e.g. 22K Gold • 21.8g)" class="w-full rounded-xl border border-gold-200 bg-white px-3.5 py-2 text-xs" />
        </div>

        <div class="grid gap-3 sm:grid-cols-2 pt-1">
          <label class="flex items-center gap-2 rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs font-semibold">
            <input type="checkbox" x-model="labels.showRatingsOnlyIfReviewed" class="h-4 w-4 accent-gold-600" />
            Show ratings only if reviewed
          </label>
          <select x-model="labels.priceFormat" class="rounded-xl border border-gold-200 bg-white px-3.5 py-2.5 text-xs font-semibold">
            <option value="rs_dec">Price format: Rs. 599.00</option>
            <option value="rs_int">Price format: Rs. 599</option>
            <option value="inr_dec">Price format: ₹599.00</option>
            <option value="inr_int">Price format: ₹599</option>
          </select>
        </div>
      </div>

      {{-- Global Left & Right Corner Strip Badges --}}
      <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm space-y-4">
        <div>
          <h2 class="font-serif text-2xl font-bold text-obsidian-900">Global Left &amp; Right Corner Strip Badges</h2>
          <p class="text-xs text-obsidian-700/70">Fallback for all products unless overridden per category in Tab 2.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <div class="rounded-xl border border-ivory-200 bg-ivory-50/70 p-4 space-y-3">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold">Left Corner Badge</span>
              <input type="checkbox" x-model="labels.leftBadge.enabled" class="h-4 w-4 accent-gold-600" />
            </div>
            <input type="text" x-model="labels.leftBadge.text" placeholder="ANTI TARNISH" class="w-full rounded-xl border border-gold-200 bg-white px-3 py-2 text-xs" />
            <div class="flex items-center gap-4 text-[11px] font-semibold">
              <label class="flex items-center gap-1.5">BG <input type="color" x-model="labels.leftBadge.bg" class="h-6 w-10 rounded border border-gold-300 cursor-pointer" /></label>
              <label class="flex items-center gap-1.5">Text <input type="color" x-model="labels.leftBadge.color" class="h-6 w-10 rounded border border-gold-300 cursor-pointer" /></label>
            </div>
          </div>

          <div class="rounded-xl border border-ivory-200 bg-ivory-50/70 p-4 space-y-3">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold">Right Corner Badge</span>
              <input type="checkbox" x-model="labels.rightBadge.enabled" class="h-4 w-4 accent-obsidian-900" />
            </div>
            <input type="text" x-model="labels.rightBadge.text" placeholder="FREE GIFT ON PREPAID" class="w-full rounded-xl border border-gold-200 bg-white px-3 py-2 text-xs" />
            <div class="flex items-center gap-4 text-[11px] font-semibold">
              <label class="flex items-center gap-1.5">BG <input type="color" x-model="labels.rightBadge.bg" class="h-6 w-10 rounded border border-gold-300 cursor-pointer" /></label>
              <label class="flex items-center gap-1.5">Text <input type="color" x-model="labels.rightBadge.color" class="h-6 w-10 rounded border border-gold-300 cursor-pointer" /></label>
            </div>
          </div>
        </div>
      </div>
    </div>

    {{-- Live Card Preview --}}
    <div class="h-fit rounded-2xl border border-gold-200 bg-white p-5 shadow-sm lg:sticky lg:top-20">
      <p class="mb-3 text-[10px] font-bold uppercase tracking-[0.2em] text-obsidian-700/70">Live Card Preview</p>
      <div class="overflow-hidden rounded-2xl border border-ivory-200 bg-white shadow-sm">
        <div class="flex w-full text-[9px] font-bold uppercase tracking-wider" x-show="labels.leftBadge.enabled || labels.rightBadge.enabled">
          <div x-show="labels.leftBadge.enabled" :style="'background:' + labels.leftBadge.bg + ';color:' + labels.leftBadge.color" class="flex-1 truncate px-2 py-1 text-center" x-text="labels.leftBadge.text || 'LEFT BADGE'"></div>
          <div x-show="labels.rightBadge.enabled" :style="'background:' + labels.rightBadge.bg + ';color:' + labels.rightBadge.color" class="flex-1 truncate px-2 py-1 text-center" x-text="labels.rightBadge.text || 'RIGHT BADGE'"></div>
        </div>
        <div class="relative flex aspect-square items-center justify-center bg-ivory-200/70 text-xs text-obsidian-700/50">
          Product Photo
          <div class="absolute left-2.5 top-2.5 flex flex-col gap-1 items-start">
            <span x-show="labels.showBestseller" class="rounded bg-obsidian-950 px-2 py-0.5 text-[9px] font-bold uppercase text-white" x-text="labels.bestsellerText || 'BESTSELLER'"></span>
            <span x-show="labels.showDiscount" class="rounded bg-white px-2 py-0.5 text-[9px] font-bold text-obsidian-900 shadow-sm" x-text="labels.discountText || '7% Off'"></span>
          </div>
          <span x-show="labels.showMetalPill" class="absolute bottom-2.5 left-2.5 rounded-full bg-white/95 px-2.5 py-0.5 text-[9px] font-bold text-obsidian-900 shadow-sm" x-text="labels.metalPillText || '22K Gold • 21.8g'"></span>
        </div>
        <div class="p-3.5">
          <p class="font-serif text-base font-medium text-obsidian-900">Sample Heritage Design</p>
          <div class="mt-1 flex items-baseline gap-2">
            <span class="text-sm font-bold text-rose-800" x-text="samplePrice(599)"></span>
            <span class="text-xs text-obsidian-700/45 line-through" x-text="samplePrice(899)"></span>
          </div>
          <p class="mt-1 text-[10px] text-amber-500">★★★★★ <span class="text-obsidian-700/60">(12)</span></p>
        </div>
      </div>
    </div>
  </div>

  {{-- TAB 2: Category Banners, Ticker, Timer & Badges (SS 8 Pill Selector!) --}}
  <div x-show="tab === 'category'" x-cloak class="space-y-5">
    <div class="rounded-2xl border border-gold-200 bg-white p-4 shadow-sm flex flex-wrap items-center gap-2">
      @foreach($categories as $cat)
        <button type="button"
                @click="selectedSlug = '{{ $cat->slug }}'"
                :class="selectedSlug === '{{ $cat->slug }}' ? 'bg-obsidian-950 text-gold-200 border-obsidian-950 shadow-sm' : 'bg-ivory-50 text-obsidian-800 border-gold-200 hover:bg-gold-50'"
                class="rounded-full border px-4 py-1.5 text-xs font-bold transition">
          {{ $cat->name }}
        </button>
      @endforeach
    </div>

    <div class="grid gap-5 lg:grid-cols-2" x-show="activeCat">
      {{-- Category Banner Slider --}}
      <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm space-y-3">
        <div class="flex items-center justify-between">
          <h3 class="font-serif text-2xl font-bold">Category Banner Slider</h3>
          <label class="flex items-center gap-2 text-xs font-bold">
            <input type="checkbox" x-model="activeCat.showBanner" class="h-4 w-4 accent-gold-600" /> Show Banner
          </label>
        </div>

        <div class="space-y-3">
          <template x-for="(slide, si) in activeCat.slides" :key="si">
            <div class="rounded-xl border border-ivory-200 bg-ivory-50 p-3 space-y-2">
              <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase text-gold-800" x-text="'Slide #' + (si + 1)"></span>
                <button type="button" @click="activeCat.slides.splice(si, 1)" class="text-[11px] font-bold text-rose-700 hover:underline">Remove</button>
              </div>
              <input type="text" x-model="slide.badge" placeholder="Badge (e.g. SIGNATURE EDIT)" class="w-full rounded-lg border border-gold-200 bg-white px-3 py-1.5 text-xs" />
              <input type="text" x-model="slide.title" placeholder="Headline Title" class="w-full rounded-lg border border-gold-200 bg-white px-3 py-1.5 text-xs" />
              <input type="text" x-model="slide.subtitle" placeholder="Short subtitle" class="w-full rounded-lg border border-gold-200 bg-white px-3 py-1.5 text-xs" />
              <div class="flex items-center gap-2">
                <input type="text" x-model="slide.image_url" placeholder="/images/banners/..." class="flex-1 rounded-lg border border-gold-200 bg-white px-3 py-1.5 text-xs" />
                <label class="cursor-pointer rounded-lg border border-gold-400 bg-white px-3 py-1.5 text-[11px] font-bold hover:bg-gold-50">
                  Upload
                  <input type="file" accept="image/*" class="hidden" @change="uploadSlideImg($event, si)" />
                </label>
              </div>
              <img x-show="slide.image_url" :src="slide.image_url" class="h-20 w-full rounded-lg object-cover border border-gold-200" />
            </div>
          </template>
        </div>

        <button type="button" @click="activeCat.slides.push({ badge: 'MIRAKI COLLECTION', title: '', subtitle: '', image_url: '' })" class="rounded-full border border-gold-400 px-4 py-2 text-xs font-bold hover:bg-gold-50">+ Add Banner Slide</button>
      </div>

      <div class="space-y-5">
        {{-- Moving Marquee Ticker (Multiple Lines, Flush on Banner Bottom — SS 1 & SS 2) --}}
        <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm space-y-3">
          <div class="flex items-center justify-between gap-2">
            <div>
              <h3 class="font-serif text-2xl font-bold">Moving Marquee Ticker</h3>
              <p class="text-[11px] text-obsidian-700/65">Appears flush on the bottom edge of the category banner. Add multiple lines separated by ○.</p>
            </div>
            <label class="flex items-center gap-2 text-xs font-bold shrink-0">
              <input type="checkbox" x-model="activeCat.ticker.enabled" class="h-4 w-4 accent-gold-600" /> Enable Ticker
            </label>
          </div>

          <div class="space-y-2">
            <template x-for="(txt, ti) in activeCat.ticker.texts" :key="ti">
              <div class="flex items-center gap-2">
                <input type="text" x-model="activeCat.ticker.texts[ti]" placeholder="e.g. BUY 1 GET 2 FREE or FREE ORGANISER WORTH ₹199 ON PREPAID" class="flex-1 rounded-xl border border-gold-200 px-3.5 py-2 text-xs" />
                <button type="button" @click="activeCat.ticker.texts.splice(ti, 1)" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50" title="Remove">🗑</button>
              </div>
            </template>
            <button type="button" @click="if(!Array.isArray(activeCat.ticker.texts)) activeCat.ticker.texts = []; activeCat.ticker.texts.push('')" class="rounded-full border border-gold-400 px-3.5 py-1 text-[11px] font-bold hover:bg-gold-50">+ Add Ticker Line</button>
          </div>

          <label class="flex items-center gap-2 text-xs text-obsidian-700/80">
            <input type="checkbox" x-model="activeCat.ticker.onlyWithB1gx" class="h-4 w-4 accent-gold-600" />
            Show ONLY when an active B1GX offer exists on this category
          </label>
          <div class="flex items-center gap-5 text-xs font-semibold">
            <label class="flex items-center gap-2">Background <input type="color" x-model="activeCat.ticker.bg" class="h-6 w-12 rounded border border-gold-300 cursor-pointer" /></label>
            <label class="flex items-center gap-2">Text Color <input type="color" x-model="activeCat.ticker.color" class="h-6 w-12 rounded border border-gold-300 cursor-pointer" /></label>
          </div>
          <div x-show="(activeCat.ticker.texts || []).filter(t => t && t.trim()).length > 0"
               :style="'background:' + activeCat.ticker.bg + ';color:' + activeCat.ticker.color"
               class="overflow-hidden rounded-lg px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-center truncate"
               x-text="(activeCat.ticker.texts || []).filter(t => t && t.trim()).join('   ○   ')"></div>
        </div>

        {{-- SALE ENDS IN Timer + PDP Bonus Toggle --}}
        <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm space-y-3">
          <div class="flex items-center justify-between">
            <h3 class="font-serif text-2xl font-bold">⏱ SALE ENDS IN Timer</h3>
            <label class="flex items-center gap-2 text-xs font-bold">
              <input type="checkbox" x-model="activeCat.timer.enabled" class="h-4 w-4 accent-gold-600" /> Show on This Page &amp; PDP
            </label>
          </div>
          <div class="grid gap-2.5 sm:grid-cols-2">
            <input type="text" x-model="activeCat.timer.title" placeholder="SALE ENDS IN" class="rounded-xl border border-gold-200 px-3 py-2 text-xs" />
            <input type="text" x-model="activeCat.timer.subtitle" placeholder="Exclusive deals — grab yours before the timer runs out" class="rounded-xl border border-gold-200 px-3 py-2 text-xs" />
            <select x-model="activeCat.timer.style" class="rounded-xl border border-gold-200 bg-white px-3 py-2 text-xs font-semibold">
              <option value="dark_gold">Style: Dark Gold Luxury Box (SS 4)</option>
              <option value="light_gold">Style: Light Gold Boxes (SS 1)</option>
            </select>
            <input type="number" min="1" x-model.number="activeCat.timer.hours" placeholder="Hours (e.g. 12)" class="rounded-xl border border-gold-200 px-3 py-2 text-xs" />
          </div>
          <label class="flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50/70 px-3.5 py-2.5 text-xs font-semibold text-obsidian-900">
            <input type="checkbox" x-model="activeCat.showPrepaidBonusOnPdp" class="h-4 w-4 accent-gold-600" />
            Show "GET FREE GIFT WORTH ₹<span x-text="prepaid.giftWorth || 199"></span> ON PREPAID ORDERS" banner on Product Detail Page (SS 4) for this category
          </label>
        </div>
      </div>
    </div>

    {{-- Per-Category Corner Badges --}}
    <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm space-y-4" x-show="activeCat">
      <div>
        <h3 class="font-serif text-2xl font-bold">Product Corner Badges for “<span x-text="selectedSlug"></span>”</h3>
        <p class="text-xs text-obsidian-700/70">Applies to ALL products inside this category (overrides Global Badges in Tab 1).</p>
      </div>
      <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-ivory-200 bg-ivory-50/70 p-4 space-y-3">
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold">Left Badge</span>
            <input type="checkbox" x-model="activeCat.leftBadge.enabled" class="h-4 w-4 accent-gold-600" />
          </div>
          <input type="text" x-model="activeCat.leftBadge.text" placeholder="e.g. ANTI TARNISH or BUY 1 GET 2 FREE" class="w-full rounded-xl border border-gold-200 bg-white px-3 py-2 text-xs" />
          <div class="flex items-center gap-4 text-[11px] font-semibold">
            <label class="flex items-center gap-1.5">BG <input type="color" x-model="activeCat.leftBadge.bg" class="h-6 w-10 rounded border border-gold-300 cursor-pointer" /></label>
            <label class="flex items-center gap-1.5">Text <input type="color" x-model="activeCat.leftBadge.color" class="h-6 w-10 rounded border border-gold-300 cursor-pointer" /></label>
          </div>
        </div>
        <div class="rounded-xl border border-ivory-200 bg-ivory-50/70 p-4 space-y-3">
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold">Right Badge</span>
            <input type="checkbox" x-model="activeCat.rightBadge.enabled" class="h-4 w-4 accent-obsidian-900" />
          </div>
          <input type="text" x-model="activeCat.rightBadge.text" placeholder="e.g. FREE GIFT ON PREPAID or 6 MONTH WARRANTY" class="w-full rounded-xl border border-gold-200 bg-white px-3 py-2 text-xs" />
          <div class="flex items-center gap-4 text-[11px] font-semibold">
            <label class="flex items-center gap-1.5">BG <input type="color" x-model="activeCat.rightBadge.bg" class="h-6 w-10 rounded border border-gold-300 cursor-pointer" /></label>
            <label class="flex items-center gap-1.5">Text <input type="color" x-model="activeCat.rightBadge.color" class="h-6 w-10 rounded border border-gold-300 cursor-pointer" /></label>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- TAB 3: Prepaid Free Gift Offer (SS 13) --}}
  <div x-show="tab === 'prepaid'" x-cloak class="max-w-3xl rounded-2xl border border-gold-200 bg-white p-6 shadow-sm space-y-5">
    <div class="flex items-center justify-between border-b border-ivory-200 pb-4">
      <div>
        <h2 class="font-serif text-2xl font-bold">Prepaid Free Gift &amp; Extra Discount</h2>
        <p class="text-xs text-obsidian-700/70">Shown on Product Detail Pages (when enabled per category in Tab 2), Cart &amp; Checkout.</p>
      </div>
      <label class="flex items-center gap-2 text-xs font-bold">
        <input type="checkbox" x-model="prepaid.active" class="h-4 w-4 accent-gold-600" /> Active
      </label>
    </div>

    <div class="space-y-4">
      <div>
        <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-obsidian-700/75">Cart &amp; Checkout Banner Text</label>
        <input type="text" x-model="prepaid.bannerText" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs" />
      </div>
      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-obsidian-700/75">Free Gift Name</label>
          <input type="text" x-model="prepaid.giftName" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs" />
        </div>
        <div>
          <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-obsidian-700/75">Gift Worth (₹)</label>
          <input type="number" x-model.number="prepaid.giftWorth" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs" />
        </div>
        <div>
          <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-obsidian-700/75">Extra Prepaid Discount (₹)</label>
          <input type="number" x-model.number="prepaid.extraDiscount" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs" />
        </div>
        <div>
          <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-obsidian-700/75">Min Order Value (₹)</label>
          <input type="number" x-model.number="prepaid.minOrderValue" class="w-full rounded-xl border border-gold-200 px-3.5 py-2.5 text-xs" />
        </div>
      </div>

      <div class="rounded-xl bg-rose-600 px-5 py-4 text-center text-white shadow">
        <p class="text-sm font-extrabold uppercase tracking-wide">🎁 <span x-text="prepaid.bannerText"></span></p>
        <p class="mt-0.5 text-[11px] text-white/90" x-text="prepaid.giftName + ' (Worth ₹' + prepaid.giftWorth + ')' + (prepaid.extraDiscount > 0 ? ' + ₹' + prepaid.extraDiscount + ' Extra Off' : '')"></p>
      </div>
    </div>
  </div>

  {{-- TAB 4: Checkout Payment Offers (SS 14) --}}
  <div x-show="tab === 'payment'" x-cloak class="space-y-4">
    <template x-for="(offer, oi) in paymentOffers" :key="oi">
      <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm space-y-3">
        <div class="flex items-center justify-between">
          <label class="flex items-center gap-2 text-xs font-bold">
            <input type="checkbox" x-model="offer.enabled" class="h-4 w-4 accent-gold-600" />
            <span x-text="offer.name || 'New Payment Offer'"></span>
          </label>
          <button type="button" @click="paymentOffers.splice(oi, 1)" class="text-rose-600 hover:text-rose-800 text-xs font-bold">🗑 Remove</button>
        </div>
        <div class="grid gap-3 sm:grid-cols-3">
          <input type="text" x-model="offer.name" placeholder="Provider Name (e.g. Google Pay)" class="rounded-xl border border-gold-200 px-3 py-2 text-xs" />
          <input type="text" x-model="offer.shortLabel" placeholder="Short Label (e.g. GPay)" class="rounded-xl border border-gold-200 px-3 py-2 text-xs" />
          <label class="flex items-center gap-2 rounded-xl border border-gold-200 px-3 py-2 text-xs font-semibold">
            Color <input type="color" x-model="offer.color" class="h-6 w-12 rounded cursor-pointer" />
          </label>
        </div>
        <input type="text" x-model="offer.headline" placeholder="Upto ₹200 cashback on using Google Pay" class="w-full rounded-xl border border-gold-200 px-3 py-2 text-xs" />
        <div class="grid gap-3 sm:grid-cols-2">
          <input type="text" x-model="offer.validity" placeholder="Valid On Payments Of ₹199 Or More" class="rounded-xl border border-gold-200 px-3 py-2 text-xs" />
          <input type="text" x-model="offer.description" placeholder="Auto-applied on eligible prepaid orders." class="rounded-xl border border-gold-200 px-3 py-2 text-xs" />
        </div>
      </div>
    </template>
    <button type="button" @click="paymentOffers.push({ enabled: true, name: '', shortLabel: '', color: '#3B82F6', headline: '', validity: '', description: '' })" class="rounded-full border border-gold-400 bg-white px-5 py-2 text-xs font-bold hover:bg-gold-50">+ Add Payment Offer</button>
  </div>
</div>

<script>
function storefrontLabelsApp() {
  return {
    tab: @js($activeTab),
    saving: false,
    notice: '',
    selectedSlug: @js($selectedCategory),
    labels: @js($labels),
    catConfigs: @js($allCatConfigs),
    prepaid: @js($prepaidGift),
    paymentOffers: @js($paymentOffers),
    get activeCat() {
      return this.catConfigs[this.selectedSlug] || null;
    },
    samplePrice(n) {
      const f = this.labels.priceFormat || 'rs_dec';
      if (f === 'rs_int') return 'Rs. ' + Number(n).toLocaleString('en-IN');
      if (f === 'inr_dec') return '₹' + Number(n).toLocaleString('en-IN', { minimumFractionDigits: 2 });
      if (f === 'inr_int') return '₹' + Number(n).toLocaleString('en-IN');
      return 'Rs. ' + Number(n).toLocaleString('en-IN', { minimumFractionDigits: 2 });
    },
    showNotice(msg) {
      this.notice = msg;
      setTimeout(() => { if (this.notice === msg) this.notice = ''; }, 3500);
    },
    csrf() {
      return document.querySelector('meta[name=csrf-token]').content;
    },
    async uploadSlideImg(e, slideIdx) {
      const file = e.target.files[0];
      if (!file) return;
      const fd = new FormData();
      fd.append('image', file);
      const res = await fetch('/admin/storefront-labels/upload-slide', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json' },
        body: fd
      });
      const json = await res.json();
      if (json.ok) {
        this.activeCat.slides[slideIdx].image_url = json.url;
        this.showNotice('Banner image uploaded!');
      }
    },
    async saveCurrentTab() {
      this.saving = true;
      try {
        if (this.tab === 'labels') {
          await fetch('/admin/storefront-labels/save-labels', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json' },
            body: JSON.stringify({
              ...this.labels,
              left_enabled: this.labels.leftBadge.enabled,
              left_text: this.labels.leftBadge.text,
              left_bg: this.labels.leftBadge.bg,
              left_color: this.labels.leftBadge.color,
              right_enabled: this.labels.rightBadge.enabled,
              right_text: this.labels.rightBadge.text,
              right_bg: this.labels.rightBadge.bg,
              right_color: this.labels.rightBadge.color,
            })
          });
          this.showNotice('Product Card Labels & Global Badges saved live!');
        } else if (this.tab === 'category' && this.activeCat) {
          await fetch('/admin/storefront-labels/save-category', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json' },
            body: JSON.stringify({
              category_slug: this.selectedSlug,
              showBanner: this.activeCat.showBanner,
              slides: this.activeCat.slides,
              ticker_enabled: this.activeCat.ticker.enabled,
              ticker_text: (this.activeCat.ticker.texts || []).filter(t => t && t.trim())[0] || '',
              ticker_texts: (this.activeCat.ticker.texts || []).filter(t => t && t.trim()),
              ticker_onlyWithB1gx: this.activeCat.ticker.onlyWithB1gx,
              ticker_bg: this.activeCat.ticker.bg,
              ticker_color: this.activeCat.ticker.color,
              timer_enabled: this.activeCat.timer.enabled,
              timer_title: this.activeCat.timer.title,
              timer_subtitle: this.activeCat.timer.subtitle,
              timer_style: this.activeCat.timer.style,
              timer_hours: this.activeCat.timer.hours,
              showPrepaidBonusOnPdp: this.activeCat.showPrepaidBonusOnPdp,
              left_enabled: this.activeCat.leftBadge.enabled,
              left_text: this.activeCat.leftBadge.text,
              left_bg: this.activeCat.leftBadge.bg,
              left_color: this.activeCat.leftBadge.color,
              right_enabled: this.activeCat.rightBadge.enabled,
              right_text: this.activeCat.rightBadge.text,
              right_bg: this.activeCat.rightBadge.bg,
              right_color: this.activeCat.rightBadge.color,
            })
          });
          this.showNotice('Saved settings for category "' + this.selectedSlug + '"!');
        } else if (this.tab === 'prepaid') {
          await fetch('/admin/storefront-labels/save-prepaid', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json' },
            body: JSON.stringify(this.prepaid)
          });
          this.showNotice('Prepaid Free Gift Offer saved live!');
        } else if (this.tab === 'payment') {
          await fetch('/admin/storefront-labels/save-payment-offers', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json' },
            body: JSON.stringify({ offers: this.paymentOffers })
          });
          this.showNotice('Checkout Payment Offers saved live!');
        }
      } catch (e) {
        alert('Save failed. Please try again.');
      } finally {
        this.saving = false;
      }
    }
  }
}
</script>
@endsection
