<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\ContactEnquiry;
use App\Models\Coupon;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\PromoOffer;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\StockTransaction;
use App\Services\AdminAlertService;
use App\Services\DelhiveryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StorefrontController extends Controller
{
    public function __construct(
        private readonly AdminAlertService $alerts,
        private readonly DelhiveryService $delhivery,
    ) {}

    public function home()
    {
        $banners = Banner::where('is_active', true)->where('placement', 'HERO')->orderBy('sort_order')->get();
        $categories = Category::where('is_active', true)->where('is_featured', true)->orderBy('sort_order')->take(7)->get();
        $products = Product::with(['category', 'images', 'reviews'])->where('is_active', true)->orderBy('sort_order')->latest()->take(20)->get();
        $bestSellers = Product::with(['category', 'images', 'reviews'])
            ->where('is_active', true)
            ->where('is_best_seller', true)
            ->whereHas('images')
            ->orderBy('sort_order')
            ->latest()
            ->take(8)
            ->get();
        $newArrivals = Product::with(['category', 'images', 'reviews'])
            ->where('is_active', true)
            ->where('is_new_arrival', true)
            ->whereHas('images')
            ->orderBy('sort_order')
            ->latest()
            ->take(8)
            ->get();
        $necklaces = $products->filter(fn ($p) => $p->category?->slug === 'necklaces')->values();
        $showcase = $necklaces->count() ? $necklaces : $products;

        return view('storefront.home', compact('banners', 'categories', 'products', 'bestSellers', 'newArrivals', 'showcase'));
    }

    public function shop(Request $request, ?string $categorySlug = null)
    {
        $query = Product::with(['category', 'images', 'reviews'])->where('is_active', true);
        $currentCategory = null;

        if ($categorySlug) {
            $currentCategory = Category::where('slug', $categorySlug)->first();
            if ($currentCategory) {
                $query->where('category_id', $currentCategory->id);
            }
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('short_desc', 'like', "%{$search}%");
            });
        }
        if ($purity = $request->query('purity')) {
            $query->where('purity', $purity);
        }
        if ($maxPrice = $request->query('maxPrice')) {
            $query->where('selling_price', '<=', (float) $maxPrice);
        }

        match ($request->query('sort')) {
            'price_asc' => $query->orderBy('selling_price'),
            'price_desc' => $query->orderByDesc('selling_price'),
            'newest' => $query->latest(),
            default => $query->orderBy('sort_order')->latest(),
        };

        $products = $query->paginate(24)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        return view('storefront.shop', compact('products', 'categories', 'currentCategory'));
    }

    public function product(string $slug)
    {
        $product = Product::with(['category', 'images', 'variants', 'reviews'])
            ->where('slug', $slug)
            ->orWhere('sku', $slug)
            ->firstOrFail();

        $related = Product::with(['category', 'images', 'reviews'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->take(10)
            ->get();

        $activeOffers = PromoOffer::where('is_active', true)->get();

        return view('storefront.product', compact('product', 'related', 'activeOffers'));
    }

    public function searchJson(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $products = Product::with(['category', 'images', 'reviews'])
            ->where('is_active', true)
            ->when($q !== '', fn ($qry) => $qry->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%");
            }))
            ->orderBy('sort_order')
            ->take(5)
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'mrp' => $p->mrp,
                'price' => $p->selling_price,
                'discount' => round($p->discount_percent),
                'image' => $p->primary_image,
                'rating' => $p->reviews->count() ? round($p->reviews->avg('rating'), 1) : 0,
                'reviews' => $p->reviews->count(),
            ]);

        return response()->json(['products' => $products]);
    }

    public function cart()
    {
        $activeOffers = PromoOffer::where('is_active', true)->get();
        return view('storefront.cart', compact('activeOffers'));
    }

    public function sharedCartJson(Request $request)
    {
        $raw = trim((string) $request->query('items', ''));
        if ($raw === '') {
            return response()->json(['items' => []]);
        }
        $qtyMap = [];
        foreach (explode(',', $raw) as $pair) {
            $parts = explode(':', trim($pair));
            $id = (int) ($parts[0] ?? 0);
            $qty = max(1, min(20, (int) ($parts[1] ?? 1)));
            if ($id > 0) $qtyMap[$id] = $qty;
        }
        if (empty($qtyMap)) {
            return response()->json(['items' => []]);
        }
        $products = Product::with('images')
            ->whereIn('id', array_keys($qtyMap))
            ->where('is_active', true)
            ->get()
            ->map(fn ($p) => [
                'product_id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'sku' => $p->sku,
                'price' => (float) $p->selling_price,
                'mrp' => (float) $p->mrp,
                'image' => $p->primary_image,
                'quantity' => $qtyMap[$p->id] ?? 1,
            ])->values();

        return response()->json(['items' => $products]);
    }

    public function checkout()
    {
        $gateways = SiteSetting::getValue('payment_gateways', [
            'razorpay_enabled' => true,
            'cashfree_enabled' => true,
            'cod_enabled' => true,
        ]);
        $addresses = Auth::check() ? Auth::user()->addresses : collect();
        $activeOffers = PromoOffer::where('is_active', true)->get();
        return view('storefront.checkout', compact('gateways', 'addresses', 'activeOffers'));
    }

    public function validateCoupon(Request $request)
    {
        $code = strtoupper(trim((string) $request->input('code')));
        $amount = (float) $request->input('amount', 0);
        $coupon = Coupon::where('code', $code)->where('is_active', true)->first();

        if (!$coupon) return response()->json(['ok' => false, 'message' => 'Invalid coupon code'], 400);
        if ($coupon->valid_until && $coupon->valid_until->isPast()) {
            return response()->json(['ok' => false, 'message' => 'Coupon has expired'], 400);
        }
        if ($amount < $coupon->min_order_value) {
            return response()->json(['ok' => false, 'message' => 'Minimum order Rs. ' . number_format($coupon->min_order_value) . ' required'], 400);
        }

        $discount = $coupon->discount_type === 'PERCENTAGE'
            ? ($amount * $coupon->discount_value) / 100
            : $coupon->discount_value;
        if ($coupon->max_discount_amt) $discount = min($discount, $coupon->max_discount_amt);

        return response()->json(['ok' => true, 'code' => $coupon->code, 'discount' => round($discount, 2)]);
    }

    public function placeOrder(Request $request)
    {
        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'customer_phone' => 'required|string|max:20',
            'customer_email' => 'nullable|email',
            'line1' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'pincode' => 'required|string|max:10',
            'payment_method' => 'required|in:COD,RAZORPAY,CASHFREE',
            'coupon_code' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        if (!Auth::check()) {
            return response()->json(['ok' => false, 'message' => 'Please login or register before placing your order.'], 401);
        }

        $order = DB::transaction(function () use ($data) {
            $subtotal = 0;
            $taxableTotal = 0;
            $cgstTotal = 0;
            $sgstTotal = 0;
            $igstTotal = 0;
            $prepared = [];
            $isIntra = strtolower($data['state']) === 'gujarat' || strtolower($data['state']) === 'maharashtra';

            foreach ($data['items'] as $reqItem) {
                $product = Product::with('images')->lockForUpdate()->findOrFail($reqItem['product_id']);
                $qty = (int) $reqItem['quantity'];
                if ($product->stock_qty < $qty) {
                    throw new \RuntimeException("Insufficient stock for {$product->name}");
                }
                $before = $product->stock_qty;
                $product->decrement('stock_qty', $qty);
                StockTransaction::create([
                    'product_id' => $product->id,
                    'type' => 'SALE_ONLINE',
                    'quantity_delta' => -$qty,
                    'balance_before' => $before,
                    'balance_after' => $before - $qty,
                    'reference_type' => 'ORDER',
                    'note' => "Online order for {$product->sku}",
                ]);

                $gstPct = (float) ($product->gst_percent ?: 3);
                $lineGross = $product->selling_price * $qty;
                $lineTaxable = round($lineGross / (1 + $gstPct / 100), 2);
                $lineCgst = $isIntra ? round($lineTaxable * ($gstPct / 200), 2) : 0;
                $lineSgst = $isIntra ? round($lineTaxable * ($gstPct / 200), 2) : 0;
                $lineIgst = !$isIntra ? round($lineTaxable * ($gstPct / 100), 2) : 0;

                $subtotal += $lineGross;
                $taxableTotal += $lineTaxable;
                $cgstTotal += $lineCgst;
                $sgstTotal += $lineSgst;
                $igstTotal += $lineIgst;

                $prepared[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $qty,
                    'unit_price' => $product->selling_price,
                    'taxable_value' => $lineTaxable,
                    'gst_percent' => $gstPct,
                    'cgst_amount' => $lineCgst,
                    'sgst_amount' => $lineSgst,
                    'igst_amount' => $lineIgst,
                    'line_total' => $lineGross,
                    'image_url' => $product->images->first()?->url,
                ];
            }

            $discount = 0;
            $couponCode = null;
            if (!empty($data['coupon_code'])) {
                $coupon = Coupon::where('code', strtoupper(trim($data['coupon_code'])))->where('is_active', true)->first();
                if ($coupon && $subtotal >= $coupon->min_order_value) {
                    $discount = $coupon->discount_type === 'PERCENTAGE'
                        ? ($subtotal * $coupon->discount_value) / 100
                        : $coupon->discount_value;
                    if ($coupon->max_discount_amt) $discount = min($discount, $coupon->max_discount_amt);
                    $discount = round($discount, 2);
                    $couponCode = $coupon->code;
                    $coupon->increment('used_count');
                }
            }

            $rawTotal = max(0, $subtotal - $discount);
            $grandTotal = round($rawTotal);
            $roundOff = round($grandTotal - $rawTotal, 2);
            $count = Order::count() + 1;
            $orderNumber = 'MJORD-' . now()->format('ymd') . '-' . rand(1000, 9999);
            $invoiceNumber = 'MJ/' . now()->format('y') . '-' . now()->addYear()->format('y') . '/' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);

            $order = Order::create([
                'order_number' => $orderNumber,
                'invoice_number' => $invoiceNumber,
                'channel' => 'ONLINE',
                'user_id' => Auth::id(),
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? Auth::user()?->email,
                'shipping_address' => [
                    'line1' => $data['line1'],
                    'city' => $data['city'],
                    'state' => $data['state'],
                    'pincode' => $data['pincode'],
                ],
                'status' => $data['payment_method'] === 'COD' ? 'CONFIRMED' : 'PENDING',
                'payment_status' => 'PENDING',
                'payment_method' => $data['payment_method'],
                'subtotal' => round($subtotal, 2),
                'discount_amount' => $discount,
                'coupon_code' => $couponCode,
                'taxable_amount' => round($taxableTotal, 2),
                'cgst_amount' => round($cgstTotal, 2),
                'sgst_amount' => round($sgstTotal, 2),
                'igst_amount' => round($igstTotal, 2),
                'total_tax_amount' => round($cgstTotal + $sgstTotal + $igstTotal, 2),
                'round_off' => $roundOff,
                'grand_total' => $grandTotal,
            ]);

            foreach ($prepared as $item) {
                $order->items()->create($item);
            }
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => $order->status,
                'note' => $data['payment_method'] === 'COD' ? 'COD Order confirmed' : 'Awaiting online payment verification',
            ]);

            return $order->load('items');
        });

        // Unread Admin Notification + Email Alert (mirakijewels.india@gmail.com + CC arvinddubey999@gmail.com)
        $this->alerts->notify(
            'ADMIN_ORDER',
            "New Order #{$order->order_number} (Rs. " . number_format($order->grand_total) . ')',
            "{$order->customer_name} ({$order->customer_phone}) — {$order->payment_method} • {$order->items->count()} item(s)",
            $order->order_number
        );
        $this->alerts->sendAlertEmail(
            "New Order Received: {$order->order_number} — Rs. " . number_format($order->grand_total),
            "Order #: {$order->order_number}\nInvoice #: {$order->invoice_number}\nCustomer: {$order->customer_name}\nPhone: {$order->customer_phone}\nPayment: {$order->payment_method}\nTotal: Rs. {$order->grand_total}",
            'ADMIN_ORDER_ALERT',
            $order->order_number
        );

        return response()->json(['ok' => true, 'order' => $order]);
    }

    public function trackOrder(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $results = collect();
        $myOrders = Auth::check()
            ? Order::with('items')->where('user_id', Auth::id())->latest()->take(6)->get()
            : collect();

        if ($q !== '') {
            $digits = preg_replace('/\D/', '', $q);
            $results = Order::with(['items', 'statusHistory'])
                ->where(function ($sub) use ($q, $digits) {
                    $sub->where('order_number', $q)
                        ->orWhere('invoice_number', $q)
                        ->orWhere('tracking_number', $q)
                        ->orWhere('customer_email', $q);
                    if (strlen($digits) >= 10) {
                        $sub->orWhere('customer_phone', 'like', '%' . substr($digits, -10));
                    }
                    if (preg_match('/^\d{4,6}$/', $q)) {
                        $sub->orWhere('order_number', 'like', '%' . $q);
                    }
                })
                ->latest()
                ->take(5)
                ->get();
        }

        return view('storefront.track-order', compact('q', 'results', 'myOrders'));
    }

    public function submitReview(Request $request, Product $product)
    {
        $data = $request->validate([
            'author_name' => 'required|string|max:100',
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:120',
            'comment' => 'required|string|max:1000',
        ]);
        Review::create(array_merge($data, [
            'product_id' => $product->id,
            'user_id' => Auth::id(),
            'is_approved' => true,
            'is_verified' => Auth::check(),
        ]));
        return back()->with('success', 'Thank you! Your review has been published.');
    }

    public function contact()
    {
        return view('storefront.contact');
    }

    public function submitEnquiry(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email',
            'phone' => 'nullable|string|max:20',
            'subject' => 'nullable|string|max:180',
            'message' => 'required|string|max:2000',
        ]);
        $data['subject'] = $data['subject'] ?: 'Website Enquiry';
        $enquiry = ContactEnquiry::create(array_merge($data, ['status' => 'NEW']));

        $this->alerts->notify(
            'ADMIN_ENQUIRY',
            "New Enquiry from {$enquiry->name}",
            "{$enquiry->subject}: " . Str::limit($enquiry->message, 120),
            (string) $enquiry->id
        );
        $this->alerts->sendAlertEmail(
            "New Enquiry: {$enquiry->subject} — {$enquiry->name}",
            "Name: {$enquiry->name}\nEmail: {$enquiry->email}\nPhone: " . ($enquiry->phone ?: 'N/A') . "\n\nMessage:\n{$enquiry->message}",
            'ADMIN_ENQUIRY_ALERT',
            (string) $enquiry->id
        );

        return back()->with('success', 'Thank you! Our team has received your enquiry and will respond shortly.');
    }

    public function exchange()
    {
        return view('storefront.exchange');
    }

    public function submitExchange(Request $request)
    {
        $data = $request->validate([
            'order_number' => 'required|string|max:60',
            'product_name' => 'required|string|max:180',
            'customer_name' => 'required|string|max:120',
            'customer_phone' => 'required|string|max:20',
            'customer_email' => 'nullable|email',
            'type' => 'nullable|in:EXCHANGE,RETURN,REPLACEMENT',
            'reason' => 'required|string|max:1000',
        ]);
        $order = Order::where('order_number', $data['order_number'])->first();
        $req = ReturnRequest::create(array_merge($data, [
            'request_number' => 'MJR-' . substr((string) time(), -6),
            'order_id' => $order?->id,
            'type' => $data['type'] ?? 'EXCHANGE',
            'status' => 'REQUESTED',
        ]));

        $this->alerts->notify(
            'ADMIN_RETURN',
            "New {$req->type} Request ({$req->request_number})",
            "{$req->customer_name} — Order {$req->order_number}: " . Str::limit($req->reason, 100),
            $req->request_number
        );
        $this->alerts->sendAlertEmail(
            "New {$req->type} Request: {$req->request_number}",
            "Request #: {$req->request_number}\nOrder #: {$req->order_number}\nCustomer: {$req->customer_name}\nPhone: {$req->customer_phone}\nProduct: {$req->product_name}\nReason: {$req->reason}",
            'ADMIN_RETURN_ALERT',
            $req->request_number
        );

        return back()->with('success', "Request {$req->request_number} submitted! We will contact you soon.");
    }

    public function newsletter(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        NewsletterSubscriber::updateOrCreate(['email' => strtolower(trim($request->email))], ['is_active' => true]);
        return back()->with('success', 'Welcome to the MIRAKI Private Circle!');
    }

    public function invoicePdf(Order $order)
    {
        $order->load('items');
        $profile = SiteSetting::getValue('store_profile', [
            'storeName' => 'MIRAKI JEWELS',
            'legalName' => '',
            'phone' => '+91 8169426418',
            'email' => 'mirakijewels.india@gmail.com',
            'address' => '',
            'showAddressOnInvoice' => false,
            'gstin' => '',
            'showGstinOnInvoice' => false,
        ]);
        $pdf = Pdf::loadView('pdf.invoice', compact('order', 'profile'))->setPaper('a4');
        return $pdf->stream('MIRAKI-Invoice-' . $order->order_number . '.pdf');
    }

    public function about() { return view('storefront.static', ['title' => 'About MIRAKI JEWELS', 'page' => 'about']); }
    public function policy(string $slug) { return view('storefront.static', ['title' => ucfirst($slug) . ' Policy', 'page' => $slug]); }
    public function wishlist() { return view('storefront.wishlist'); }
    public function checkPincode(string $pincode) { return response()->json($this->delhivery->checkServiceability($pincode)); }
}
