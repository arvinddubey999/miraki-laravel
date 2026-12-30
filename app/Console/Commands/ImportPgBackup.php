<?php

namespace App\Console\Commands;

use App\Models\Address;
use App\Models\Banner;
use App\Models\Category;
use App\Models\ContactEnquiry;
use App\Models\Coupon;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\PromoOffer;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ImportPgBackup extends Command
{
    protected $signature = 'miraki:import-pg-backup {path=D:\\jewellery-ecommerce-nextjs-backup\\meraqi_jewels_backup.sql : Path to PostgreSQL pg_dump SQL file}';
    protected $description = 'Import real data from PostgreSQL meraqi_jewels_backup.sql into MySQL cleanly';

    public function handle(): int
    {
        $path = $this->argument('path');
        if (!is_file($path)) {
            $this->error("Backup file not found: {$path}");
            return self::FAILURE;
        }

        $this->info("Parsing PostgreSQL backup: {$path}");
        $tables = $this->parseCopyBlocks($path);
        $this->info('Found ' . count($tables) . ' table blocks.');

        // Build helper lookups from PG UUIDs
        $customerToUserUuid = [];
        foreach ($tables['Customer'] ?? [] as $c) {
            if (!empty($c['id']) && !empty($c['userId'])) {
                $customerToUserUuid[$c['id']] = $c['userId'];
            }
        }

        $inventoryByProduct = [];
        foreach ($tables['Inventory'] ?? [] as $inv) {
            if (!empty($inv['productId']) && empty($inv['variantId'])) {
                $inventoryByProduct[$inv['productId']] = $inv;
            }
        }

        $specByProduct = [];
        foreach ($tables['JewellerySpecification'] ?? [] as $sp) {
            if (!empty($sp['productId'])) {
                $specByProduct[$sp['productId']] = $sp;
            }
        }

        $shipmentByOrder = [];
        foreach ($tables['Shipment'] ?? [] as $sh) {
            if (!empty($sh['orderId'])) {
                $shipmentByOrder[$sh['orderId']] = $sh;
            }
        }

        $userMap = [];
        $catMap = [];
        $prodMap = [];
        $orderMap = [];
        $summary = [];

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        try {
            // 1. Users (preserve bcrypt hashes!)
            $cnt = 0;
            foreach ($tables['User'] ?? [] as $row) {
                $email = strtolower(trim((string) ($row['email'] ?? '')));
                if ($email === '') continue;
                $role = strtoupper((string) ($row['userType'] ?? 'CUSTOMER')) === 'ADMIN' ? 'ADMIN' : 'CUSTOMER';
                $user = User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => $row['fullName'] ?? 'Customer',
                        'phone' => $row['phone'] ?? null,
                        'password' => !empty($row['passwordHash']) ? $row['passwordHash'] : Hash::make('Miraki@123'),
                        'role' => $role,
                        'is_active' => $this->toBool($row['isActive'] ?? 't'),
                    ]
                );
                $userMap[$row['id']] = $user->id;
                $cnt++;
            }
            $summary[] = ['Users', $cnt];

            // 2. Categories (preserve sortOrder & imageUrl)
            $cnt = 0;
            foreach ($tables['Category'] ?? [] as $row) {
                $slug = trim((string) ($row['slug'] ?? ''));
                if ($slug === '') continue;
                $cat = Category::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $row['name'] ?? $slug,
                        'description' => $row['description'] ?? null,
                        'image_url' => $row['imageUrl'] ?? null,
                        'sort_order' => (int) ($row['sortOrder'] ?? 0),
                        'is_active' => $this->toBool($row['isActive'] ?? 't'),
                        'is_featured' => $this->toBool($row['isFeatured'] ?? 't'),
                    ]
                );
                $catMap[$row['id']] = $cat->id;
                $cnt++;
            }
            $summary[] = ['Categories', $cnt];
            $fallbackCatId = Category::first()?->id;

            // 3. Products (join Inventory + JewellerySpecification + preserve srNo, sortOrder, videoUrl!)
            $cnt = 0;
            foreach ($tables['Product'] ?? [] as $row) {
                $sku = trim((string) ($row['sku'] ?? ''));
                if ($sku === '') continue;
                $inv = $inventoryByProduct[$row['id']] ?? [];
                $spec = $specByProduct[$row['id']] ?? [];
                $tags = $this->parsePgArray($row['tags'] ?? null);
                $catId = $catMap[$row['categoryId'] ?? ''] ?? $fallbackCatId;
                if (!$catId) continue;

                $barcode = trim((string) ($row['barcode'] ?? '')) ?: ('890' . str_pad((string) rand(100000000, 999999999), 9, '0', STR_PAD_LEFT));
                // Avoid duplicate barcode collision across rows
                if (Product::where('barcode', $barcode)->where('sku', '!=', $sku)->exists()) {
                    $barcode = '890' . str_pad((string) rand(100000000, 999999999), 9, '0', STR_PAD_LEFT);
                }

                $slug = trim((string) ($row['slug'] ?? '')) ?: strtolower($sku);
                if (Product::where('slug', $slug)->where('sku', '!=', $sku)->exists()) {
                    $slug = $slug . '-' . strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $sku));
                }

                $prod = Product::updateOrCreate(
                    ['sku' => $sku],
                    [
                        'barcode' => $barcode,
                        'sr_no' => $row['srNo'] ?? null,
                        'sort_order' => (int) ($row['sortOrder'] ?? 0),
                        'name' => $row['name'] ?? $sku,
                        'slug' => $slug,
                        'short_desc' => $row['shortDesc'] ?? null,
                        'description' => $row['description'] ?? null,
                        'video_url' => $row['videoUrl'] ?? null,
                        'category_id' => $catId,
                        'tags' => $tags,
                        'metal_type' => $spec['metalType'] ?? 'GOLD',
                        'purity' => $spec['purity'] ?? 'K18',
                        'mrp' => (float) ($row['mrp'] ?? 0),
                        'selling_price' => (float) ($row['sellingPrice'] ?? 0),
                        'discount_percent' => (float) ($row['discountPercent'] ?? 0),
                        'gst_percent' => (float) ($spec['gstPercent'] ?? 3),
                        'hsn_code' => $spec['hsnCode'] ?? '7113',
                        'stock_qty' => (int) ($inv['stockQty'] ?? 0),
                        'low_stock_threshold' => (int) ($inv['lowStockThreshold'] ?? 3),
                        'is_featured' => $this->toBool($row['isFeatured'] ?? 'f'),
                        'is_best_seller' => $this->toBool($row['isBestSeller'] ?? 'f'),
                        'is_new_arrival' => $this->toBool($row['isNewArrival'] ?? 'f'),
                        'is_trending' => $this->toBool($row['isTrending'] ?? 'f'),
                        'is_active' => $this->toBool($row['isActive'] ?? 't'),
                        'meta_title' => $row['metaTitle'] ?? null,
                        'meta_description' => $row['metaDescription'] ?? null,
                    ]
                );
                $prodMap[$row['id']] = $prod->id;
                $cnt++;
            }
            $summary[] = ['Products', $cnt];

            // 4. Product Images
            $cnt = 0;
            foreach ($tables['ProductImage'] ?? [] as $row) {
                $pid = $prodMap[$row['productId'] ?? ''] ?? null;
                $url = $row['url'] ?? null;
                if (!$pid || !$url) continue;
                ProductImage::updateOrCreate(
                    ['product_id' => $pid, 'url' => $url],
                    [
                        'alt_text' => $row['altText'] ?? null,
                        'is_primary' => $this->toBool($row['isPrimary'] ?? 'f'),
                        'sort_order' => (int) ($row['sortOrder'] ?? 0),
                    ]
                );
                $cnt++;
            }
            $summary[] = ['Product Images', $cnt];

            // 5. Product Variants
            $cnt = 0;
            foreach ($tables['ProductVariant'] ?? [] as $row) {
                $pid = $prodMap[$row['productId'] ?? ''] ?? null;
                if (!$pid) continue;
                ProductVariant::updateOrCreate(
                    ['product_id' => $pid, 'label' => $row['label'] ?? 'Standard'],
                    [
                        'sku' => $row['sku'] ?? null,
                        'barcode' => $row['barcode'] ?? null,
                        'size' => $row['size'] ?? null,
                        'finish' => $row['finish'] ?? null,
                        'price_delta' => (float) ($row['priceDelta'] ?? 0),
                        'is_active' => $this->toBool($row['isActive'] ?? 't'),
                    ]
                );
                $cnt++;
            }
            $summary[] = ['Product Variants', $cnt];

            // 6. Banners
            $cnt = 0;
            foreach ($tables['Banner'] ?? [] as $row) {
                $url = $row['imageUrl'] ?? null;
                if (!$url) continue;
                Banner::updateOrCreate(
                    ['title' => $row['title'] ?? 'Banner', 'image_url' => $url],
                    [
                        'badge_text' => $row['badgeText'] ?? null,
                        'subtitle' => $row['subtitle'] ?? null,
                        'cta_label' => $row['ctaLabel'] ?? 'Shop Now',
                        'cta_href' => $row['ctaHref'] ?? '/shop',
                        'placement' => $row['placement'] ?? 'HERO',
                        'sort_order' => (int) ($row['sortOrder'] ?? 0),
                        'is_active' => $this->toBool($row['isActive'] ?? 't'),
                    ]
                );
                $cnt++;
            }
            $summary[] = ['Banners', $cnt];

            // 7. Addresses
            $cnt = 0;
            foreach ($tables['Address'] ?? [] as $row) {
                $userUuid = $customerToUserUuid[$row['customerId'] ?? ''] ?? null;
                $uid = $userUuid ? ($userMap[$userUuid] ?? null) : null;
                if (!$uid) continue;
                Address::updateOrCreate(
                    ['user_id' => $uid, 'line1' => $row['line1'] ?? '', 'pincode' => $row['pincode'] ?? ''],
                    [
                        'label' => $row['label'] ?? 'Home',
                        'full_name' => $row['fullName'] ?? 'Customer',
                        'phone' => $row['phone'] ?? '',
                        'line2' => $row['line2'] ?? null,
                        'landmark' => $row['landmark'] ?? null,
                        'city' => $row['city'] ?? '',
                        'state' => $row['state'] ?? 'Maharashtra',
                        'state_code' => $row['stateCode'] ?? '27',
                        'country' => $row['country'] ?? 'India',
                        'is_default' => $this->toBool($row['isDefault'] ?? 'f'),
                    ]
                );
                $cnt++;
            }
            $summary[] = ['Addresses', $cnt];

            // 8. Coupons
            $cnt = 0;
            foreach ($tables['Coupon'] ?? [] as $row) {
                $code = strtoupper(trim((string) ($row['code'] ?? '')));
                if ($code === '') continue;
                Coupon::updateOrCreate(
                    ['code' => $code],
                    [
                        'description' => $row['description'] ?? null,
                        'discount_type' => $row['discountType'] ?? 'PERCENTAGE',
                        'discount_value' => (float) ($row['discountValue'] ?? 10),
                        'min_order_value' => (float) ($row['minOrderValue'] ?? 0),
                        'max_discount_amt' => isset($row['maxDiscountAmt']) ? (float) $row['maxDiscountAmt'] : null,
                        'usage_limit' => isset($row['usageLimit']) ? (int) $row['usageLimit'] : null,
                        'used_count' => (int) ($row['usedCount'] ?? 0),
                        'valid_until' => $this->toDate($row['validUntil'] ?? null),
                        'is_active' => $this->toBool($row['isActive'] ?? 't'),
                    ]
                );
                $cnt++;
            }
            $summary[] = ['Coupons', $cnt];

            // 9. Promotion Offers (B1GX)
            $cnt = 0;
            foreach ($tables['PromotionOffer'] ?? [] as $row) {
                PromoOffer::updateOrCreate(
                    ['title' => $row['name'] ?? 'Offer', 'badge_label' => $row['badgeLabel'] ?? 'OFFER'],
                    [
                        'buy_qty' => (int) ($row['buyQty'] ?? 1),
                        'get_qty' => (int) ($row['freeQty'] ?? 1),
                        'target_category_slug' => $row['targetCategorySlug'] ?? null,
                        'is_active' => $this->toBool($row['isActive'] ?? 't'),
                    ]
                );
                $cnt++;
            }
            $summary[] = ['Promo Offers', $cnt];

            // 10. Orders (join Shipment)
            $cnt = 0;
            foreach ($tables['Order'] ?? [] as $row) {
                $ordNo = trim((string) ($row['orderNumber'] ?? ''));
                if ($ordNo === '') continue;
                $userUuid = $customerToUserUuid[$row['customerId'] ?? ''] ?? null;
                $uid = $userUuid ? ($userMap[$userUuid] ?? null) : null;
                $sh = $shipmentByOrder[$row['id']] ?? [];
                $shipAddr = !empty($row['shippingAddress']) ? json_decode($row['shippingAddress'], true) : null;

                $order = Order::updateOrCreate(
                    ['order_number' => $ordNo],
                    [
                        'invoice_number' => $row['invoiceNumber'] ?? ('INV-' . $ordNo),
                        'channel' => $row['channel'] ?? 'ONLINE',
                        'user_id' => $uid,
                        'customer_name' => $row['customerName'] ?? 'Customer',
                        'customer_phone' => $row['customerPhone'] ?? '',
                        'customer_email' => $row['customerEmail'] ?? null,
                        'customer_gstin' => $row['customerGstin'] ?? null,
                        'shipping_address' => is_array($shipAddr) ? $shipAddr : null,
                        'status' => $row['status'] ?? 'PENDING',
                        'payment_status' => $row['paymentStatus'] ?? 'PENDING',
                        'payment_method' => $row['paymentMethod'] ?? 'COD',
                        'subtotal' => (float) ($row['subtotal'] ?? 0),
                        'discount_amount' => (float) ($row['discountAmount'] ?? 0),
                        'coupon_code' => $row['couponCode'] ?? null,
                        'taxable_amount' => (float) ($row['taxableAmount'] ?? 0),
                        'cgst_amount' => (float) ($row['cgstAmount'] ?? 0),
                        'sgst_amount' => (float) ($row['sgstAmount'] ?? 0),
                        'igst_amount' => (float) ($row['igstAmount'] ?? 0),
                        'total_tax_amount' => (float) ($row['totalTaxAmount'] ?? 0),
                        'shipping_amount' => (float) ($row['shippingAmount'] ?? 0),
                        'round_off' => (float) ($row['roundOff'] ?? 0),
                        'grand_total' => (float) ($row['grandTotal'] ?? 0),
                        'courier_name' => $sh['courierName'] ?? null,
                        'tracking_number' => $sh['trackingNumber'] ?? null,
                        'tracking_url' => $sh['trackingUrl'] ?? null,
                        'estimated_delivery' => $this->toDate($sh['estimatedDelivery'] ?? null),
                        'shipped_at' => $this->toDate($sh['shippedAt'] ?? null),
                        'delivered_at' => $this->toDate($sh['deliveredAt'] ?? null),
                        'notes' => $row['notes'] ?? null,
                        'created_at' => $this->toDate($row['createdAt'] ?? null) ?? now(),
                    ]
                );
                $orderMap[$row['id']] = $order->id;
                $cnt++;
            }
            $summary[] = ['Orders', $cnt];

            // 11. Order Items
            $cnt = 0;
            foreach ($tables['OrderItem'] ?? [] as $row) {
                $oid = $orderMap[$row['orderId'] ?? ''] ?? null;
                if (!$oid) continue;
                $pid = $prodMap[$row['productId'] ?? ''] ?? null;
                OrderItem::updateOrCreate(
                    ['order_id' => $oid, 'product_name' => $row['productName'] ?? 'Item', 'sku' => $row['sku'] ?? null],
                    [
                        'product_id' => $pid,
                        'quantity' => (int) ($row['quantity'] ?? 1),
                        'unit_price' => (float) ($row['unitPrice'] ?? 0),
                        'discount_amount' => (float) ($row['discountAmount'] ?? 0),
                        'taxable_value' => (float) ($row['taxableValue'] ?? 0),
                        'gst_percent' => (float) ($row['gstPercent'] ?? 3),
                        'cgst_amount' => (float) ($row['cgstAmount'] ?? 0),
                        'sgst_amount' => (float) ($row['sgstAmount'] ?? 0),
                        'igst_amount' => (float) ($row['igstAmount'] ?? 0),
                        'line_total' => (float) ($row['lineTotal'] ?? 0),
                        'image_url' => $row['imageUrl'] ?? null,
                    ]
                );
                $cnt++;
            }
            $summary[] = ['Order Items', $cnt];

            // 12. Order Status History
            $cnt = 0;
            foreach ($tables['OrderStatusHistory'] ?? [] as $row) {
                $oid = $orderMap[$row['orderId'] ?? ''] ?? null;
                if (!$oid) continue;
                OrderStatusHistory::updateOrCreate(
                    ['order_id' => $oid, 'status' => $row['status'] ?? 'PENDING', 'note' => $row['note'] ?? null],
                    ['created_at' => $this->toDate($row['createdAt'] ?? null) ?? now()]
                );
                $cnt++;
            }
            $summary[] = ['Order Histories', $cnt];

            // 13. Reviews
            $cnt = 0;
            foreach ($tables['Review'] ?? [] as $row) {
                $pid = $prodMap[$row['productId'] ?? ''] ?? null;
                if (!$pid) continue;
                $userUuid = $customerToUserUuid[$row['customerId'] ?? ''] ?? null;
                $uid = $userUuid ? ($userMap[$userUuid] ?? null) : null;
                Review::updateOrCreate(
                    ['product_id' => $pid, 'author_name' => $row['authorName'] ?? 'Customer', 'comment' => $row['comment'] ?? ''],
                    [
                        'user_id' => $uid,
                        'rating' => max(1, min(5, (int) ($row['rating'] ?? 5))),
                        'title' => $row['title'] ?? null,
                        'is_verified' => $this->toBool($row['isVerified'] ?? 't'),
                        'is_approved' => $this->toBool($row['isApproved'] ?? 't'),
                        'admin_added' => $this->toBool($row['adminAdded'] ?? 'f'),
                    ]
                );
                $cnt++;
            }
            $summary[] = ['Reviews', $cnt];

            // 14. Return / Exchange Requests
            $cnt = 0;
            foreach ($tables['ReturnExchangeRequest'] ?? [] as $row) {
                $reqNo = trim((string) ($row['requestNumber'] ?? ''));
                if ($reqNo === '') continue;
                ReturnRequest::updateOrCreate(
                    ['request_number' => $reqNo],
                    [
                        'order_id' => $orderMap[$row['orderId'] ?? ''] ?? null,
                        'order_number' => $row['orderNumber'] ?? '',
                        'product_name' => $row['productName'] ?? '',
                        'sku' => $row['sku'] ?? null,
                        'customer_name' => $row['customerName'] ?? '',
                        'customer_phone' => $row['customerPhone'] ?? '',
                        'customer_email' => $row['customerEmail'] ?? null,
                        'type' => $row['type'] ?? 'EXCHANGE',
                        'reason' => $row['reason'] ?? '',
                        'status' => $row['status'] ?? 'REQUESTED',
                        'admin_note' => $row['adminNote'] ?? null,
                    ]
                );
                $cnt++;
            }
            $summary[] = ['Return Requests', $cnt];

            // 15. Contact Enquiries
            $cnt = 0;
            foreach ($tables['ContactEnquiry'] ?? [] as $row) {
                ContactEnquiry::updateOrCreate(
                    ['email' => $row['email'] ?? '', 'message' => $row['message'] ?? ''],
                    [
                        'name' => $row['name'] ?? 'Customer',
                        'phone' => $row['phone'] ?? null,
                        'subject' => $row['subject'] ?? 'Website Enquiry',
                        'status' => $row['status'] ?? 'READ',
                    ]
                );
                $cnt++;
            }
            $summary[] = ['Contact Enquiries', $cnt];

            // 16. Newsletter Subscribers
            $cnt = 0;
            foreach ($tables['NewsletterSubscriber'] ?? [] as $row) {
                $email = strtolower(trim((string) ($row['email'] ?? '')));
                if ($email === '') continue;
                NewsletterSubscriber::updateOrCreate(['email' => $email], ['is_active' => $this->toBool($row['isActive'] ?? 't')]);
                $cnt++;
            }
            $summary[] = ['Newsletter Subscribers', $cnt];

            // 17. Site Settings
            $cnt = 0;
            foreach ($tables['SiteSetting'] ?? [] as $row) {
                $key = trim((string) ($row['key'] ?? ''));
                if ($key === '') continue;
                $val = isset($row['value']) ? json_decode($row['value'], true) : null;
                SiteSetting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $val, 'group' => $row['group'] ?? 'GENERAL']
                );
                $cnt++;
            }
            $summary[] = ['Site Settings', $cnt];

        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        $this->table(['Table Imported', 'Rows'], $summary);
        $this->info('PostgreSQL backup import COMPLETE! 🎉');
        return self::SUCCESS;
    }

    private function parseCopyBlocks(string $path): array
    {
        $tables = [];
        $fh = fopen($path, 'r');
        if (!$fh) return [];

        $currentTable = null;
        $columns = [];

        while (($line = fgets($fh)) !== false) {
            $trimmed = rtrim($line, "\r\n");

            if ($currentTable === null) {
                if (preg_match('/^COPY public\."?([^"\s]+)"?\s*\(([^)]+)\)\s*FROM stdin;/', $trimmed, $m)) {
                    $currentTable = $m[1];
                    $columns = array_map(fn ($c) => trim($c, " \""), explode(',', $m[2]));
                    $tables[$currentTable] = [];
                }
                continue;
            }

            if ($trimmed === '\\.') {
                $currentTable = null;
                $columns = [];
                continue;
            }

            $parts = explode("\t", $trimmed);
            $assoc = [];
            foreach ($columns as $idx => $col) {
                $val = $parts[$idx] ?? null;
                $assoc[$col] = ($val === '\\N' || $val === null) ? null : $this->unescapePg($val);
            }
            $tables[$currentTable][] = $assoc;
        }

        fclose($fh);
        return $tables;
    }

    private function unescapePg(string $val): string
    {
        return str_replace(['\\n', '\\r', '\\t', '\\\\'], ["\n", "\r", "\t", '\\'], $val);
    }

    private function toBool(?string $v): bool
    {
        return in_array(strtolower((string) $v), ['t', 'true', '1', 'yes'], true);
    }

    private function parsePgArray(?string $v): array
    {
        if (!$v || $v === '{}') return [];
        $inner = trim($v, '{}');
        if ($inner === '') return [];
        return array_values(array_filter(array_map(fn ($s) => trim($s, " \""), str_getcsv($inner, ',', '"', '\\'))));
    }

    private function toDate(?string $v): ?Carbon
    {
        if (!$v) return null;
        try { return Carbon::parse($v); } catch (\Throwable) { return null; }
    }
}
