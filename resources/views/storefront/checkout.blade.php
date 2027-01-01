@extends('layouts.storefront')
@section('title', 'Checkout | MIRAKI JEWELS')

@section('content')
<div class="mx-auto w-full max-w-6xl overflow-x-hidden px-3 py-6 sm:px-4 sm:py-10 lg:px-6" x-data="checkoutPage()">
  <div class="mb-6 border-b border-gold-200 pb-4 sm:mb-8">
    <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-gold-700">Secure Order</p>
    <h1 class="font-serif text-3xl text-obsidian-900 sm:text-4xl">Checkout</h1>
  </div>

  {{-- Order Success Screen --}}
  <template x-if="placedOrder">
    <div class="mx-auto max-w-2xl rounded-3xl border border-emerald-300 bg-white p-6 text-center shadow-lg sm:p-10">
      <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-3xl text-emerald-700">✓</div>
      <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Thank You for Your Order!</p>
      <h2 class="mt-2 font-serif text-3xl text-obsidian-900 sm:text-4xl" x-text="placedOrder.order_number"></h2>
      <p class="mt-2 text-sm text-obsidian-700/80">Invoice #: <strong x-text="placedOrder.invoice_number"></strong></p>
      <p class="mt-1 text-lg font-bold text-obsidian-900" x-text="'Total: ₹' + Number(placedOrder.grand_total).toLocaleString('en-IN') + ' (' + placedOrder.payment_method + ')'"></p>
      <div class="mt-8 flex flex-wrap justify-center gap-3">
        <a :href="'/invoice/' + placedOrder.id + '/pdf'" target="_blank" class="rounded-full bg-obsidian-900 px-6 py-3 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Download Invoice PDF</a>
        <a href="{{ route('account', ['tab' => 'orders']) }}" class="rounded-full border border-gold-400 px-6 py-3 text-xs font-bold uppercase tracking-widest text-obsidian-900 hover:bg-gold-50">View My Orders</a>
      </div>
    </div>
  </template>

  @guest
    <div class="rounded-3xl border border-gold-300 bg-white p-6 text-center shadow-sm sm:p-10">
      <h2 class="font-serif text-2xl text-obsidian-900 sm:text-3xl">Sign in to complete your order</h2>
      <p class="mt-2 text-sm text-obsidian-700/75">Please login or create a free account so we can verify your mobile number, save your shipping address, and track your delivery.</p>
      <div class="mt-6 flex flex-wrap justify-center gap-3">
        <a href="{{ route('login') }}" class="rounded-full bg-obsidian-900 px-8 py-3 text-xs font-bold uppercase tracking-widest text-gold-200 hover:bg-gold-600 hover:text-white">Sign In</a>
        <a href="{{ route('register') }}" class="rounded-full border border-gold-400 px-8 py-3 text-xs font-bold uppercase tracking-widest text-obsidian-900 hover:bg-gold-50">Create Account</a>
      </div>
    </div>
  @else
    <div x-show="!placedOrder" class="grid w-full grid-cols-1 gap-6 lg:grid-cols-3 lg:gap-8">
      <div class="min-w-0 space-y-5 lg:col-span-2 lg:space-y-6">
        {{-- Saved Addresses Quick Pick --}}
        @if($addresses->count())
          <div class="w-full min-w-0 rounded-2xl border border-gold-200 bg-white p-4 shadow-sm sm:p-5">
            <h2 class="mb-3 font-serif text-xl text-obsidian-900 sm:text-2xl">Saved Addresses</h2>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
              @foreach($addresses as $addr)
                <button type="button" @click="pickAddress(@js($addr))" class="w-full min-w-0 rounded-xl border border-gold-200 bg-ivory-50 p-3 text-left text-xs transition hover:border-gold-500">
                  <div class="flex items-center justify-between gap-2">
                    <span class="truncate font-bold text-obsidian-900">{{ $addr->label }} — {{ $addr->full_name }}</span>
                    @if($addr->is_default)<span class="shrink-0 rounded bg-gold-200 px-1.5 py-0.5 text-[9px] font-bold">PRIMARY</span>@endif
                  </div>
                  <p class="mt-1 break-words text-obsidian-700/80">{{ $addr->line1 }}, {{ $addr->city }}, {{ $addr->state }} - {{ $addr->pincode }}</p>
                  <p class="mt-0.5 text-obsidian-700/60">{{ $addr->phone }}</p>
                </button>
              @endforeach
            </div>
          </div>
        @endif

        {{-- Shipping Details Form --}}
        <div class="w-full min-w-0 rounded-2xl border border-gold-200 bg-white p-4 shadow-sm sm:p-6">
          <h2 class="mb-4 font-serif text-xl text-obsidian-900 sm:text-2xl">Shipping Details</h2>
          <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 sm:gap-4">
            <div class="min-w-0">
              <label class="mb-1 block text-xs font-semibold text-obsidian-700">Full Name *</label>
              <input x-model="form.customer_name" type="text" class="w-full min-w-0 rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm focus:border-gold-600 focus:outline-none" />
            </div>
            <div class="min-w-0">
              <label class="mb-1 block text-xs font-semibold text-obsidian-700">Mobile Number *</label>
              <input x-model="form.customer_phone" type="tel" class="w-full min-w-0 rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm focus:border-gold-600 focus:outline-none" />
            </div>
            <div class="min-w-0 sm:col-span-2">
              <label class="mb-1 block text-xs font-semibold text-obsidian-700">Email Address</label>
              <input x-model="form.customer_email" type="email" class="w-full min-w-0 rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm focus:border-gold-600 focus:outline-none" />
            </div>
            <div class="min-w-0 sm:col-span-2">
              <label class="mb-1 block text-xs font-semibold text-obsidian-700">Full Address (House/Flat, Building, Street, Area) *</label>
              <input x-model="form.line1" type="text" class="w-full min-w-0 rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm focus:border-gold-600 focus:outline-none" />
            </div>
            <div class="min-w-0">
              <label class="mb-1 block text-xs font-semibold text-obsidian-700">City *</label>
              <input x-model="form.city" type="text" class="w-full min-w-0 rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm focus:border-gold-600 focus:outline-none" />
            </div>
            <div class="min-w-0">
              <label class="mb-1 block text-xs font-semibold text-obsidian-700">State *</label>
              <input x-model="form.state" type="text" class="w-full min-w-0 rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm focus:border-gold-600 focus:outline-none" />
            </div>
            <div class="min-w-0 sm:col-span-2">
              <label class="mb-1 block text-xs font-semibold text-obsidian-700">Pincode *</label>
              <div class="flex w-full min-w-0 gap-2">
                <input x-model="form.pincode" type="text" inputmode="numeric" maxlength="6" placeholder="e.g. 394210" class="min-w-0 flex-1 rounded-xl border border-gold-300 px-3.5 py-2.5 text-sm focus:border-gold-600 focus:outline-none" />
                <button type="button" @click="checkPin()" class="shrink-0 rounded-xl border border-gold-400 bg-white px-4 py-2 text-xs font-bold hover:bg-gold-50">Check</button>
              </div>
              <p x-show="pinMsg" x-text="pinMsg" class="mt-1.5 text-[11px] font-semibold" :class="pinOk ? 'text-emerald-700' : 'text-rose-700'"></p>
            </div>
          </div>
        </div>

        {{-- Payment Gateway Selection --}}
        <div class="w-full min-w-0 rounded-2xl border border-gold-200 bg-white p-4 shadow-sm sm:p-6">
          <h2 class="mb-4 font-serif text-xl text-obsidian-900 sm:text-2xl">Payment Method</h2>
          <div class="space-y-3">
            @if(!empty($gateways['razorpay_enabled']))
              <label class="flex w-full min-w-0 cursor-pointer items-start gap-3 rounded-xl border border-gold-300 p-3.5 transition sm:items-center sm:p-4" :class="form.payment_method === 'RAZORPAY' ? 'bg-gold-50 border-gold-600' : 'bg-white'">
                <input type="radio" x-model="form.payment_method" value="RAZORPAY" class="mt-1 shrink-0 accent-obsidian-900 sm:mt-0" />
                <div class="min-w-0 flex-1">
                  <p class="break-words text-sm font-bold leading-snug">Razorpay (UPI / Cards / NetBanking / Wallets)</p>
                  <p class="text-[11px] text-obsidian-700/70">Prepaid instant checkout</p>
                </div>
              </label>
            @endif
            @if(!empty($gateways['cashfree_enabled']))
              <label class="flex w-full min-w-0 cursor-pointer items-start gap-3 rounded-xl border border-gold-300 p-3.5 transition sm:items-center sm:p-4" :class="form.payment_method === 'CASHFREE' ? 'bg-gold-50 border-gold-600' : 'bg-white'">
                <input type="radio" x-model="form.payment_method" value="CASHFREE" class="mt-1 shrink-0 accent-obsidian-900 sm:mt-0" />
                <div class="min-w-0 flex-1">
                  <p class="break-words text-sm font-bold leading-snug">Cashfree Payments (0% Promo Fee)</p>
                  <p class="text-[11px] text-obsidian-700/70">UPI, Cards &amp; Instant Wallets</p>
                </div>
              </label>
            @endif
            @if(!empty($gateways['cod_enabled']))
              <label class="flex w-full min-w-0 cursor-pointer items-start gap-3 rounded-xl border border-gold-300 p-3.5 transition sm:items-center sm:p-4" :class="form.payment_method === 'COD' ? 'bg-gold-50 border-gold-600' : 'bg-white'">
                <input type="radio" x-model="form.payment_method" value="COD" class="mt-1 shrink-0 accent-obsidian-900 sm:mt-0" />
                <div class="min-w-0 flex-1">
                  <p class="break-words text-sm font-bold leading-snug">Cash on Delivery (COD)</p>
                  <p class="text-[11px] text-obsidian-700/70">Pay cash/UPI when your parcel arrives</p>
                </div>
              </label>
            @endif
          </div>
        </div>
      </div>

      {{-- Order Summary & Coupon --}}
      <div class="h-fit w-full min-w-0 rounded-3xl border border-gold-300 bg-white p-4 shadow-sm sm:p-6">
        <h2 class="font-serif text-xl text-obsidian-900 sm:text-2xl">Order Summary</h2>
        <div class="mt-4 max-h-60 space-y-3 overflow-y-auto border-b border-ivory-200 pb-4">
          <template x-for="item in cart" :key="item.product_id">
            <div class="flex w-full min-w-0 items-center gap-3 text-xs">
              <img :src="item.image" class="h-12 w-10 shrink-0 rounded-lg bg-ivory-100 object-cover" />
              <div class="min-w-0 flex-1">
                <p class="truncate font-semibold" x-text="item.name"></p>
                <p class="text-obsidian-700/60" x-text="'Qty: ' + item.quantity"></p>
              </div>
              <span class="shrink-0 whitespace-nowrap font-bold" x-text="'₹' + Number(item.price * item.quantity).toLocaleString('en-IN')"></span>
            </div>
          </template>
        </div>

        <div class="mt-4 flex w-full min-w-0 gap-2">
          <input x-model="couponCode" type="text" placeholder="COUPON CODE" class="min-w-0 flex-1 rounded-xl border border-gold-300 px-3 py-2 text-xs uppercase focus:outline-none" />
          <button type="button" @click="applyCoupon()" class="shrink-0 whitespace-nowrap rounded-xl bg-obsidian-900 px-4 py-2 text-xs font-bold text-gold-200 hover:bg-gold-600 hover:text-white">Apply</button>
        </div>
        <p x-show="couponMsg" x-text="couponMsg" class="mt-1.5 text-[11px]" :class="couponDiscount > 0 ? 'text-emerald-700' : 'text-rose-700'"></p>

        <div class="mt-4 space-y-2 border-b border-ivory-200 pb-4 text-sm">
          <div class="flex justify-between gap-2">
            <span>Subtotal</span>
            <span class="shrink-0 font-medium" x-text="'₹' + Number(cartSubtotal).toLocaleString('en-IN')"></span>
          </div>
          <div x-show="couponDiscount > 0" class="flex justify-between gap-2 font-semibold text-emerald-700">
            <span>Coupon Discount</span>
            <span class="shrink-0" x-text="'-₹' + Number(couponDiscount).toLocaleString('en-IN')"></span>
          </div>
          <div class="flex justify-between gap-2">
            <span>Shipping</span>
            <span class="shrink-0 font-semibold text-emerald-700">FREE</span>
          </div>
        </div>

        <div class="mt-4 flex items-center justify-between gap-2">
          <span class="font-serif text-lg font-bold sm:text-xl">Grand Total</span>
          <span class="shrink-0 text-lg font-bold text-obsidian-900 sm:text-xl" x-text="'₹' + Number(Math.max(0, cartSubtotal - couponDiscount)).toLocaleString('en-IN')"></span>
        </div>

        <div x-show="error" x-text="error" class="mt-3 rounded-xl bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700"></div>

        <button type="button" @click="submitOrder()" :disabled="submitting || cart.length === 0" class="mt-5 w-full rounded-full bg-obsidian-900 py-3.5 text-xs font-bold uppercase tracking-widest text-gold-200 transition hover:bg-gold-600 hover:text-white disabled:opacity-50">
          <span x-text="submitting ? 'Placing Order...' : 'Place Order'"></span>
        </button>
      </div>
    </div>
  @endguest
