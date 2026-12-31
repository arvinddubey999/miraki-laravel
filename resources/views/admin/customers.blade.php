@extends('layouts.admin')
@section('title', 'Customers & Support Tracking')
@section('heading', '👥 Customers Intelligence & Tracking')

@section('content')
<div x-data="customersPage(@js($customers))" class="space-y-6">
  <p class="-mt-3 text-xs text-obsidian-700/70">Identify best customers, track return-prone customers &amp; pincodes, and click any customer to view all live orders, tracking AWBs &amp; return history during support calls.</p>

  {{-- Top KPI Cards --}}
  <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl border border-gold-300 bg-obsidian-950 p-5 text-white shadow-sm">
      <p class="text-[10px] font-bold uppercase tracking-wider text-gold-300">👑 Best Customer (Spend)</p>
      <p class="mt-1 font-serif text-2xl font-bold truncate">{{ $topCustomer['name'] ?? '—' }}</p>
      <p class="text-xs text-gold-200 mt-0.5">₹{{ number_format($topCustomer['lifetime_spend'] ?? 0) }} • {{ $topCustomer['orders_count'] ?? 0 }} order(s)</p>
    </div>
    <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
      <p class="text-[10px] font-bold uppercase tracking-wider text-obsidian-700/65">🔁 Most Orders</p>
      <p class="mt-1 font-serif text-2xl font-bold text-obsidian-900 truncate">{{ $mostOrdersCustomer['name'] ?? '—' }}</p>
      <p class="text-xs text-emerald-700 font-semibold mt-0.5">{{ $mostOrdersCustomer['orders_count'] ?? 0 }} order(s) placed</p>
    </div>
    <div class="rounded-2xl border border-rose-200 bg-rose-50/50 p-5 shadow-sm">
      <p class="text-[10px] font-bold uppercase tracking-wider text-rose-700">⚠ Highest Returns</p>
      <p class="mt-1 font-serif text-2xl font-bold text-rose-900 truncate">{{ $mostReturnsCustomer['name'] ?? 'None' }}</p>
      <p class="text-xs text-rose-700 font-semibold mt-0.5">{{ $mostReturnsCustomer['returns_count'] ?? 0 }} return(s)</p>
    </div>
    <div class="rounded-2xl border border-gold-200 bg-white p-5 shadow-sm">
      <p class="text-[10px] font-bold uppercase tracking-wider text-obsidian-700/65">Total Customers</p>
      <p class="mt-1 font-serif text-2xl font-bold text-obsidian-900">{{ $customers->count() }}</p>
      <p class="text-xs text-obsidian-700/65 mt-0.5">Click any row for full tracking</p>
    </div>
  </div>

  {{-- Search & Sort Controls --}}
  <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-gold-200 bg-white p-4 shadow-sm">
    <input type="text" x-model="q" placeholder="Search by name, phone, email, city or pincode..." class="flex-1 min-w-[220px] rounded-full border border-gold-200 bg-ivory-50 px-4 py-2 text-xs focus:outline-none" />
    <select x-model="sortBy" class="rounded-full border border-gold-200 bg-ivory-50 px-4 py-2 text-xs font-semibold">
      <option value="spend">Sort: Best Spend First</option>
      <option value="orders">Sort: Most Orders First</option>
      <option value="returns">Sort: Most Returns First</option>
    </select>
  </div>

  {{-- Customers Table (SS 1 + Enhanced) --}}
  <div class="rounded-2xl border border-gold-200 bg-white shadow-sm overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
        <tr>
          <th class="px-4 py-3">Customer</th>
          <th class="px-4 py-3">Phone / Email</th>
          <th class="px-4 py-3">Location / Pincode</th>
          <th class="px-4 py-3 text-center">Orders</th>
          <th class="px-4 py-3 text-right">Lifetime Spend</th>
          <th class="px-4 py-3 text-center">Returns</th>
          <th class="px-4 py-3 text-center">Status</th>
          <th class="px-4 py-3 text-right">Support</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-ivory-100">
        <template x-for="(c, idx) in filtered()" :key="c.phone + c.email + idx">
          <tr class="hover:bg-ivory-50">
            <td class="px-4 py-3">
              <div class="flex items-center gap-2">
                <span class="font-bold text-obsidian-900" x-text="c.name"></span>
                <span x-show="idx === 0 && sortBy === 'spend' && c.lifetime_spend > 0" class="rounded-full bg-gold-200 px-2 py-0.5 text-[9px] font-bold text-obsidian-900">👑 VIP</span>
              </div>
              <p class="text-[10px] text-obsidian-700/55" x-text="'GSTIN: ' + c.gstin"></p>
            </td>
            <td class="px-4 py-3">
              <p class="font-medium" x-text="c.phone"></p>
              <p class="text-[10px] text-obsidian-700/60" x-text="c.email"></p>
            </td>
            <td class="px-4 py-3">
              <p x-text="c.city || '—'"></p>
              <p class="font-mono text-[10px] text-obsidian-700/60" x-text="c.pincode"></p>
            </td>
            <td class="px-4 py-3 text-center font-bold" x-text="c.orders_count"></td>
            <td class="px-4 py-3 text-right font-bold" x-text="'₹' + Number(c.lifetime_spend).toLocaleString('en-IN')"></td>
            <td class="px-4 py-3 text-center">
              <span :class="c.returns_count > 0 ? 'bg-rose-100 text-rose-700' : 'bg-ivory-100 text-obsidian-700/50'" class="rounded-full px-2.5 py-0.5 text-[10px] font-bold" x-text="c.returns_count"></span>
            </td>
            <td class="px-4 py-3 text-center">
              <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700">Active</span>
            </td>
            <td class="px-4 py-3 text-right whitespace-nowrap">
              <button type="button" @click="selected = c" class="rounded-full bg-obsidian-950 px-3.5 py-1.5 text-[10px] font-bold text-gold-200 hover:bg-gold-600 hover:text-white">Track Orders</button>
            </td>
          </tr>
        </template>
        <tr x-show="filtered().length === 0">
          <td colspan="8" class="px-4 py-10 text-center text-obsidian-700/60">No matching customers found.</td>
        </tr>
      </tbody>
    </table>
  </div>

  {{-- Return Hotspots by Pincode & Location --}}
  <div class="rounded-2xl border border-gold-200 bg-white p-6 shadow-sm">
    <h2 class="font-serif text-2xl font-bold text-obsidian-900 mb-1">Return Hotspots by Pincode &amp; Location</h2>
    <p class="text-xs text-obsidian-700/65 mb-4">Identify areas/pincodes generating the most returns or exchanges.</p>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-ivory-50 text-[10px] uppercase tracking-wider text-obsidian-700/70">
          <tr>
            <th class="px-4 py-2.5">Pincode</th>
            <th class="px-4 py-2.5">City / Location</th>
            <th class="px-4 py-2.5 text-right">Return / Exchange Count</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-ivory-100">
          @forelse($returnHotspots as $hs)
            <tr>
              <td class="px-4 py-2.5 font-mono font-bold">{{ $hs['pincode'] }}</td>
              <td class="px-4 py-2.5">{{ $hs['city'] }}</td>
              <td class="px-4 py-2.5 text-right"><span class="rounded-full bg-rose-100 px-3 py-0.5 text-[10px] font-bold text-rose-700">{{ $hs['count'] }}</span></td>
            </tr>
          @empty
            <tr><td colspan="3" class="px-4 py-6 text-center text-obsidian-700/60">No return hotspots logged yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  {{-- Customer Support Order & Tracking Drawer Modal --}}
  <div x-show="selected" x-cloak class="fixed inset-0 z-50 flex justify-end bg-black/60" @click.self="selected = null">
    <div class="flex h-full w-full max-w-xl flex-col bg-ivory-50 shadow-2xl overflow-y-auto p-6 space-y-5" x-show="selected">
      <div class="flex items-start justify-between border-b border-gold-200 pb-4">
        <div>
          <p class="text-[10px] font-bold uppercase tracking-widest text-gold-700">Customer 360° Support View</p>
          <h2 class="font-serif text-3xl font-bold text-obsidian-900" x-text="selected?.name"></h2>
          <p class="text-xs text-obsidian-700/75" x-text="(selected?.phone || '') + ' • ' + (selected?.email || '')"></p>
        </div>
        <button type="button" @click="selected = null" class="rounded-full p-2 text-lg hover:bg-ivory-200">✕</button>
      </div>

      <div class="grid grid-cols-3 gap-3 text-center">
        <div class="rounded-xl border border-gold-200 bg-white p-3">
          <p class="text-[10px] font-bold uppercase text-obsidian-700/60">Orders</p>
          <p class="text-xl font-bold" x-text="selected?.orders_count || 0"></p>
        </div>
        <div class="rounded-xl border border-gold-200 bg-white p-3">
          <p class="text-[10px] font-bold uppercase text-obsidian-700/60">Spend</p>
          <p class="text-xl font-bold text-emerald-700" x-text="'₹' + Number(selected?.lifetime_spend || 0).toLocaleString('en-IN')"></p>
        </div>
        <div class="rounded-xl border border-rose-200 bg-white p-3">
          <p class="text-[10px] font-bold uppercase text-rose-700">Returns</p>
          <p class="text-xl font-bold text-rose-700" x-text="selected?.returns_count || 0"></p>
        </div>
      </div>

      <div class="space-y-3">
        <h3 class="font-serif text-xl font-bold">Orders &amp; Live Shipping Tracking</h3>
        <template x-if="(selected?.orders || []).length === 0">
          <p class="rounded-xl border border-ivory-200 bg-white p-4 text-xs text-obsidian-700/60">No orders placed yet.</p>
        </template>
        <template x-for="ord in (selected?.orders || [])" :key="ord.id">
          <div class="rounded-2xl border border-gold-200 bg-white p-4 text-xs space-y-2">
            <div class="flex items-center justify-between">
              <span class="font-mono font-bold text-obsidian-900" x-text="ord.order_number"></span>
              <span class="rounded-full bg-gold-100 px-2.5 py-0.5 text-[10px] font-bold" x-text="ord.status"></span>
            </div>
            <p class="text-obsidian-700/70" x-text="ord.date + ' • ' + ord.payment_method + ' (' + ord.payment_status + ') • ₹' + Number(ord.total).toLocaleString('en-IN')"></p>
            <p class="text-obsidian-800" x-text="'Items: ' + (ord.items || []).join(', ')"></p>
            <p class="text-[11px] text-obsidian-700/75" x-show="ord.address" x-text="'📍 ' + ord.address"></p>
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-ivory-100">
              <span class="font-mono text-[11px] font-bold text-emerald-700" x-text="ord.tracking_number ? ('AWB: ' + ord.tracking_number) : 'AWB Pending Dispatch'"></span>
              <div class="flex gap-2">
                <a :href="'/invoice/' + ord.id + '/pdf'" target="_blank" class="rounded-full bg-obsidian-900 px-3 py-1 text-[10px] font-bold text-gold-200">Invoice PDF</a>
                <a :href="'/track-order?q=' + ord.order_number" target="_blank" class="rounded-full border border-gold-400 px-3 py-1 text-[10px] font-bold">Track Page</a>
              </div>
            </div>
          </div>
        </template>
      </div>

      <div class="space-y-2" x-show="(selected?.returns || []).length > 0">
        <h3 class="font-serif text-xl font-bold text-rose-800">Return / Exchange History</h3>
        <template x-for="r in (selected?.returns || [])" :key="r.request_number">
          <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-3 text-xs">
            <div class="flex justify-between font-bold">
              <span x-text="r.request_number + ' (' + r.type + ')'"></span>
              <span x-text="r.status"></span>
            </div>
            <p class="mt-0.5" x-text="r.product_name + ' — ' + r.reason"></p>
          </div>
        </template>
      </div>
    </div>
  </div>
</div>

<script>
function customersPage(all) {
  return {
    all, q: '', sortBy: 'spend', selected: null,
    filtered() {
      const term = (this.q || '').trim().toLowerCase();
      let list = this.all.filter(c => {
        if (!term) return true;
        return [c.name, c.phone, c.email, c.city, c.pincode].some(v => String(v || '').toLowerCase().includes(term));
      });
      if (this.sortBy === 'orders') list.sort((a, b) => b.orders_count - a.orders_count);
      else if (this.sortBy === 'returns') list.sort((a, b) => b.returns_count - a.returns_count);
      else list.sort((a, b) => b.lifetime_spend - a.lifetime_spend);
      return list;
    }
  }
}
</script>
@endsection
