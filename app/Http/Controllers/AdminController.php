<?php

namespace App\Http\Controllers;

use App\Models\AdminNotification;
use App\Models\Banner;
use App\Models\Category;
use App\Models\ContactEnquiry;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\PromoOffer;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\BulkImportService;
use App\Services\DelhiveryService;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function __construct(
        private readonly MediaService $media,
        private readonly BulkImportService $bulk,
        private readonly DelhiveryService $delhivery,
    ) {}

    public function dashboard()
    {
        $stats = [
            'total_sales' => Order::whereNotIn('status', ['CANCELLED', 'REFUNDED'])->sum('grand_total'),
            'today_sales' => Order::whereDate('created_at', today())->whereNotIn('status', ['CANCELLED'])->sum('grand_total'),
            'total_orders' => Order::count(),
            'pending_orders' => Order::whereIn('status', ['PENDING', 'CONFIRMED', 'PROCESSING', 'PACKED'])->count(),
            'total_products' => Product::count(),
            'low_stock' => Product::where('stock_qty', '>', 0)->whereColumn('stock_qty', '<=', 'low_stock_threshold')->count(),
            'out_of_stock' => Product::where('stock_qty', '<=', 0)->count(),
            'total_customers' => User::where('role', 'CUSTOMER')->count(),
            'unread_enquiries' => ContactEnquiry::where('status', 'NEW')->count(),
            'pending_returns' => ReturnRequest::where('status', 'REQUESTED')->count(),
        ];
        $recentOrders = Order::with('items')->latest()->take(8)->get();
        $lowStockProducts = Product::with('category')->where('stock_qty', '<=', 3)->orderBy('stock_qty')->take(6)->get();
        return view('admin.dashboard', compact('stats', 'recentOrders', 'lowStockProducts'));
    }

    // ---- Live Notifications JSON (polled every 10s without page refresh!) ----
    public function notificationsSummary()
    {
        $enquiries = AdminNotification::where('type', 'ADMIN_ENQUIRY')->where('is_read', false)->count();
        $orders = AdminNotification::where('type', 'ADMIN_ORDER')->where('is_read', false)->count();
        $returns = AdminNotification::where('type', 'ADMIN_RETURN')->where('is_read', false)->count();
        $recent = AdminNotification::where('is_read', false)->latest()->take(15)->get();

        return response()->json([
            'total' => $enquiries + $orders + $returns,
            'enquiries' => $enquiries,
            'orders' => $orders,
            'returns' => $returns,
            'recent' => $recent,
        ]);
    }

    public function markNotificationsRead(Request $request)
    {
        if ($id = $request->input('id')) {
            AdminNotification::where('id', $id)->update(['is_read' => true]);
            return response()->json(['ok' => true]);
        }
        $type = $request->input('type');
        $qry = AdminNotification::where('is_read', false);
        if ($type) $qry->where('type', $type);
        $qry->update(['is_read' => true]);

        if (!$type || $type === 'ADMIN_ENQUIRY') {
            ContactEnquiry::where('status', 'NEW')->update(['status' => 'READ']);
        }
        return response()->json(['ok' => true]);
    }

    // ---- Categories, Image Upload & Drag-and-Drop Reorder ----
    public function categories()
    {
        $categories = Category::withCount('products')->orderBy('sort_order')->get();
        return view('admin.categories', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $request->validate(['name' => 'required|string|max:120']);
        $slug = Str::slug($request->name);
        if (Category::where('slug', $slug)->exists()) $slug .= '-' . rand(10, 99);
        Category::create([
            'name' => trim($request->name),
            'slug' => $slug,
            'is_active' => true,
            'is_featured' => true,
            'sort_order' => (int) Category::max('sort_order') + 1,
        ]);
        return back()->with('success', 'Category added!');
    }

    public function uploadCategoryImage(Request $request, Category $category)
    {
        $request->validate(['image' => 'required|image|max:5120']);
        $oldUrl = $category->image_url;
        $url = $this->media->upload($request->file('image'), 'categories');
        $category->update(['image_url' => $url]);
        if ($oldUrl) $this->media->cleanupOrphanedUrls([$oldUrl]);
        return back()->with('success', "Image updated for {$category->name}!");
    }

    public function toggleCategory(Category $category)
    {
        $category->update(['is_featured' => !$category->is_featured]);
        return back();
    }

    public function reorderCategories(Request $request)
    {
        $ids = $request->input('orderedIds', []);
        DB::transaction(function () use ($ids) {
            foreach ($ids as $idx => $id) {
                Category::where('id', $id)->update(['sort_order' => $idx + 1]);
            }
        });
        return response()->json(['ok' => true]);
    }

    public function deleteCategory(Category $category)
    {
        $old = $category->image_url;
        $category->delete();
        if ($old) $this->media->cleanupOrphanedUrls([$old]);
        return back()->with('success', 'Category deleted.');
    }

    // ---- Products CRUD, Vendor Auto-Mix, Drag-Drop Reorder & Auto-Delete Media ----
    public function products(Request $request)
    {
        $categories = Category::withCount('products')->orderBy('sort_order')->get();
        $activeCategory = $request->query('category', '');
        $activeVendor = strtoupper((string) $request->query('vendor', ''));

        $allProducts = Product::with(['category', 'images'])->orderBy('sort_order')->latest()->get();
        $vendors = $allProducts->map(fn ($p) => $p->vendor_code)->unique()->sort()->values();

        $products = $allProducts->filter(function ($p) use ($activeCategory, $activeVendor) {
            if ($activeCategory && $p->category?->slug !== $activeCategory) return false;
            if ($activeVendor && $p->vendor_code !== $activeVendor) return false;
            return true;
        })->values();

        return view('admin.products', compact('products', 'categories', 'vendors', 'activeCategory', 'activeVendor'));
    }

    public function storeProduct(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'sku' => 'nullable|string|max:80',
            'sr_no' => 'nullable|string|max:60',
            'category_id' => 'required|exists:categories,id',
            'selling_price' => 'required|numeric|min:0',
            'mrp' => 'nullable|numeric|min:0',
            'stock_qty' => 'nullable|integer|min:0',
            'purity' => 'nullable|string|max:20',
            'material_text' => 'nullable|string|max:200',
            'tags' => 'nullable|string',
            'short_desc' => 'nullable|string',
            'images.*' => 'nullable|image|max:8192',
            'video' => 'nullable|file|mimes:mp4,webm,mov|max:51200',
        ]);

        $mrp = (float) ($data['mrp'] ?: $data['selling_price']);
        $sp = (float) $data['selling_price'];
        $discount = ($mrp > $sp && $mrp > 0) ? round((($mrp - $sp) / $mrp) * 100, 2) : 0;
        $sku = !empty($data['sku']) ? trim($data['sku']) : ('MJ-' . strtoupper(Str::random(6)));
        $baseSlug = Str::slug($data['name']);
        $slug = Product::where('slug', $baseSlug)->exists() ? $baseSlug . '-' . rand(100, 999) : $baseSlug;

        $videoUrl = $request->hasFile('video') ? $this->media->upload($request->file('video'), 'videos') : null;
        $tags = !empty($data['tags']) ? array_values(array_filter(array_map('trim', explode(',', $data['tags'])))) : [];

        $product = Product::create([
            'sku' => $sku,
            'barcode' => '890' . str_pad((string) rand(100000000, 999999999), 9, '0', STR_PAD_LEFT),
            'sr_no' => ($data['sr_no'] ?? '') !== '' ? trim($data['sr_no']) : null,
            'sort_order' => (int) Product::max('sort_order') + 1,
            'name' => trim($data['name']),
            'slug' => $slug,
            'category_id' => $data['category_id'],
            'selling_price' => $sp,
            'mrp' => $mrp,
            'discount_percent' => $discount,
            'stock_qty' => (int) ($data['stock_qty'] ?? 0),
            'purity' => $data['purity'] ?? 'K18',
            'material_text' => $data['material_text'] ?? null,
            'tags' => $tags,
            'short_desc' => $data['short_desc'] ?? $data['name'],
            'description' => $data['short_desc'] ?? $data['name'],
            'video_url' => $videoUrl,
            'is_active' => $request->boolean('is_active', $sp > 0),
            'is_best_seller' => $request->boolean('is_best_seller'),
            'is_new_arrival' => $request->boolean('is_new_arrival'),
        ]);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $idx => $file) {
                $url = $this->media->upload($file, 'products');
                ProductImage::create([
                    'product_id' => $product->id,
                    'url' => $url,
                    'alt_text' => $product->name,
                    'is_primary' => $idx === 0,
                    'sort_order' => $idx,
                ]);
            }
        }

        return back()->with('success', "Product {$product->sku} created!");
    }

    public function updateProduct(Request $request, Product $product)
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'sku' => 'nullable|string|max:80',
            'sr_no' => 'nullable|string|max:60',
            'category_id' => 'required|exists:categories,id',
            'selling_price' => 'required|numeric|min:0',
            'mrp' => 'nullable|numeric|min:0',
            'stock_qty' => 'nullable|integer|min:0',
            'purity' => 'nullable|string|max:20',
            'material_text' => 'nullable|string|max:200',
            'tags' => 'nullable|string',
            'short_desc' => 'nullable|string',
            'images.*' => 'nullable|image|max:8192',
            'video' => 'nullable|file|mimes:mp4,webm,mov|max:51200',
        ]);

        $mrp = (float) ($data['mrp'] ?: $data['selling_price']);
        $sp = (float) $data['selling_price'];
        $discount = ($mrp > $sp && $mrp > 0) ? round((($mrp - $sp) / $mrp) * 100, 2) : 0;
        $tags = isset($data['tags']) ? array_values(array_filter(array_map('trim', explode(',', (string) $data['tags'])))) : $product->tags;

        $oldVideo = null;
        $videoUrl = $product->video_url;
        if ($request->hasFile('video')) {
            $oldVideo = $product->video_url;
            $videoUrl = $this->media->upload($request->file('video'), 'videos');
        }

        $product->update([
            'name' => trim($data['name']),
            'sku' => !empty($data['sku']) ? trim($data['sku']) : $product->sku,
            'sr_no' => ($data['sr_no'] ?? '') !== '' ? trim($data['sr_no']) : null,
            'category_id' => $data['category_id'],
            'selling_price' => $sp,
            'mrp' => $mrp,
            'discount_percent' => $discount,
            'stock_qty' => (int) ($data['stock_qty'] ?? $product->stock_qty),
            'purity' => $data['purity'] ?? $product->purity,
            'material_text' => $data['material_text'] ?? $product->material_text,
            'tags' => $tags,
            'short_desc' => $data['short_desc'] ?? $product->short_desc,
            'description' => $data['short_desc'] ?? $product->description,
            'video_url' => $videoUrl,
            'is_active' => $request->boolean('is_active'),
            'is_best_seller' => $request->boolean('is_best_seller'),
            'is_new_arrival' => $request->boolean('is_new_arrival'),
        ]);

        if ($oldVideo) $this->media->cleanupOrphanedUrls([$oldVideo]);

        if ($request->hasFile('images')) {
            $start = $product->images()->count();
            foreach ($request->file('images') as $i => $file) {
                $url = $this->media->upload($file, 'products');
                ProductImage::create([
                    'product_id' => $product->id,
                    'url' => $url,
                    'alt_text' => $product->name,
                    'is_primary' => ($start === 0 && $i === 0),
                    'sort_order' => $start + $i,
                ]);
            }
        }

        return back()->with('success', "Product {$product->sku} updated!");
    }

    public function deleteProductImage(ProductImage $image)
    {
        $url = $image->url;
        $product = $image->product;
        $image->delete();
        $deleted = $this->media->cleanupOrphanedUrls([$url]);
        if ($product && ($first = $product->images()->first())) {
            $product->images()->update(['is_primary' => false]);
            $first->update(['is_primary' => true, 'sort_order' => 0]);
        }
        if (request()->expectsJson()) {
            return response()->json(['ok' => true, 'deletedFile' => $deleted]);
        }
        return back()->with('success', $deleted ? 'Image removed & deleted from server!' : 'Image removed.');
    }

    public function deleteProduct(Product $product)
    {
        $urls = $product->images()->pluck('url')->toArray();
        if ($product->video_url) $urls[] = $product->video_url;
        $product->delete();
        $deletedFiles = $this->media->cleanupOrphanedUrls($urls);
        return back()->with('success', "Product deleted & {$deletedFiles} media file(s) cleaned from server!");
    }

    public function reorderProducts(Request $request)
    {
        $ids = $request->input('orderedIds', []);
        DB::transaction(function () use ($ids) {
            foreach ($ids as $idx => $id) {
                Product::where('id', $id)->update(['sort_order' => $idx + 1]);
            }
        });
        return response()->json(['ok' => true]);
    }

    public function autoMixVendors(Request $request)
    {
        $catSlug = $request->input('category');
        $query = Product::with('category')->orderBy('sort_order');
        if ($catSlug) {
            $query->whereHas('category', fn ($c) => $c->where('slug', $catSlug));
        }
        $items = $query->get();

        // Group by vendor code (MJ-<VENDOR>-<CAT>-<NUM>) and interleave round-robin!
        $groups = [];
        foreach ($items as $p) {
            $groups[$p->vendor_code][] = $p;
        }
        $mixed = [];
        $round = 0;
        while (true) {
            $added = false;
            foreach ($groups as $vendorItems) {
                if (isset($vendorItems[$round])) {
                    $mixed[] = $vendorItems[$round];
                    $added = true;
                }
            }
            if (!$added) break;
            $round++;
        }

        DB::transaction(function () use ($mixed) {
            foreach ($mixed as $idx => $p) {
                $p->update(['sort_order' => $idx + 1]);
            }
        });

        return back()->with('success', 'Vendors mixed evenly across ' . count($mixed) . ' products!');
    }

    // ---- Bulk Excel & SKU Image Import ----
    public function importPage()
    {
        return view('admin.import');
    }

    public function downloadTemplate()
    {
        $file = $this->bulk->generateTemplate();
        return response()->download($file, 'MIRAKI-Bulk-Products-Template.xlsx')->deleteFileAfterSend(true);
    }

    public function importExcel(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:15360']);
        $res = $this->bulk->importExcel($request->file('file'));
        return back()->with('excelResult', $res);
    }

    public function importImages(Request $request)
    {
        $request->validate(['files' => 'required|array', 'files.*' => 'file|max:51200']);
        $res = $this->bulk->bulkUploadImages($request->file('files'));
        if ($request->expectsJson()) {
            return response()->json($res);
        }
        return back()->with('imgResult', $res);
    }

    // ---- Banners ----
    public function banners()
    {
        $banners = Banner::orderBy('sort_order')->get();
        return view('admin.banners', compact('banners'));
    }

    public function storeBanner(Request $request)
    {
        $request->validate(['title' => 'required|string|max:160', 'image' => 'required|image|max:8192']);
        $url = $this->media->upload($request->file('image'), 'banners');
        Banner::create([
            'badge_text' => $request->badge_text,
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'image_url' => $url,
            'cta_label' => $request->cta_label ?: 'Shop Now',
            'cta_href' => $request->cta_href ?: '/shop',
            'placement' => 'HERO',
            'sort_order' => (int) ($request->sort_order ?? (Banner::max('sort_order') + 1)),
            'is_active' => $request->boolean('is_active', true),
        ]);
        return back()->with('success', 'Hero banner added live to homepage!');
    }

    public function updateBanner(Request $request, Banner $banner)
    {
        $request->validate([
            'title' => 'required|string|max:160',
            'image' => 'nullable|image|max:8192',
        ]);
        $oldUrl = null;
        $url = $banner->image_url;
        if ($request->hasFile('image')) {
            $oldUrl = $banner->image_url;
            $url = $this->media->upload($request->file('image'), 'banners');
        }
        $banner->update([
            'badge_text' => $request->badge_text,
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'image_url' => $url,
            'cta_label' => $request->cta_label ?: 'Shop Now',
            'cta_href' => $request->cta_href ?: '/shop',
            'sort_order' => (int) ($request->sort_order ?? $banner->sort_order),
            'is_active' => $request->boolean('is_active'),
        ]);
        if ($oldUrl) $this->media->cleanupOrphanedUrls([$oldUrl]);
        return back()->with('success', 'Hero banner updated live!');
    }

    public function deleteBanner(Banner $banner)
    {
        $old = $banner->image_url;
        $banner->delete();
        $this->media->cleanupOrphanedUrls([$old]);
        return back()->with('success', 'Banner deleted.');
    }

    // ---- Orders, Delhivery One & Invoices ----
    public function orders()
    {
        AdminNotification::where('type', 'ADMIN_ORDER')->where('is_read', false)->update(['is_read' => true]);
        $orders = Order::with('items')->latest()->paginate(30);
        return view('admin.orders', compact('orders'));
    }

    public function updateOrderStatus(Request $request, Order $order)
    {
        $request->validate(['status' => 'required|string']);
        $order->update(['status' => $request->status]);
        OrderStatusHistory::create(['order_id' => $order->id, 'status' => $request->status, 'note' => 'Updated by Admin']);
        return back()->with('success', "Order {$order->order_number} updated to {$request->status}.");
    }

    public function shipDelhivery(Order $order)
    {
        $order->load('items');
        $res = $this->delhivery->createShipment($order);
        return back()->with('success', "Dispatched via Delhivery One! AWB: {$res['waybill']} ({$res['mode']} mode)");
    }

    public function syncDelhivery()
    {
        $res = $this->delhivery->syncActiveShipments();
        return back()->with('success', $res['message'] ?? "Synced {$res['checked']} shipment(s) — {$res['updated']} updated.");
    }

    // ---- Enquiries Log ----
    public function enquiries()
    {
        AdminNotification::where('type', 'ADMIN_ENQUIRY')->where('is_read', false)->update(['is_read' => true]);
        $enquiries = ContactEnquiry::latest()->get();
        return view('admin.enquiries', compact('enquiries'));
    }

    public function markEnquiryRead(ContactEnquiry $enquiry)
    {
        $enquiry->update(['status' => 'READ']);
        return back();
    }

    public function markAllEnquiriesRead()
    {
        ContactEnquiry::where('status', 'NEW')->update(['status' => 'READ']);
        AdminNotification::where('type', 'ADMIN_ENQUIRY')->update(['is_read' => true]);
        return back()->with('success', 'All enquiries marked as read!');
    }

    // ---- Returns & Exchange ----
    public function returns()
    {
        AdminNotification::where('type', 'ADMIN_RETURN')->where('is_read', false)->update(['is_read' => true]);
        $returns = ReturnRequest::latest()->get();
        return view('admin.returns', compact('returns'));
    }

    public function updateReturn(Request $request, ReturnRequest $returnRequest)
    {
        $returnRequest->update(['status' => $request->status, 'admin_note' => $request->admin_note]);
        return back()->with('success', 'Exchange request updated!');
    }

    // ---- Reviews Manager ----
    public function reviews()
    {
        $reviews = Review::with('product')->latest()->get();
        $products = Product::orderBy('name')->get(['id', 'name', 'sku']);
        return view('admin.reviews', compact('reviews', 'products'));
    }

    public function storeReview(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'author_name' => 'required|string|max:100',
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:120',
            'comment' => 'required|string|max:1000',
        ]);
        Review::create(array_merge($data, ['is_approved' => true, 'is_verified' => true, 'admin_added' => true]));
        return back()->with('success', 'Review published!');
    }

    public function deleteReview(Review $review)
    {
        $review->delete();
        return back()->with('success', 'Review deleted.');
    }

    // ---- Promotions (Coupons & B1GX Offers) ----
    public function promotions()
    {
        $coupons = Coupon::latest()->get();
        $offers = PromoOffer::orderBy('sort_order')->get();
        $categories = Category::orderBy('sort_order')->get();
        return view('admin.promotions', compact('coupons', 'offers', 'categories'));
    }

    public function storeCoupon(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:40|unique:coupons,code',
            'discount_type' => 'required|in:PERCENTAGE,FIXED_AMOUNT',
            'discount_value' => 'required|numeric|min:1',
            'min_order_value' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:180',
        ]);
        Coupon::create(array_merge($data, ['code' => strtoupper(trim($data['code'])), 'is_active' => true]));
        return back()->with('success', 'Coupon created!');
    }

    public function deleteCoupon(Coupon $coupon)
    {
        $coupon->delete();
        return back()->with('success', 'Coupon deleted.');
    }

    public function storeOffer(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:120',
            'badge_label' => 'required|string|max:40',
            'buy_qty' => 'required|integer|min:1',
            'get_qty' => 'required|integer|min:1',
            'target_category_slug' => 'nullable|string',
        ]);
        PromoOffer::create(array_merge($data, ['is_active' => true]));
        return back()->with('success', 'B1GX Offer created!');
    }

    public function deleteOffer(PromoOffer $offer)
    {
        $offer->delete();
        return back()->with('success', 'Offer removed.');
    }

    // ---- Barcode / QR Gun Scanner Stock ----
    public function scanner()
    {
        $recentProducts = Product::latest()->take(12)->get(['id', 'name', 'sku', 'barcode', 'stock_qty']);
        return view('admin.scanner', compact('recentProducts'));
    }

    public function scanAdjust(Request $request)
    {
        $code = trim((string) $request->input('code'));
        $mode = strtoupper((string) $request->input('mode', 'IN'));
        $qty = max(1, (int) $request->input('qty', 1));

        $product = Product::where('barcode', $code)->orWhereRaw('LOWER(sku) = ?', [strtolower($code)])->first();
        if (!$product) {
            return response()->json(['ok' => false, 'message' => "No product found for barcode/SKU: {$code}"], 404);
        }

        $before = $product->stock_qty;
        $after = match ($mode) {
            'OUT' => max(0, $before - $qty),
            'SET' => $qty,
            default => $before + $qty,
        };
        $product->update(['stock_qty' => $after]);
        StockTransaction::create([
            'product_id' => $product->id,
            'type' => $mode === 'OUT' ? 'STOCK_OUT' : ($mode === 'SET' ? 'ADJUST' : 'STOCK_IN'),
            'quantity_delta' => $after - $before,
            'balance_before' => $before,
            'balance_after' => $after,
            'reference_type' => 'GUN_SCANNER',
            'note' => "Scanned {$code} ({$mode})",
        ]);

        return response()->json(['ok' => true, 'product' => $product->name, 'sku' => $product->sku, 'stock' => $after]);
    }

    // ---- Settings (Invoice Address/GSTIN Visibility, Social Links, Gateways, Announcements) ----
    public function settings()
    {
        $profile = SiteSetting::getValue('store_profile', [
            'storeName' => 'MIRAKI JEWELS',
            'legalName' => '',
            'phone' => '+91 8169426418',
            'email' => 'mirakijewels.india@gmail.com',
            'address' => '',
            'showAddressOnInvoice' => false,
            'gstin' => '',
            'showGstinOnInvoice' => false,
            'state' => '',
            'stateCode' => '27',
        ]);
        $social = SiteSetting::getValue('social_links', [
            'instagram' => 'https://www.instagram.com/miraqijewels/',
            'facebook' => '',
            'twitter' => '',
            'pinterest' => '',
            'youtube' => '',
            'whatsapp' => '918169426418',
        ]);
        $gateways = SiteSetting::getValue('payment_gateways', [
            'razorpay_enabled' => true,
            'cashfree_enabled' => true,
            'cod_enabled' => true,
        ]);
        $announcements = implode("\n", SiteSetting::getValue('announcements', [
            'FREE Pan-India Delivery on All Orders',
            'Get Extra Rs. 75 OFF on Prepaid Orders | COD Available',
        ]));
        $saleTimer = SiteSetting::getValue('sale_timer', [
            'enabled' => false,
            'label' => 'SALE ENDS IN',
            'ends_at' => '',
        ]);
        $categories = Category::orderBy('sort_order')->get();
        $categoryBanners = SiteSetting::getValue('category_banners', []);

        return view('admin.settings', compact('profile', 'social', 'gateways', 'announcements', 'saleTimer', 'categories', 'categoryBanners'));
    }

    public function saveSettings(Request $request)
    {
        SiteSetting::setValue('store_profile', [
            'storeName' => trim((string) $request->input('storeName', 'MIRAKI JEWELS')),
            'legalName' => trim((string) $request->input('legalName', '')),
            'phone' => trim((string) $request->input('phone', '+91 8169426418')),
            'email' => trim((string) $request->input('email', 'mirakijewels.india@gmail.com')),
            'address' => trim((string) $request->input('address', '')),
            'showAddressOnInvoice' => $request->boolean('showAddressOnInvoice'),
            'gstin' => strtoupper(trim((string) $request->input('gstin', ''))),
            'showGstinOnInvoice' => $request->boolean('showGstinOnInvoice'),
            'state' => trim((string) $request->input('state', '')),
            'stateCode' => trim((string) $request->input('stateCode', '27')),
        ], 'BRANDING');

        SiteSetting::setValue('social_links', [
            'instagram' => trim((string) $request->input('instagram', '')),
            'facebook' => trim((string) $request->input('facebook', '')),
            'twitter' => trim((string) $request->input('twitter', '')),
            'pinterest' => trim((string) $request->input('pinterest', '')),
            'youtube' => trim((string) $request->input('youtube', '')),
            'whatsapp' => trim((string) $request->input('whatsapp', '918169426418')),
        ], 'BRANDING');

        SiteSetting::setValue('payment_gateways', [
            'razorpay_enabled' => $request->boolean('razorpay_enabled'),
            'cashfree_enabled' => $request->boolean('cashfree_enabled'),
            'cod_enabled' => $request->boolean('cod_enabled'),
        ], 'PAYMENT');

        SiteSetting::setValue('sale_timer', [
            'enabled' => $request->boolean('sale_timer_enabled'),
            'label' => trim((string) $request->input('sale_timer_label', 'SALE ENDS IN')),
            'ends_at' => trim((string) $request->input('sale_timer_ends_at', '')),
        ], 'PROMOTION');

        $lines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $request->input('announcements', '')))));
        SiteSetting::setValue('announcements', $lines, 'BRANDING');

        return back()->with('success', 'Settings saved! Invoice, Footer, Gateways, Sale Timer & Announcements updated live.');
    }

    public function saveCategoryBanner(Request $request)
    {
        $request->validate([
            'category_slug' => 'required|string',
            'image' => 'nullable|image|max:8192',
        ]);
        $slug = $request->input('category_slug');
        $all = SiteSetting::getValue('category_banners', []);
        $current = $all[$slug] ?? [];

        $imageUrl = $current['image_url'] ?? null;
        if ($request->hasFile('image')) {
            $oldUrl = $imageUrl;
            $imageUrl = $this->media->upload($request->file('image'), 'banners');
            if ($oldUrl) $this->media->cleanupOrphanedUrls([$oldUrl]);
        }

        $all[$slug] = [
            'badge' => trim((string) $request->input('badge', 'MIRAKI Collection')),
            'title' => trim((string) $request->input('title', '')),
            'subtitle' => trim((string) $request->input('subtitle', '')),
            'image_url' => $imageUrl,
        ];
        SiteSetting::setValue('category_banners', $all, 'BRANDING');

        return back()->with('success', "Category banner saved for {$slug}!");
    }

    public function customers()
    {
        $customers = User::where('role', 'CUSTOMER')->withCount('orders')->latest()->get();
        return view('admin.customers', compact('customers'));
    }
}
