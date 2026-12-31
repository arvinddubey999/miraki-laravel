<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>@yield('title', 'Admin ERP') | MIRAKI JEWELS</title>
  <link rel="icon" type="image/png" href="/brand/meraqi-icon.png" />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            obsidian: { 950: '#111214', 900: '#1C1D21', 800: '#272930', 700: '#3D3F47' },
            gold: { 50: '#FBF7EE', 100: '#F5E9DB', 200: '#EFE0BE', 300: '#E0CEA8', 400: '#CEB88A', 500: '#C0A97C', 600: '#A88C5D', 700: '#8A6F42', 800: '#6B5430' },
            ivory: { 50: '#FCFAF6', 100: '#F7F3EC', 200: '#EAE2D3', 300: '#DCD0B9' },
          },
          fontFamily: {
            serif: ['"Cormorant Garamond"', 'Georgia', 'serif'],
            sans: ['Inter', 'system-ui', 'sans-serif'],
          },
        }
      }
    }
  </script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="bg-ivory-100 text-obsidian-900 font-sans antialiased" x-data="adminShell()" x-init="init()">
  <div class="flex min-h-screen">
    {{-- Obsidian Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-obsidian-950 text-ivory-100 transition-transform lg:static lg:translate-x-0" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
      <div class="flex items-center justify-between border-b border-gold-500/20 px-5 py-4">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
          <div class="flex h-10 w-10 items-center justify-center rounded-full border border-gold-400/70 bg-obsidian-900 p-1">
            <img src="/brand/meraqi-monogram.png" alt="M" class="h-full w-full object-contain" />
          </div>
          <div class="leading-none">
            <span class="font-serif text-xl font-bold tracking-[0.14em] text-white">MIRA<span class="text-gold-400">KI</span></span>
            <p class="text-[8px] font-bold uppercase tracking-[0.34em] text-gold-400 mt-0.5">ERP ADMIN</p>
          </div>
        </a>
        <button @click="sidebarOpen = false" class="lg:hidden text-ivory-200">✕</button>
      </div>

      @php
        $navItems = [
          ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => '📊', 'badge' => null],
          ['route' => 'admin.accounting', 'label' => 'Accounting & CA Pack', 'icon' => '🧾', 'badge' => 'ca'],
          ['route' => 'admin.labels', 'label' => 'Barcode & QR Print', 'icon' => '🏷️', 'badge' => null],
          ['route' => 'admin.scanner', 'label' => 'Gun Scanner Stock', 'icon' => '🔫', 'badge' => null],
          ['route' => 'admin.categories', 'label' => 'Categories & Order', 'icon' => '🗂️', 'badge' => null],
          ['route' => 'admin.products', 'label' => 'Products & Specs', 'icon' => '💍', 'badge' => null],
          ['route' => 'admin.import', 'label' => 'Bulk Excel Import', 'icon' => '📥', 'badge' => null],
          ['route' => 'admin.banners', 'label' => 'Hero Slider Banners', 'icon' => '🖼️', 'badge' => null],
          ['route' => 'admin.storefront.labels', 'label' => 'Storefront & Labels', 'icon' => '✨', 'badge' => 'ui'],
          ['route' => 'admin.promotions', 'label' => 'B1GX & Coupons', 'icon' => '🎁', 'badge' => null],
          ['route' => 'admin.payments', 'label' => 'Payment Gateways', 'icon' => '💳', 'badge' => null],
          ['route' => 'admin.messaging', 'label' => 'Email/SMS/WhatsApp', 'icon' => '💬', 'badge' => null],
          ['route' => 'admin.enquiries', 'label' => 'Enquiries Log', 'icon' => '✉️', 'badge' => 'enquiries'],
          ['route' => 'admin.reviews', 'label' => 'Reviews Manager', 'icon' => '⭐', 'badge' => null],
          ['route' => 'admin.returns', 'label' => 'Returns & Exchange', 'icon' => '🔄', 'badge' => 'returns'],
          ['route' => 'admin.analytics', 'label' => 'Deep Analytics', 'icon' => '📈', 'badge' => null],
          ['route' => 'admin.inventory', 'label' => 'Inventory Ledger', 'icon' => '🗃️', 'badge' => null],
          ['route' => 'admin.orders', 'label' => 'Orders & Invoices', 'icon' => '📦', 'badge' => 'orders'],
          ['route' => 'admin.customers', 'label' => 'Customers', 'icon' => '👥', 'badge' => null],
          ['route' => 'admin.reports', 'label' => 'GST & Sales Reports', 'icon' => '📊', 'badge' => null],
          ['route' => 'admin.settings', 'label' => 'Settings', 'icon' => '⚙️', 'badge' => null],
        ];
      @endphp

      <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-xs font-medium">
        @foreach($navItems as $item)
          @php $active = request()->routeIs($item['route']); @endphp
          <a href="{{ route($item['route']) }}" class="flex items-center justify-between rounded-xl px-3.5 py-2.5 transition {{ $active ? 'bg-gold-500 text-obsidian-950 font-bold' : 'text-ivory-200/80 hover:bg-obsidian-800 hover:text-gold-200' }}">
            <span class="flex items-center gap-2.5">
              <span>{{ $item['icon'] }}</span>
              <span>{{ $item['label'] }}</span>
            </span>
            @if($item['badge'] === 'orders')
              <span x-show="counts.orders > 0" x-text="counts.orders" class="rounded-full bg-rose-600 px-2 py-0.5 text-[10px] font-bold text-white animate-pulse"></span>
            @elseif($item['badge'] === 'enquiries')
              <span x-show="counts.enquiries > 0" x-text="counts.enquiries" class="rounded-full bg-rose-600 px-2 py-0.5 text-[10px] font-bold text-white animate-pulse"></span>
            @elseif($item['badge'] === 'returns')
              <span x-show="counts.returns > 0" x-text="counts.returns" class="rounded-full bg-rose-600 px-2 py-0.5 text-[10px] font-bold text-white animate-pulse"></span>
            @elseif($item['badge'] === 'ui')
              <span class="rounded-full bg-obsidian-700 px-1.5 py-0.5 text-[9px] font-bold uppercase text-gold-300">UI</span>
            @elseif($item['badge'] === 'ca')
              <span class="rounded-full bg-obsidian-700 px-1.5 py-0.5 text-[9px] font-bold uppercase text-emerald-300">CA</span>
            @endif
          </a>
        @endforeach
      </nav>

      <div class="border-t border-gold-500/20 p-4 space-y-2">
        <a href="{{ route('home') }}" target="_blank" class="block rounded-xl border border-gold-500/35 py-2 text-center text-xs font-semibold text-gold-300 hover:bg-gold-500 hover:text-obsidian-950">↗ View Storefront</a>
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button class="w-full rounded-xl bg-rose-900/50 py-2 text-xs font-semibold text-rose-200 hover:bg-rose-700 hover:text-white">Logout</button>
        </form>
      </div>
    </aside>

    {{-- Overlay for mobile sidebar --}}
    <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-black/50 lg:hidden" x-cloak></div>

    {{-- Main Workspace --}}
    <div class="flex flex-1 flex-col min-w-0">
      <header class="sticky top-0 z-20 flex items-center justify-between border-b border-gold-200 bg-white/95 px-4 py-3 backdrop-blur-md lg:px-6">
        <div class="flex items-center gap-3">
          <button @click="sidebarOpen = true" class="rounded-lg border border-gold-200 p-1.5 lg:hidden">☰</button>
          <h1 class="font-serif text-2xl font-bold text-obsidian-900">@yield('heading', 'Dashboard')</h1>
        </div>

        <div class="flex items-center gap-3">
          {{-- Live Notification Bell (10s polling without page refresh!) --}}
          <div class="relative" @click.outside="bellOpen = false">
            <button @click="bellOpen = !bellOpen" class="relative rounded-full border border-gold-300 bg-ivory-50 p-2 hover:bg-gold-100">
              <span class="text-base">🔔</span>
              <span x-show="counts.total > 0" x-text="counts.total" class="absolute -right-1 -top-1 flex h-5 min-w-[20px] items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white animate-bounce"></span>
            </button>

            <div x-show="bellOpen" x-cloak class="absolute right-0 mt-2 w-80 overflow-hidden rounded-2xl border border-gold-300 bg-white shadow-2xl z-50">
              <div class="flex items-center justify-between border-b border-ivory-200 bg-obsidian-900 px-4 py-2.5 text-gold-200">
                <span class="text-xs font-bold uppercase tracking-wider">Live Alerts (<span x-text="counts.total"></span>)</span>
                <button @click="markAllRead()" class="text-[10px] font-semibold underline hover:text-white">Mark All Read</button>
              </div>
              <div class="max-h-80 overflow-y-auto divide-y divide-ivory-100">
                <template x-if="counts.recent.length === 0">
                  <div class="p-6 text-center text-xs text-obsidian-700/60">No unread alerts right now 🎉</div>
                </template>
                <template x-for="n in counts.recent" :key="n.id">
                  <a :href="notifLink(n.type)" @click="markOneRead(n.id)" class="block p-3 hover:bg-gold-50">
                    <p class="text-xs font-bold text-obsidian-900" x-text="n.title"></p>
                    <p class="mt-0.5 text-[11px] text-obsidian-700/75 line-clamp-2" x-text="n.message"></p>
                  </a>
                </template>
              </div>
            </div>
          </div>

          <div class="hidden sm:block text-right text-xs leading-tight">
            <p class="font-bold text-obsidian-900">{{ auth()->user()->name }}</p>
            <p class="text-[10px] uppercase tracking-wider text-gold-700">Administrator</p>
          </div>
        </div>
      </header>

      <main class="flex-1 p-4 lg:p-6">
        @if(session('success'))
          <div class="mb-4 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">{{ session('success') }}</div>
        @endif
        @if($errors->any())
          <div class="mb-4 rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-800">{{ $errors->first() }}</div>
        @endif

        @yield('content')
      </main>
    </div>
  </div>

  {{-- Live New Alert Toast Popup --}}
  <div x-show="liveToast" x-cloak class="fixed bottom-5 right-5 z-50 max-w-sm rounded-2xl border border-gold-400 bg-obsidian-950 p-4 text-gold-100 shadow-2xl">
    <div class="flex items-start justify-between gap-3">
      <div>
        <p class="text-[10px] font-bold uppercase tracking-widest text-gold-400">🔔 New Alert</p>
        <p class="mt-1 text-xs font-semibold" x-text="liveToast"></p>
      </div>
      <button @click="liveToast = ''" class="text-xs text-ivory-200/70">✕</button>
    </div>
  </div>

  <script>
    function adminShell() {
      return {
        sidebarOpen: false,
        bellOpen: false,
        liveToast: '',
        lastTotal: null,
        counts: { total: 0, orders: 0, enquiries: 0, returns: 0, recent: [] },
        init() {
          this.poll();
          setInterval(() => this.poll(), 10000);
        },
        async poll() {
          try {
            const res = await fetch('/admin/notifications/summary', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const json = await res.json();
            if (this.lastTotal !== null && json.total > this.lastTotal && json.recent?.length) {
              this.liveToast = json.recent[0].title;
              setTimeout(() => { this.liveToast = ''; }, 6000);
            }
            this.lastTotal = json.total;
            this.counts = json;
          } catch (e) {}
        },
        notifLink(type) {
          if (type === 'ADMIN_ORDER') return '/admin/orders';
          if (type === 'ADMIN_ENQUIRY') return '/admin/enquiries';
          if (type === 'ADMIN_RETURN') return '/admin/returns';
          return '/admin';
        },
        async markOneRead(id) {
          await fetch('/admin/notifications/mark-read', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify({ id })
          });
          this.poll();
        },
        async markAllRead() {
          await fetch('/admin/notifications/mark-read', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify({})
          });
          this.poll();
        }
      }
    }
  </script>
</body>
</html>
