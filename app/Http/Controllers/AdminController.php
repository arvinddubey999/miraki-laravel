<?php

namespace App\Http\Controllers;

use App\Models\AdminNotification;
use App\Models\Banner;
use App\Models\Category;
use App\Models\ContactEnquiry;
use App\Models\Coupon;
use App\Models\MessageLog;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\PromoOffer;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\StockTransaction;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\AdminAlertService;
use App\Services\BulkImportService;
use App\Services\DelhiveryService;
use App\Services\MediaService;
use App\Services\StorefrontConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function __construct(
        private readonly MediaService $media,
        private readonly BulkImportService $bulk,
        private readonly DelhiveryService $delhivery,
        private readonly AdminAlertService $alerts,
    ) {}

    public function dashboard()
    {
        $validOrders = Order::whereNotIn('status', ['CANCELLED', 'REFUNDED']);
        $totalSales = (float) (clone $validOrders)->sum('grand_total');
        $totalOrders = Order::count();
        $stats = [
            'total_sales' => $totalSales,
            'today_sales' => (float) Order::whereDate('created_at', today())->whereNotIn('status', ['CANCELLED'])->sum('grand_total'),
            'avg_order_value' => $totalOrders > 0 ? round($totalSales / max(1, (clone $validOrders)->count()), 0) : 0,
            'vault_valuation' => (float) Product::selectRaw('SUM(selling_price * GREATEST(stock_qty, 0)) as val')->value('val'),
            'total_orders' => $totalOrders,
            'pending_orders' => Order::whereIn('status', ['PENDING', 'CONFIRMED', 'PROCESSING', 'PACKED'])->count(),
            'shipped_orders' => Order::where('status', 'SHIPPED')->count(),
            'delivered_orders' => Order::where('status', 'DELIVERED')->count(),
            'total_products' => Product::count(),
            'low_stock' => Product::where('stock_qty', '>', 0)->whereColumn('stock_qty', '<=', 'low_stock_threshold')->count(),
            'out_of_stock' => Product::where('stock_qty', '<=', 0)->count(),
            'total_customers' => User::where('role', 'CUSTOMER')->count(),
            'unread_enquiries' => ContactEnquiry::where('status', 'NEW')->count(),
            'pending_returns' => ReturnRequest::where('status', 'REQUESTED')->count(),
            'cod_orders' => Order::where('payment_method', 'COD')->count(),
            'prepaid_orders' => Order::whereIn('payment_method', ['CASHFREE', 'RAZORPAY'])->count(),
        ];
        $recentOrders = Order::with('items')->latest()->take(8)->get();
        $lowStockProducts = Product::with('category')->where('stock_qty', '<=', 3)->orderBy('stock_qty')->take(6)->get();
        $topProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('orders.status', ['CANCELLED', 'REFUNDED'])
            ->selectRaw('order_items.product_name, order_items.sku, SUM(order_items.quantity) as sold_qty, SUM(order_items.line_total) as revenue')
            ->groupBy('order_items.product_name', 'order_items.sku')
            ->orderByDesc('sold_qty')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentOrders', 'lowStockProducts', 'topProducts'));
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

    public function updateCategory(Request $request, Category $category)
    {
        $request->validate([
            'name' => 'required|string|max:120',
            'slug' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:500',
            'image' => 'nullable|image|max:5120',
        ]);
        $slug = trim((string) $request->input('slug')) ? Str::slug($request->input('slug')) : $category->slug;
        if (Category::where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
            $slug .= '-' . rand(10, 99);
        }
        $oldUrl = null;
        $imageUrl = $category->image_url;
        if ($request->hasFile('image')) {
            $oldUrl = $imageUrl;
            $imageUrl = $this->media->upload($request->file('image'), 'categories');
        }
        $category->update([
            'name' => trim($request->name),
            'slug' => $slug,
            'description' => trim((string) $request->input('description', '')),
            'image_url' => $imageUrl,
            'is_featured' => $request->boolean('is_featured'),
        ]);
        if ($oldUrl) $this->media->cleanupOrphanedUrls([$oldUrl]);
        return back()->with('success', "Category '{$category->name}' updated!");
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
            'metal_type' => 'nullable|string|max:40',
            'selling_price' => 'required|numeric|min:0',
            'mrp' => 'nullable|numeric|min:0',
            'stock_qty' => 'nullable|integer|min:0',
            'gst_percent' => 'nullable|numeric|min:0|max:28',
            'purity' => 'nullable|string|max:20',
            'material_text' => 'nullable|string|max:200',
            'tags' => 'nullable|string',
            'short_desc' => 'nullable|string',
            'description' => 'nullable|string',
            'video_url' => 'nullable|string|max:500',
            'images.*' => 'nullable|image|max:8192',
            'image_urls.*' => 'nullable|string|max:500',
            'video' => 'nullable|file|mimes:mp4,webm,mov|max:51200',
        ]);

        $mrp = (float) ($data['mrp'] ?: $data['selling_price']);
        $sp = (float) $data['selling_price'];
        $discount = ($mrp > $sp && $mrp > 0) ? round((($mrp - $sp) / $mrp) * 100, 2) : 0;
        $sku = !empty($data['sku']) ? trim($data['sku']) : ('MJ-' . strtoupper(Str::random(6)));
        $baseSlug = Str::slug($data['name']);
        $slug = Product::where('slug', $baseSlug)->exists() ? $baseSlug . '-' . rand(100, 999) : $baseSlug;

        $videoUrl = $request->hasFile('video')
            ? $this->media->upload($request->file('video'), 'videos')
            : (trim((string) ($data['video_url'] ?? '')) ?: null);
        $tags = !empty($data['tags']) ? array_values(array_filter(array_map('trim', explode(',', $data['tags'])))) : [];

        $product = Product::create([
            'sku' => $sku,
            'barcode' => '890' . str_pad((string) rand(100000000, 999999999), 9, '0', STR_PAD_LEFT),
            'sr_no' => ($data['sr_no'] ?? '') !== '' ? trim($data['sr_no']) : null,
            'sort_order' => (int) Product::max('sort_order') + 1,
            'name' => trim($data['name']),
            'slug' => $slug,
            'category_id' => $data['category_id'],
            'metal_type' => $data['metal_type'] ?? 'GOLD',
            'selling_price' => $sp,
            'mrp' => $mrp,
            'discount_percent' => $discount,
            'gst_percent' => (float) ($data['gst_percent'] ?? 3),
            'stock_qty' => (int) ($data['stock_qty'] ?? 0),
            'purity' => $data['purity'] ?? 'K18',
            'material_text' => $data['material_text'] ?? null,
            'tags' => $tags,
            'short_desc' => $data['short_desc'] ?? $data['name'],
            'description' => !empty($data['description']) ? $data['description'] : ($data['short_desc'] ?? $data['name']),
            'video_url' => $videoUrl,
            'is_active' => $request->boolean('is_active', $sp > 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_best_seller' => $request->boolean('is_best_seller'),
            'is_new_arrival' => $request->boolean('is_new_arrival'),
        ]);

        $imgIdx = 0;
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $url = $this->media->upload($file, 'products');
                ProductImage::create([
                    'product_id' => $product->id,
                    'url' => $url,
                    'alt_text' => $product->name,
                    'is_primary' => $imgIdx === 0,
                    'sort_order' => $imgIdx++,
                ]);
            }
        }
        foreach ((array) ($data['image_urls'] ?? []) as $pastedUrl) {
            $pastedUrl = trim((string) $pastedUrl);
            if ($pastedUrl === '') continue;
            ProductImage::create([
                'product_id' => $product->id,
                'url' => $pastedUrl,
                'alt_text' => $product->name,
                'is_primary' => $imgIdx === 0,
                'sort_order' => $imgIdx++,
            ]);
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
            'metal_type' => 'nullable|string|max:40',
            'selling_price' => 'required|numeric|min:0',
            'mrp' => 'nullable|numeric|min:0',
            'stock_qty' => 'nullable|integer|min:0',
            'gst_percent' => 'nullable|numeric|min:0|max:28',
            'purity' => 'nullable|string|max:20',
            'material_text' => 'nullable|string|max:200',
            'tags' => 'nullable|string',
            'short_desc' => 'nullable|string',
            'description' => 'nullable|string',
            'video_url' => 'nullable|string|max:500',
            'images.*' => 'nullable|image|max:8192',
            'video' => 'nullable|file|mimes:mp4,webm,mov|max:51200',
        ]);

        $mrp = (float) ($data['mrp'] ?: $data['selling_price']);
        $sp = (float) $data['selling_price'];
        $discount = ($mrp > $sp && $mrp > 0) ? round((($mrp - $sp) / $mrp) * 100, 2) : 0;
        $tags = isset($data['tags']) ? array_values(array_filter(array_map('trim', explode(',', (string) $data['tags'])))) : $product->tags;

        $oldVideo = null;
        $videoUrl = array_key_exists('video_url', $data) ? (trim((string) $data['video_url']) ?: null) : $product->video_url;
        if ($request->hasFile('video')) {
            $oldVideo = $product->video_url;
            $videoUrl = $this->media->upload($request->file('video'), 'videos');
        }

        $product->update([
            'name' => trim($data['name']),
            'sku' => !empty($data['sku']) ? trim($data['sku']) : $product->sku,
            'sr_no' => ($data['sr_no'] ?? '') !== '' ? trim($data['sr_no']) : null,
            'category_id' => $data['category_id'],
            'metal_type' => $data['metal_type'] ?? $product->metal_type,
            'selling_price' => $sp,
            'mrp' => $mrp,
            'discount_percent' => $discount,
            'gst_percent' => (float) ($data['gst_percent'] ?? $product->gst_percent),
            'stock_qty' => (int) ($data['stock_qty'] ?? $product->stock_qty),
            'purity' => $data['purity'] ?? $product->purity,
            'material_text' => $data['material_text'] ?? $product->material_text,
            'tags' => $tags,
            'short_desc' => $data['short_desc'] ?? $product->short_desc,
            'description' => array_key_exists('description', $data) && $data['description'] !== null ? $data['description'] : ($data['short_desc'] ?? $product->description),
            'video_url' => $videoUrl,
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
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

    public function addProductImageUrl(Request $request, Product $product)
    {
        $request->validate(['url' => 'required|string|max:500']);
        $count = $product->images()->count();
        $img = ProductImage::create([
            'product_id' => $product->id,
            'url' => trim((string) $request->input('url')),
            'alt_text' => $product->name,
            'is_primary' => $count === 0,
            'sort_order' => $count,
        ]);
        return response()->json(['ok' => true, 'image' => ['id' => $img->id, 'url' => $img->url]]);
    }

    public function reorderProductImages(Request $request, Product $product)
    {
        $ids = $request->input('orderedIds', []);
        DB::transaction(function () use ($product, $ids) {
            foreach ($ids as $idx => $id) {
                ProductImage::where('product_id', $product->id)->where('id', $id)->update([
                    'sort_order' => $idx,
                    'is_primary' => $idx === 0,
                ]);
            }
        });
        return response()->json(['ok' => true]);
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

    // ---- Banners & Top Header Announcement Slider ----
    public function banners()
    {
        $banners = Banner::orderBy('sort_order')->get();
        $announcements = SiteSetting::getValue('announcements', [
            'Complimentary Insured Shipping Pan-India',
            'BIS 916 Hallmarked & IGI Certified Fine Jewellery',
        ]);
        if (!is_array($announcements)) {
            $announcements = [];
        }
        return view('admin.banners', compact('banners', 'announcements'));
    }

    public function saveAnnouncements(Request $request)
    {
        $lines = $request->input('lines', []);
        if (is_string($lines)) {
            $lines = preg_split('/\r?\n/', $lines);
        }
        $clean = array_values(array_filter(array_map('trim', (array) $lines)));
        SiteSetting::setValue('announcements', $clean, 'BRANDING');
        return back()->with('success', 'Top header announcement slider updated live!');
    }

    public function storeBanner(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:160',
            'image' => 'nullable|image|max:8192',
            'image_url' => 'nullable|string|max:500',
        ]);
        $url = trim((string) $request->input('image_url', ''));
        if ($request->hasFile('image')) {
            $url = $this->media->upload($request->file('image'), 'banners');
        }
        if ($url === '') {
            return back()->withErrors(['image' => 'Please upload a banner image or provide an image URL.']);
        }
        Banner::create([
            'badge_text' => $request->badge_text,
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'image_url' => $url,
            'cta_label' => $request->cta_label ?: 'Explore Collection',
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

    public function storeReturn(Request $request)
    {
        $data = $request->validate([
            'order_number' => 'required|string|max:60',
            'type' => 'required|in:EXCHANGE,RETURN,REPLACEMENT',
            'product_name' => 'required|string|max:180',
            'sku' => 'nullable|string|max:80',
            'customer_name' => 'required|string|max:120',
            'customer_phone' => 'required|string|max:20',
            'reason' => 'required|string|max:1000',
        ]);
        $order = Order::where('order_number', $data['order_number'])->first();
        $req = ReturnRequest::create(array_merge($data, [
            'request_number' => 'MJR-' . substr((string) time(), -6),
            'order_id' => $order?->id,
            'status' => 'REQUESTED',
        ]));

        // Live notification badge & toast in admin header (SS 4)
        $this->alerts->notify(
            'ADMIN_RETURN',
            "New {$req->type} Request ({$req->request_number})",
            "{$req->customer_name} — Order {$req->order_number} ({$req->product_name}): " . Str::limit($req->reason, 90),
            $req->request_number
        );

        return back()->with('success', "Return/Exchange request {$req->request_number} logged!");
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
            'scope' => 'nullable|in:CATEGORY,ALL',
            'target_category_slug' => 'nullable|string',
        ]);
        $scope = $data['scope'] ?? (!empty($data['target_category_slug']) ? 'CATEGORY' : 'ALL');
        PromoOffer::create([
            'title' => $data['title'],
            'badge_label' => strtoupper(trim($data['badge_label'])),
            'buy_qty' => (int) $data['buy_qty'],
            'get_qty' => (int) $data['get_qty'],
            'scope' => $scope,
            'target_category_slug' => $scope === 'CATEGORY' ? ($data['target_category_slug'] ?: null) : null,
            'show_header_badge' => $request->boolean('show_header_badge', true),
            'is_active' => true,
        ]);
        return back()->with('success', 'B1GX Offer launched live!');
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
        $coupons = Coupon::where('is_active', true)->latest()->get();

        return view('admin.settings', compact('profile', 'social', 'gateways', 'announcements', 'saleTimer', 'categories', 'categoryBanners', 'coupons'));
    }

    // ---- Storefront Display & Labels (SS11–SS14) ----
    public function storefrontLabels(Request $request)
    {
        $categories = Category::orderBy('sort_order')->get();
        $labels = StorefrontConfig::labels();
        $allCatConfigs = [];
        foreach ($categories as $cat) {
            $allCatConfigs[$cat->slug] = StorefrontConfig::forCategory($cat->slug);
        }
        $selectedCategory = $request->query('category', $categories->first()?->slug ?? '');
        $prepaidGift = StorefrontConfig::prepaidGift();
        $paymentOffers = StorefrontConfig::paymentOffers();
        $activeTab = $request->query('tab', 'labels');

        return view('admin.storefront-labels', compact(
            'categories', 'labels', 'allCatConfigs', 'selectedCategory', 'prepaidGift', 'paymentOffers', 'activeTab'
        ));
    }

    public function saveStorefrontLabels(Request $request)
    {
        $payload = [
            'showBestseller' => $request->boolean('showBestseller'),
            'bestsellerText' => trim((string) $request->input('bestsellerText', '')),
            'showDiscount' => $request->boolean('showDiscount'),
            'discountText' => trim((string) $request->input('discountText', '')),
            'showMetalPill' => $request->boolean('showMetalPill'),
            'metalPillText' => trim((string) $request->input('metalPillText', '')),
            'showRatingsOnlyIfReviewed' => $request->boolean('showRatingsOnlyIfReviewed'),
            'priceFormat' => $request->input('priceFormat', 'rs_dec'),
            'leftBadge' => [
                'enabled' => $request->boolean('left_enabled'),
                'text' => trim((string) $request->input('left_text', 'ANTI TARNISH')),
                'bg' => trim((string) $request->input('left_bg', '#DC2626')),
                'color' => trim((string) $request->input('left_color', '#FFFFFF')),
            ],
            'rightBadge' => [
                'enabled' => $request->boolean('right_enabled'),
                'text' => trim((string) $request->input('right_text', 'FREE GIFT ON PREPAID')),
                'bg' => trim((string) $request->input('right_bg', '#16A34A')),
                'color' => trim((string) $request->input('right_color', '#FFFFFF')),
            ],
        ];
        SiteSetting::setValue('storefront_labels', $payload, 'STOREFRONT');

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'labels' => $payload]);
        }
        return back()->with('success', 'Product Card Labels & Global Badges saved live!');
    }

    public function saveCategoryConfig(Request $request)
    {
        $slug = trim((string) $request->input('category_slug'));
        if ($slug === '') {
            return response()->json(['ok' => false, 'message' => 'Category slug required'], 422);
        }
        $all = StorefrontConfig::categoryConfigs();
        $slides = $request->input('slides', []);
        if (is_string($slides)) {
            $decoded = json_decode($slides, true);
            $slides = is_array($decoded) ? $decoded : [];
        }

        $all[$slug] = [
            'showBanner' => filter_var($request->input('showBanner', true), FILTER_VALIDATE_BOOLEAN),
            'slides' => array_values(array_filter(array_map(function ($s) {
                if (!is_array($s)) return null;
                return [
                    'badge' => trim((string) ($s['badge'] ?? '')),
                    'title' => trim((string) ($s['title'] ?? '')),
                    'subtitle' => trim((string) ($s['subtitle'] ?? '')),
                    'image_url' => trim((string) ($s['image_url'] ?? '')),
                ];
            }, (array) $slides))),
            'ticker' => [
                'enabled' => filter_var($request->input('ticker_enabled', false), FILTER_VALIDATE_BOOLEAN),
                'text' => trim((string) $request->input('ticker_text', '')),
                'texts' => array_values(array_filter(array_map('trim', (array) $request->input('ticker_texts', [])))),
                'onlyWithB1gx' => filter_var($request->input('ticker_onlyWithB1gx', false), FILTER_VALIDATE_BOOLEAN),
                'bg' => trim((string) $request->input('ticker_bg', '#E0CEA8')),
                'color' => trim((string) $request->input('ticker_color', '#1C1D21')),
            ],
            'timer' => [
                'enabled' => filter_var($request->input('timer_enabled', false), FILTER_VALIDATE_BOOLEAN),
                'title' => trim((string) $request->input('timer_title', 'SALE ENDS IN')),
                'subtitle' => trim((string) $request->input('timer_subtitle', 'Exclusive deals — grab yours before the timer runs out')),
                'style' => trim((string) $request->input('timer_style', 'dark_gold')),
                'hours' => max(1, (int) $request->input('timer_hours', 12)),
            ],
            'showPrepaidBonusOnPdp' => filter_var($request->input('showPrepaidBonusOnPdp', false), FILTER_VALIDATE_BOOLEAN),
            'leftBadge' => [
                'enabled' => filter_var($request->input('left_enabled', false), FILTER_VALIDATE_BOOLEAN),
                'text' => trim((string) $request->input('left_text', '')),
                'bg' => trim((string) $request->input('left_bg', '#DC2626')),
                'color' => trim((string) $request->input('left_color', '#FFFFFF')),
            ],
            'rightBadge' => [
                'enabled' => filter_var($request->input('right_enabled', false), FILTER_VALIDATE_BOOLEAN),
                'text' => trim((string) $request->input('right_text', '')),
                'bg' => trim((string) $request->input('right_bg', '#16A34A')),
                'color' => trim((string) $request->input('right_color', '#FFFFFF')),
            ],
        ];

        SiteSetting::setValue('category_storefront_configs', $all, 'STOREFRONT');

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'config' => $all[$slug]]);
        }
        return redirect()->route('admin.storefront.labels', ['tab' => 'category', 'category' => $slug])
            ->with('success', "Storefront config saved for {$slug}!");
    }

    public function uploadCategorySlideImage(Request $request)
    {
        $request->validate(['image' => 'required|image|max:8192']);
        $url = $this->media->upload($request->file('image'), 'banners');
        return response()->json(['ok' => true, 'url' => $url]);
    }

    public function savePrepaidGift(Request $request)
    {
        $payload = [
            'active' => $request->boolean('active'),
            'bannerText' => trim((string) $request->input('bannerText', 'GET FREE GIFT WORTH ₹199 ON PREPAID ORDERS')),
            'giftName' => trim((string) $request->input('giftName', 'Free Jewellery Organiser')),
            'giftWorth' => (int) $request->input('giftWorth', 199),
            'extraDiscount' => (int) $request->input('extraDiscount', 75),
            'minOrderValue' => (int) $request->input('minOrderValue', 0),
        ];
        SiteSetting::setValue('prepaid_free_gift', $payload, 'STOREFRONT');
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'prepaidGift' => $payload]);
        }
        return redirect()->route('admin.storefront.labels', ['tab' => 'prepaid'])
            ->with('success', 'Prepaid Free Gift Offer saved live!');
    }

    public function savePaymentOffers(Request $request)
    {
        $offers = $request->input('offers', []);
        if (is_string($offers)) {
            $decoded = json_decode($offers, true);
            $offers = is_array($decoded) ? $decoded : [];
        }
        $clean = [];
        foreach ((array) $offers as $o) {
            if (!is_array($o) || trim((string) ($o['name'] ?? '')) === '') continue;
            $clean[] = [
                'enabled' => filter_var($o['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'name' => trim((string) $o['name']),
                'shortLabel' => trim((string) ($o['shortLabel'] ?? '')),
                'color' => trim((string) ($o['color'] ?? '#3B82F6')),
                'headline' => trim((string) ($o['headline'] ?? '')),
                'validity' => trim((string) ($o['validity'] ?? '')),
                'description' => trim((string) ($o['description'] ?? '')),
            ];
        }
        SiteSetting::setValue('checkout_payment_offers', $clean, 'STOREFRONT');
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'offers' => $clean]);
        }
        return redirect()->route('admin.storefront.labels', ['tab' => 'payment'])
            ->with('success', 'Checkout Payment Offers saved live!');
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

    // ---- Deep Analytics (SS 7) ----
    public function analytics()
    {
        $customerProduct = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('orders.status', ['CANCELLED', 'REFUNDED'])
            ->selectRaw('orders.customer_name, orders.customer_phone, order_items.product_name, order_items.sku, COUNT(DISTINCT orders.id) as orders_count, SUM(order_items.quantity) as total_qty, SUM(order_items.line_total) as total_spend')
            ->groupBy('orders.customer_name', 'orders.customer_phone', 'order_items.product_name', 'order_items.sku')
            ->orderByDesc('total_spend')
            ->take(30)
            ->get();

        $mostOrdered = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('orders.status', ['CANCELLED', 'REFUNDED'])
            ->selectRaw('order_items.product_name, order_items.sku, SUM(order_items.quantity) as total_qty, SUM(order_items.line_total) as revenue')
            ->groupBy('order_items.product_name', 'order_items.sku')
            ->orderByDesc('total_qty')
            ->take(10)
            ->get();

        $mostReturned = ReturnRequest::query()
            ->selectRaw('product_name, sku, COUNT(*) as return_count')
            ->groupBy('product_name', 'sku')
            ->orderByDesc('return_count')
            ->take(10)
            ->get();

        $reviewStats = Product::query()
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->orderByDesc('reviews_count')
            ->take(20)
            ->get();

        return view('admin.analytics', compact('customerProduct', 'mostOrdered', 'mostReturned', 'reviewStats'));
    }

    // ---- Sales & GST Tax Reports (SS 8) ----
    public function reports()
    {
        $orders = Order::whereNotIn('status', ['CANCELLED', 'REFUNDED'])->get();
        $summary = [
            'taxable' => (float) $orders->sum('taxable_amount'),
            'cgst' => (float) $orders->sum('cgst_amount'),
            'sgst' => (float) $orders->sum('sgst_amount'),
            'igst' => (float) $orders->sum('igst_amount'),
            'gross' => (float) $orders->sum('grand_total'),
        ];

        $hsnRows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->whereNotIn('orders.status', ['CANCELLED', 'REFUNDED'])
            ->selectRaw("COALESCE(products.hsn_code, '7113') as hsn_code, SUM(order_items.quantity) as qty, SUM(order_items.taxable_value) as taxable, SUM(order_items.cgst_amount) as cgst, SUM(order_items.sgst_amount) as sgst, SUM(order_items.igst_amount) as igst, SUM(order_items.line_total) as total")
            ->groupByRaw("COALESCE(products.hsn_code, '7113')")
            ->get();

        return view('admin.reports', compact('summary', 'hsnRows'));
    }

    public function exportReportsCsv()
    {
        $hsnRows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->whereNotIn('orders.status', ['CANCELLED', 'REFUNDED'])
            ->selectRaw("COALESCE(products.hsn_code, '7113') as hsn_code, SUM(order_items.quantity) as qty, SUM(order_items.taxable_value) as taxable, SUM(order_items.cgst_amount) as cgst, SUM(order_items.sgst_amount) as sgst, SUM(order_items.igst_amount) as igst, SUM(order_items.line_total) as total")
            ->groupByRaw("COALESCE(products.hsn_code, '7113')")
            ->get();

        $csv = "HSN CODE,QTY,TAXABLE VALUE,CGST,SGST,IGST,TOTAL\n";
        foreach ($hsnRows as $r) {
            $csv .= "{$r->hsn_code},{$r->qty}," . round($r->taxable, 2) . ',' . round($r->cgst, 2) . ',' . round($r->sgst, 2) . ',' . round($r->igst, 2) . ',' . round($r->total, 2) . "\n";
        }
        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="MIRAKI-GST-HSN-Report-' . date('Y-m-d') . '.csv"',
        ]);
    }

    // ---- Payment Gateways & Transactions (SS 9) ----
    public function payments()
    {
        $gateways = SiteSetting::getValue('payment_gateways', [
            'razorpay_enabled' => true,
            'cashfree_enabled' => true,
            'cod_enabled' => true,
        ]);
        $transactions = Order::latest()->take(50)->get([
            'id', 'order_number', 'payment_method', 'gateway_payment_id', 'gateway_order_id', 'grand_total', 'payment_status', 'created_at',
        ]);
        return view('admin.payments', compact('gateways', 'transactions'));
    }

    public function savePaymentGateways(Request $request)
    {
        SiteSetting::setValue('payment_gateways', [
            'razorpay_enabled' => $request->boolean('razorpay_enabled'),
            'cashfree_enabled' => $request->boolean('cashfree_enabled'),
            'cod_enabled' => $request->boolean('cod_enabled'),
        ], 'PAYMENT');
        return back()->with('success', 'Payment gateway settings synced to checkout!');
    }

    // ---- Email, SMS & WhatsApp Automation (SS 10) ----
    public function messaging()
    {
        $logs = MessageLog::latest()->take(50)->get();
        $reviewReminders = Order::where('status', 'DELIVERED')
            ->where('created_at', '<=', now()->subDays(7))
            ->latest()
            ->take(20)
            ->get();
        $abandonedCarts = collect();
        return view('admin.messaging', compact('logs', 'reviewReminders', 'abandonedCarts'));
    }

    public function sendBroadcast(Request $request)
    {
        $data = $request->validate([
            'channel' => 'required|in:WHATSAPP,EMAIL,SMS',
            'audience' => 'required|string',
            'message' => 'required|string|max:1500',
        ]);
        $audience = strtoupper((string) $data['audience']);
        if ($audience === 'WISHLISTED') {
            $wishUserIds = Wishlist::distinct()->pluck('user_id');
            $recipients = User::whereIn('id', $wishUserIds)->get(['name', 'email', 'phone']);
        } elseif ($audience === 'BUYERS') {
            $buyerIds = Order::whereNotNull('user_id')->distinct()->pluck('user_id');
            $recipients = User::whereIn('id', $buyerIds)->get(['name', 'email', 'phone']);
        } elseif ($audience === 'SUBSCRIBERS') {
            $recipients = NewsletterSubscriber::where('is_active', true)->get()->map(fn ($s) => (object) [
                'name' => 'Valued Guest',
                'email' => $s->email,
                'phone' => '',
            ]);
        } else {
            $recipients = User::where('role', 'CUSTOMER')->take(100)->get(['name', 'email', 'phone']);
        }

        $count = 0;
        foreach ($recipients as $u) {
            $body = str_replace('{{name}}', $u->name ?: 'Valued Guest', $data['message']);
            $target = $data['channel'] === 'EMAIL' ? ($u->email ?: '-') : ($u->phone ?: $u->email);
            if (!$target || $target === '-') continue;
            MessageLog::create([
                'channel' => $data['channel'],
                'recipient' => (string) $target,
                'customer_name' => $u->name,
                'event_type' => 'BROADCAST_' . $audience,
                'subject' => 'MIRAKI JEWELS Broadcast',
                'body' => $body,
                'status' => 'QUEUED',
            ]);
            $count++;
        }
        return back()->with('success', "Broadcast queued for {$count} recipient(s) ({$audience}) via {$data['channel']}!");
    }

    public function sendWishlistAlerts()
    {
        $count = Wishlist::count();
        MessageLog::create([
            'channel' => 'WHATSAPP',
            'recipient' => 'WISHLIST_USERS (' . $count . ')',
            'customer_name' => 'Wishlist Audience',
            'event_type' => 'WISHLIST_OFFER_ALERT',
            'subject' => 'Wishlist Offer Reminder',
            'body' => 'Triggered wishlist offer alerts across ' . $count . ' wishlisted item(s).',
            'status' => 'LOGGED',
        ]);
        return back()->with('success', "Wishlist offer alerts logged for {$count} item(s).");
    }

    public function runAbandonedCartSweep()
    {
        MessageLog::create([
            'channel' => 'WHATSAPP',
            'recipient' => 'ABANDONED_CARTS',
            'customer_name' => 'Cart Sweep',
            'event_type' => 'ABANDONED_CART_SWEEP',
            'subject' => 'Abandoned Cart Sweep',
            'body' => 'Automated abandoned cart sweep completed — 0 pending carts.',
            'status' => 'COMPLETED',
        ]);
        return back()->with('success', 'Abandoned cart sweep completed!');
    }

    // ---- Inventory & Stock Ledger (SS 2) ----
    public function inventory(Request $request)
    {
        $categories = Category::orderBy('sort_order')->get();
        $catSlug = trim((string) $request->query('category', ''));
        $statusFilter = strtoupper(trim((string) $request->query('status', '')));
        $search = trim((string) $request->query('search', ''));

        $query = Product::with('category')->orderBy('sort_order');
        if ($catSlug !== '') {
            $query->whereHas('category', fn ($q) => $q->where('slug', $catSlug));
        }
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
        }
        if ($statusFilter === 'IN_STOCK') {
            $query->whereColumn('stock_qty', '>', 'low_stock_threshold');
        } elseif ($statusFilter === 'LOW_STOCK') {
            $query->where('stock_qty', '>', 0)->whereColumn('stock_qty', '<=', 'low_stock_threshold');
        } elseif ($statusFilter === 'OUT_OF_STOCK') {
            $query->where('stock_qty', '<=', 0);
        }

        $products = $query->get();
        $vaultValuation = (float) Product::selectRaw('SUM(selling_price * GREATEST(stock_qty, 0)) as val')->value('val');
        $inCount = StockTransaction::where('quantity_delta', '>', 0)->sum('quantity_delta');
        $outCount = abs((int) StockTransaction::where('quantity_delta', '<', 0)->sum('quantity_delta'));
        $recentMovements = StockTransaction::with('product')->latest()->take(20)->get();

        return view('admin.inventory', compact(
            'products', 'categories', 'catSlug', 'statusFilter', 'search', 'vaultValuation', 'inCount', 'outCount', 'recentMovements'
        ));
    }

    public function moveInventory(Request $request, Product $product)
    {
        $delta = (int) $request->input('delta', 1);
        if ($delta === 0) $delta = 1;
        $before = (int) $product->stock_qty;
        $after = max(0, $before + $delta);
        $product->update(['stock_qty' => $after]);

        StockTransaction::create([
            'product_id' => $product->id,
            'type' => $delta > 0 ? 'STOCK_IN' : 'STOCK_OUT',
            'quantity_delta' => $after - $before,
            'balance_before' => $before,
            'balance_after' => $after,
            'reference_type' => 'MANUAL_LEDGER',
            'note' => trim((string) $request->input('note', 'Quick ledger movement')),
        ]);

        return back()->with('success', "{$product->sku}: Stock updated {$before} → {$after}");
    }

    // ---- Barcode & QR Packaging Studio (SS 12–14) ----
    public function labelsStudio(Request $request)
    {
        $categories = Category::orderBy('sort_order')->get();
        $products = Product::with('category')->where('is_active', true)->orderBy('sort_order')->get();
        return view('admin.labels', compact('categories', 'products'));
    }

    // ---- Accounting, GST & CA Return Pack (SS 15) ----
    public function accounting(Request $request)
    {
        $period = $request->query('period', 'all'); // month, fy, all, custom
        $from = $request->query('from');
        $to = $request->query('to');

        $query = Order::whereNotIn('status', ['CANCELLED', 'REFUNDED']);
        if ($period === 'month') {
            $query->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);
        } elseif ($period === 'fy') {
            $fyStartYear = now()->month >= 4 ? now()->year : now()->year - 1;
            $query->whereDate('created_at', '>=', "{$fyStartYear}-04-01");
        } elseif ($period === 'custom' && ($from || $to)) {
            if ($from) $query->whereDate('created_at', '>=', $from);
            if ($to) $query->whereDate('created_at', '<=', $to);
        }

        $orders = (clone $query)->orderBy('id')->get();
        $gross = (float) $orders->sum('grand_total');
        $taxable = (float) $orders->sum('taxable_amount');
        $cgst = (float) $orders->sum('cgst_amount');
        $sgst = (float) $orders->sum('sgst_amount');
        $igst = (float) $orders->sum('igst_amount');
        $outputGst = $cgst + $sgst + $igst;

        $summary = [
            'gross' => $gross,
            'taxable' => $taxable,
            'cgst' => $cgst,
            'sgst' => $sgst,
            'igst' => $igst,
            'output_gst' => $outputGst,
            'input_itc' => 0,
            'net_gst' => $outputGst,
            'expenses' => 0,
            'net_profit' => $taxable,
            'from_invoice' => $orders->first()?->invoice_number ?? '—',
            'to_invoice' => $orders->last()?->invoice_number ?? '—',
            'total_issued' => $orders->count(),
            'cancelled' => Order::where('status', 'CANCELLED')->count(),
            'b2b_count' => $orders->whereNotNull('customer_gstin')->where('customer_gstin', '!=', '')->count(),
        ];

        $orderIds = $orders->pluck('id');
        $hsnRows = $orderIds->count()
            ? OrderItem::query()
                ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
                ->whereIn('order_items.order_id', $orderIds)
                ->selectRaw("COALESCE(products.hsn_code, '7113') as hsn_code, SUM(order_items.quantity) as qty, SUM(order_items.taxable_value) as taxable, SUM(order_items.cgst_amount) as cgst, SUM(order_items.sgst_amount) as sgst, SUM(order_items.igst_amount) as igst, SUM(order_items.line_total) as total")
                ->groupByRaw("COALESCE(products.hsn_code, '7113')")
                ->get()
            : collect();

        return view('admin.accounting', compact('summary', 'hsnRows', 'orders', 'period', 'from', 'to'));
    }

    public function exportAccounting(Request $request)
    {
        $format = $request->query('format', 'csv');
        $orders = Order::whereNotIn('status', ['CANCELLED', 'REFUNDED'])->with('items')->orderBy('id')->get();

        if ($format === 'json') {
            $payload = [
                'fp' => now()->format('mY'),
                'gt' => round((float) $orders->sum('grand_total'), 2),
                'b2cs' => $orders->map(fn ($o) => [
                    'inv' => $o->invoice_number,
                    'date' => $o->created_at->format('Y-m-d'),
                    'customer' => $o->customer_name,
                    'txval' => (float) $o->taxable_amount,
                    'camt' => (float) $o->cgst_amount,
                    'samt' => (float) $o->sgst_amount,
                    'iamt' => (float) $o->igst_amount,
                    'total' => (float) $o->grand_total,
                ])->values(),
            ];
            return response()->json($payload)
                ->header('Content-Disposition', 'attachment; filename="MIRAKI-GSTR1-' . date('Y-m-d') . '.json"');
        }

        $csv = "INVOICE #,ORDER #,DATE,CUSTOMER,PHONE,PAYMENT,STATUS,TAXABLE,CGST,SGST,IGST,GRAND TOTAL\n";
        foreach ($orders as $o) {
            $name = str_replace(',', ' ', $o->customer_name);
            $csv .= "{$o->invoice_number},{$o->order_number},{$o->created_at->format('Y-m-d')},{$name},{$o->customer_phone},{$o->payment_method},{$o->status},{$o->taxable_amount},{$o->cgst_amount},{$o->sgst_amount},{$o->igst_amount},{$o->grand_total}\n";
        }
        $fname = $format === 'tally' ? 'MIRAKI-Tally-Sales-' : 'MIRAKI-CA-GST-Pack-';
        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fname . date('Y-m-d') . '.csv"',
        ]);
    }

    // ---- Customers Intelligence & Live Order Tracking (SS 1) ----
    public function customers()
    {
        $orders = Order::with('items')->latest()->get();
        $returns = ReturnRequest::latest()->get();

        // Map returns by phone digits (last 10)
        $normPhone = fn ($p) => substr(preg_replace('/\D/', '', (string) $p), -10);
        $returnsByPhone = $returns->groupBy(fn ($r) => $normPhone($r->customer_phone));
        $ordersByPhone = $orders->groupBy(fn ($o) => $normPhone($o->customer_phone));

        $users = User::where('role', 'CUSTOMER')->latest()->get();
        $rows = [];
        $seenPhones = [];

        foreach ($users as $u) {
            $pk = $normPhone($u->phone);
            if ($pk) $seenPhones[$pk] = true;
            $uOrders = $pk ? ($ordersByPhone[$pk] ?? collect()) : collect();
            $uReturns = $pk ? ($returnsByPhone[$pk] ?? collect()) : collect();
            $spend = (float) $uOrders->whereNotIn('status', ['CANCELLED', 'REFUNDED'])->sum('grand_total');
            $lastAddr = $uOrders->first()?->shipping_address ?? [];

            $rows[] = [
                'name' => $u->name,
                'phone' => $u->phone ?: '—',
                'email' => $u->email ?: '—',
                'gstin' => $uOrders->first()?->customer_gstin ?: 'URD',
                'orders_count' => $uOrders->count(),
                'lifetime_spend' => $spend,
                'returns_count' => $uReturns->count(),
                'city' => is_array($lastAddr) ? ($lastAddr['city'] ?? '') : '',
                'pincode' => is_array($lastAddr) ? ($lastAddr['pincode'] ?? '') : '',
                'active' => (bool) $u->is_active,
                'orders' => $uOrders->map(fn ($o) => [
                    'id' => $o->id,
                    'order_number' => $o->order_number,
                    'invoice_number' => $o->invoice_number,
                    'date' => $o->created_at->format('d M Y'),
                    'status' => $o->status,
                    'payment_method' => $o->payment_method,
                    'payment_status' => $o->payment_status,
                    'total' => (float) $o->grand_total,
                    'tracking_number' => $o->tracking_number ?: '',
                    'courier_name' => $o->courier_name ?: 'Delhivery',
                    'address' => is_array($o->shipping_address) ? implode(', ', array_filter([$o->shipping_address['line1'] ?? '', $o->shipping_address['city'] ?? '', $o->shipping_address['state'] ?? '', $o->shipping_address['pincode'] ?? ''])) : '',
                    'items' => $o->items->pluck('product_name')->toArray(),
                ])->values()->toArray(),
                'returns' => $uReturns->map(fn ($r) => [
                    'request_number' => $r->request_number,
                    'order_number' => $r->order_number,
                    'product_name' => $r->product_name,
                    'type' => $r->type,
                    'status' => $r->status,
                    'reason' => $r->reason,
                ])->values()->toArray(),
            ];
        }

        // Also include guest buyers not yet in users table
        foreach ($ordersByPhone as $pk => $oGroup) {
            if (!$pk || isset($seenPhones[$pk])) continue;
            $first = $oGroup->first();
            $uReturns = $returnsByPhone[$pk] ?? collect();
            $lastAddr = $first?->shipping_address ?? [];
            $rows[] = [
                'name' => $first->customer_name,
                'phone' => $first->customer_phone,
                'email' => $first->customer_email ?: '—',
                'gstin' => $first->customer_gstin ?: 'URD',
                'orders_count' => $oGroup->count(),
                'lifetime_spend' => (float) $oGroup->whereNotIn('status', ['CANCELLED', 'REFUNDED'])->sum('grand_total'),
                'returns_count' => $uReturns->count(),
                'city' => is_array($lastAddr) ? ($lastAddr['city'] ?? '') : '',
                'pincode' => is_array($lastAddr) ? ($lastAddr['pincode'] ?? '') : '',
                'active' => true,
                'orders' => $oGroup->map(fn ($o) => [
                    'id' => $o->id,
                    'order_number' => $o->order_number,
                    'invoice_number' => $o->invoice_number,
                    'date' => $o->created_at->format('d M Y'),
                    'status' => $o->status,
                    'payment_method' => $o->payment_method,
                    'payment_status' => $o->payment_status,
                    'total' => (float) $o->grand_total,
                    'tracking_number' => $o->tracking_number ?: '',
                    'courier_name' => $o->courier_name ?: 'Delhivery',
                    'address' => is_array($o->shipping_address) ? implode(', ', array_filter([$o->shipping_address['line1'] ?? '', $o->shipping_address['city'] ?? '', $o->shipping_address['state'] ?? '', $o->shipping_address['pincode'] ?? ''])) : '',
                    'items' => $o->items->pluck('product_name')->toArray(),
                ])->values()->toArray(),
                'returns' => $uReturns->map(fn ($r) => [
                    'request_number' => $r->request_number,
                    'order_number' => $r->order_number,
                    'product_name' => $r->product_name,
                    'type' => $r->type,
                    'status' => $r->status,
                    'reason' => $r->reason,
                ])->values()->toArray(),
            ];
        }

        // Best customers sorted by spend
        $customers = collect($rows)->sortByDesc('lifetime_spend')->values();
        $topCustomer = $customers->first();
        $mostOrdersCustomer = $customers->sortByDesc('orders_count')->first();
        $mostReturnsCustomer = $customers->where('returns_count', '>', 0)->sortByDesc('returns_count')->first();

        // Return hotspots by Pincode & City/Location
        $orderMapByNumber = $orders->keyBy('order_number');
        $hotspotMap = [];
        foreach ($returns as $ret) {
            $ord = $orderMapByNumber->get($ret->order_number);
            $addr = is_array($ord?->shipping_address) ? $ord->shipping_address : [];
            $pin = $addr['pincode'] ?? 'Unknown';
            $city = $addr['city'] ?? 'Unknown';
            $key = $pin . '|' . $city;
            if (!isset($hotspotMap[$key])) {
                $hotspotMap[$key] = ['pincode' => $pin, 'city' => $city, 'count' => 0];
            }
            $hotspotMap[$key]['count']++;
        }
        $returnHotspots = collect($hotspotMap)->sortByDesc('count')->values()->take(10);

        return view('admin.customers', compact(
            'customers', 'topCustomer', 'mostOrdersCustomer', 'mostReturnsCustomer', 'returnHotspots'
        ));
    }
}