</div>

<script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
function checkoutPage() {
  return {
    form: {
      customer_name: @js(auth()->user()?->name ?? ''),
      customer_phone: @js(auth()->user()?->phone ?? ''),
      customer_email: @js(auth()->user()?->email ?? ''),
      line1: @js($addresses->firstWhere('is_default', true)?->line1 ?? $addresses->first()?->line1 ?? ''),
      city: @js($addresses->firstWhere('is_default', true)?->city ?? $addresses->first()?->city ?? ''),
      state: @js($addresses->firstWhere('is_default', true)?->state ?? $addresses->first()?->state ?? ''),
      pincode: @js($addresses->firstWhere('is_default', true)?->pincode ?? $addresses->first()?->pincode ?? ''),
      payment_method: @js(!empty($gateways['cashfree_enabled']) ? 'CASHFREE' : (!empty($gateways['razorpay_enabled']) ? 'RAZORPAY' : 'COD')),
    },
    couponCode: '',
    couponDiscount: 0,
    couponMsg: '',
    pinMsg: '',
    pinOk: true,
    error: '',
    submitting: false,
    placedOrder: null,
    csrf() {
      const m = document.querySelector('meta[name=csrf-token]');
      return m ? m.content : '';
    },
    pickAddress(a) {
      this.form.customer_name = a.full_name;
      this.form.customer_phone = a.phone;
      this.form.line1 = a.line1;
      this.form.city = a.city;
      this.form.state = a.state;
      this.form.pincode = a.pincode;
    },
    async checkPin() {
      const pin = (this.form.pincode || '').replace(/\D/g, '');
      if (pin.length !== 6) {
        this.pinOk = false;
        this.pinMsg = 'Please enter a valid 6-digit pincode.';
        return;
      }
      this.pinMsg = 'Checking...';
      try {
        const res = await fetch('/shipping/pincode/' + encodeURIComponent(pin));
        const json = await res.json();
        const ok = json.isServiceable === true || json.serviceable === true;
        this.pinOk = ok;
        this.pinMsg = ok
          ? ('Delivery available! Est. ' + (json.estimatedDays || 4) + ' days' + (json.codAvailable ? ' (COD available)' : ''))
          : 'Sorry, delivery is currently unavailable at this pincode.';
      } catch (e) {
        this.pinOk = false;
        this.pinMsg = 'Could not verify pincode. Please try again.';
      }
    },
    async applyCoupon() {
      const res = await fetch('/coupons/validate', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
        body: JSON.stringify({ code: this.couponCode, amount: this.cartSubtotal })
      });
      const json = await res.json();
      if (json.ok) {
        this.couponDiscount = json.discount;
        this.couponMsg = 'Coupon ' + json.code + ' applied! Saved ₹' + json.discount;
      } else {
        this.couponDiscount = 0;
        this.couponMsg = json.message || 'Invalid coupon';
      }
    },
    async submitOrder() {
      this.error = '';
      if (!this.form.customer_name || !this.form.customer_phone || !this.form.line1 || !this.form.city || !this.form.state || !this.form.pincode) {
        this.error = 'Please fill all required shipping details.';
        return;
      }
      this.submitting = true;
      try {
        const res = await fetch('/checkout/place-order', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
          body: JSON.stringify({
            ...this.form,
            coupon_code: this.couponDiscount > 0 ? this.couponCode : null,
            items: this.cart.map(i => ({ product_id: i.product_id, quantity: i.quantity }))
          })
        });
        const json = await res.json();
        if (!json.ok) {
          this.error = json.message || 'Could not place order. Please try again.';
          this.submitting = false;
          return;
        }

        const order = json.order;

        // COD -> instant confirmation
        if (this.form.payment_method === 'COD') {
          this.placedOrder = order;
          this.cart = [];
          localStorage.setItem('miraki_cart', '[]');
          this.submitting = false;
          return;
        }

        // Prepaid (Cashfree or Razorpay) -> initiate live gateway order
        const initRes = await fetch('/payments/' + order.id + '/initiate', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() }
        });
        const initData = await initRes.json();

        // Never silently fake "Thank You!" for online payments — always show the exact gateway error
        if (!initData.ok || !initData.configured) {
          this.error = initData.message || 'Online payment gateway is not ready yet. Order ' + order.order_number + ' is saved as PENDING. Please check Cashfree/Razorpay keys on the server .env.';
          this.submitting = false;
          return;
        }

        if (initData.provider === 'CASHFREE') {
          if (typeof Cashfree === 'undefined') {
            this.error = 'Cashfree SDK failed to load. Please refresh and try again.';
            this.submitting = false;
            return;
          }
          const cashfree = Cashfree({ mode: initData.mode || 'sandbox' });
          cashfree.checkout({
            paymentSessionId: initData.payment_session_id,
            redirectTarget: '_self',
          });
          return;
        }

        if (initData.provider === 'RAZORPAY') {
          if (typeof Razorpay === 'undefined') {
            this.error = 'Razorpay SDK failed to load. Please refresh and try again.';
            this.submitting = false;
            return;
          }
          const self = this;
          const rzp = new Razorpay({
            key: initData.key_id,
            amount: initData.amount,
            currency: initData.currency || 'INR',
            name: 'MIRAKI JEWELS',
            description: 'Order ' + order.order_number,
            order_id: initData.gateway_order_id,
            prefill: {
              name: initData.customer?.name || self.form.customer_name,
              email: initData.customer?.email || self.form.customer_email,
              contact: initData.customer?.phone || self.form.customer_phone,
            },
            theme: { color: '#1C1D21' },
            handler: async function (response) {
              const vRes = await fetch('/payments/' + order.id + '/verify-razorpay', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': self.csrf() },
                body: JSON.stringify({
                  razorpay_order_id: response.razorpay_order_id,
                  razorpay_payment_id: response.razorpay_payment_id,
                  razorpay_signature: response.razorpay_signature,
                })
              });
              const vJson = await vRes.json();
              if (vJson.ok) {
                self.placedOrder = vJson.order;
                self.cart = [];
                localStorage.setItem('miraki_cart', '[]');
              } else {
                self.error = vJson.message || 'Payment verification failed.';
              }
              self.submitting = false;
            },
            modal: {
              ondismiss: function () {
                self.error = 'Payment cancelled. Order ' + order.order_number + ' is saved as PENDING.';
                self.submitting = false;
              }
            }
          });
          rzp.open();
          return;
        }
      } catch (e) {
        this.error = 'Network error. Please try again.';
      }
      this.submitting = false;
    }
  }
}
</script>
@endsection
