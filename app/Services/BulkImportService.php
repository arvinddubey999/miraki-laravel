<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\StockTransaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class BulkImportService
{
    public function __construct(private readonly MediaService $media) {}

    public function generateTemplate(): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Products Import');

        $headers = [
            'name', 'sku', 'category', 'metalType', 'purity', 'Sr. No.',
            'fixedSellingPrice', 'fixedMrp', 'gstPercent', 'stockQty',
            'isBestSeller', 'isNewArrival', 'tags', 'imageUrls', 'videoUrl', 'shortDesc',
        ];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:P1')->getFont()->setBold(true);
        $sheet->getStyle('A1:P1')->getFont()->getColor()->setARGB('FFE0CEA8');
        $sheet->getStyle('A1:P1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF1C1D21');

        $sheet->fromArray([
            'Anti-Tarnish Gold Plated Shell Design Ring', 'MJ-SS-RG-5001', 'Rings',
            'Anti-Tarnish Stainless Steel', 'K18', '43', 299, 499, 3, 10,
            'false', 'false', 'Anti-Tarnish, Skin Safe, Waterproof', '', '',
            'Waterproof sculptural ribbed shell ring with 18K gold-tone finish.',
        ], null, 'A2');

        $tmp = tempnam(sys_get_temp_dir(), 'miraki_tpl_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmp);
        return $tmp;
    }

    public function importExcel(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);
        if (count($rows) < 2) {
            return ['created' => 0, 'updated' => 0, 'errorCount' => 0, 'errors' => []];
        }

        $headers = array_map(fn ($h) => trim((string) $h), $rows[0]);
        $created = 0;
        $updated = 0;
        $errors = [];

        for ($i = 1; $i < count($rows); $i++) {
            $raw = $rows[$i];
            $data = [];
            $hasData = false;
            foreach ($headers as $col => $h) {
                if ($h === '') continue;
                $val = $raw[$col] ?? null;
                if ($val !== null && trim((string) $val) !== '') {
                    $hasData = true;
                    $data[$h] = trim((string) $val);
                }
            }
            if (!$hasData) continue;

            try {
                $name = $data['name'] ?? '';
                if ($name === '') throw new \RuntimeException('Missing product name');

                $catName = $data['category'] ?? 'Rings';
                $catSlug = Str::slug($catName);
                $category = Category::firstOrCreate(
                    ['slug' => $catSlug],
                    ['name' => $catName, 'is_active' => true, 'is_featured' => true, 'sort_order' => Category::max('sort_order') + 1]
                );

                $sellingPrice = (float) ($data['fixedSellingPrice'] ?? $data['sellingPrice'] ?? 0);
                $mrp = (float) ($data['fixedMrp'] ?? $data['mrp'] ?? $sellingPrice);
                if ($mrp <= 0) $mrp = $sellingPrice;
                $discount = ($mrp > $sellingPrice && $mrp > 0) ? round((($mrp - $sellingPrice) / $mrp) * 100, 2) : 0;

                $srNo = $data['Sr. No.'] ?? $data['Sr No'] ?? $data['srNo'] ?? $data['sr_no'] ?? null;
                $srNo = ($srNo !== null && $srNo !== '') ? (string) $srNo : null;

                $tags = isset($data['tags'])
                    ? array_values(array_filter(array_map('trim', preg_split('/[,;|]/', $data['tags']))))
                    : [];

                $isBestSeller = in_array(strtolower($data['isBestSeller'] ?? ''), ['true', 'yes', '1'], true);
                $isNewArrival = in_array(strtolower($data['isNewArrival'] ?? ''), ['true', 'yes', '1'], true);
                $hasExplicitActive = isset($data['isActive']);
                $isActive = $hasExplicitActive
                    ? in_array(strtolower($data['isActive']), ['true', 'yes', '1'], true)
                    : ($sellingPrice > 0);

                $sku = $data['sku'] ?? ('MJ-' . strtoupper(substr($catSlug, 0, 2)) . '-' . rand(1000, 9999));
                $existing = Product::where('sku', $sku)->first();
                $stockQty = max(0, (int) ($data['stockQty'] ?? 0));

                $payload = [
                    'name' => $name,
                    'category_id' => $category->id,
                    'material_text' => $data['metalType'] ?? null,
                    'purity' => $data['purity'] ?? 'K18',
                    'mrp' => $mrp,
                    'selling_price' => $sellingPrice,
                    'discount_percent' => $discount,
                    'gst_percent' => (float) ($data['gstPercent'] ?? 3),
                    'short_desc' => $data['shortDesc'] ?? $name,
                    'description' => $data['shortDesc'] ?? $name,
                    'is_best_seller' => $isBestSeller,
                    'is_new_arrival' => $isNewArrival,
                ];
                if ($srNo !== null) $payload['sr_no'] = $srNo;
                if (!empty($data['videoUrl'])) $payload['video_url'] = $data['videoUrl'];
                if (!empty($tags)) $payload['tags'] = $tags;

                if ($existing) {
                    if ($hasExplicitActive) $payload['is_active'] = $isActive;
                    $existing->update($payload);
                    $updated++;
                } else {
                    $baseSlug = Str::slug($name);
                    $slug = Product::where('slug', $baseSlug)->exists() ? $baseSlug . '-' . rand(100, 999) : $baseSlug;
                    $prod = Product::create(array_merge($payload, [
                        'sku' => $sku,
                        'barcode' => '890' . str_pad((string) rand(100000000, 999999999), 9, '0', STR_PAD_LEFT),
                        'slug' => $slug,
                        'sr_no' => $srNo,
                        'stock_qty' => $stockQty,
                        'sort_order' => (int) Product::max('sort_order') + 1,
                        'is_active' => $isActive,
                    ]));
                    if ($stockQty > 0) {
                        StockTransaction::create([
                            'product_id' => $prod->id,
                            'type' => 'STOCK_IN',
                            'quantity_delta' => $stockQty,
                            'balance_before' => 0,
                            'balance_after' => $stockQty,
                            'reference_type' => 'EXCEL_IMPORT',
                            'note' => 'Imported from Excel row ' . ($i + 1),
                        ]);
                    }
                    $created++;
                }
            } catch (\Throwable $e) {
                $errors[] = ['row' => $i + 1, 'reason' => $e->getMessage()];
            }
        }

        return ['created' => $created, 'updated' => $updated, 'errorCount' => count($errors), 'errors' => $errors];
    }

    /**
     * Exact same multi-image matching: MJ-SS-RG-5002.jpg, -1.jpg, -2.jpg, -3.jpg, _2.jpg, (2).jpg + .mp4/.webm videos!
     */
    public function bulkUploadImages(array $files): array
    {
        usort($files, fn (UploadedFile $a, UploadedFile $b) => strnatcasecmp($a->getClientOriginalName(), $b->getClientOriginalName()));

        $matched = [];
        $unmatched = [];

        foreach ($files as $file) {
            $originalName = trim($file->getClientOriginalName());
            $base = trim(preg_replace('/\.[^.]+$/', '', $originalName));
            $cleanCopy = trim(preg_replace('/\s*\(\d+\)\s*$/', '', $base));

            $candidates = array_values(array_unique(array_filter([
                $base,
                $cleanCopy,
                trim(preg_split('/[_ ]/', $cleanCopy)[0] ?? ''),
                trim(preg_replace('/[-_]\d{1,2}$/', '', $cleanCopy)),
            ])));

            $product = null;
            foreach ($candidates as $sku) {
                $found = Product::whereRaw('LOWER(sku) = ?', [strtolower($sku)])
                    ->orWhere('barcode', $sku)
                    ->first();
                if ($found) {
                    $product = $found;
                    break;
                }
            }

            if (!$product) {
                $unmatched[] = $originalName;
                continue;
            }

            $isVideo = (bool) preg_match('/\.(mp4|webm|mov|m4v)$/i', $originalName);
            if ($isVideo) {
                $url = $this->media->upload($file, 'videos');
                $product->update(['video_url' => $url]);
                $matched[] = ['file' => $originalName, 'sku' => $product->sku, 'url' => $url, 'type' => 'VIDEO'];
                continue;
            }

            $url = $this->media->upload($file, 'products');

            // Detect slot index from suffix: SKU.jpg -> 0, SKU-1.jpg -> 0, SKU-2.jpg -> 1, SKU_3.jpg -> 2, SKU (2).jpg -> 1
            $slotOrder = null;
            if (preg_match('/[-_](\d{1,2})$/', $cleanCopy, $sm)) {
                $slotOrder = max(0, ((int) $sm[1]) - 1);
            } elseif (preg_match('/\s*\((\d{1,2})\)\s*$/', $base, $cm)) {
                $slotOrder = max(0, ((int) $cm[1]) - 1);
            } elseif (strtolower($base) === strtolower($product->sku)) {
                $slotOrder = 0;
            }

            // Upsert: match by exact filename tag (alt_text) OR same slot index on same product!
            $existingImg = ProductImage::where('product_id', $product->id)
                ->where(function ($q) use ($base, $slotOrder) {
                    $q->whereRaw('LOWER(alt_text) = ?', [strtolower($base)]);
                    if ($slotOrder !== null) {
                        $q->orWhere('sort_order', $slotOrder);
                    }
                })
                ->first();

            if ($existingImg) {
                $oldUrl = $existingImg->url;
                $existingImg->update([
                    'url' => $url,
                    'alt_text' => $base,
                    'is_primary' => ($slotOrder === 0) || $existingImg->is_primary,
                ]);
                if ($oldUrl && $oldUrl !== $url) {
                    $this->media->cleanupOrphanedUrls([$oldUrl]);
                }
                $matched[] = ['file' => $originalName, 'sku' => $product->sku, 'url' => $url, 'type' => 'UPDATED'];
            } else {
                $count = $product->images()->count();
                $order = $slotOrder ?? $count;
                ProductImage::create([
                    'product_id' => $product->id,
                    'url' => $url,
                    'alt_text' => $base,
                    'is_primary' => ($count === 0 || $order === 0),
                    'sort_order' => $order,
                ]);
                $matched[] = ['file' => $originalName, 'sku' => $product->sku, 'url' => $url, 'type' => 'IMAGE'];
            }
        }

        return ['uploadedCount' => count($matched), 'matched' => $matched, 'unmatched' => $unmatched];
    }
}
