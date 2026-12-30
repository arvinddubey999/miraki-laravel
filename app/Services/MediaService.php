<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class MediaService
{
    public function upload(UploadedFile $file, string $folder = 'products'): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = time() . '-' . Str::random(8) . '.' . $ext;
        $dir = public_path('uploads/' . $folder);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $file->move($dir, $filename);
        return '/uploads/' . $folder . '/' . $filename;
    }

    /**
     * Deletes local uploaded files ONLY inside public/uploads/ when no other record references them.
     */
    public function cleanupOrphanedUrls(array $urls): int
    {
        $unique = array_unique(array_filter(array_map(fn ($u) => trim((string) $u), $urls)));
        $deleted = 0;
        $uploadsRoot = realpath(public_path('uploads'));
        if (!$uploadsRoot) {
            return 0;
        }

        foreach ($unique as $url) {
            if (!str_contains($url, '/uploads/')) {
                continue;
            }
            $stillUsed = ProductImage::where('url', $url)->exists()
                || Product::where('video_url', $url)->exists()
                || Category::where('image_url', $url)->exists()
                || Banner::where('image_url', $url)->exists();
            if ($stillUsed) {
                continue;
            }

            $pos = strpos($url, '/uploads/');
            $rel = ltrim(urldecode(explode('?', substr($url, $pos + 9))[0]), '/\\');
            $target = realpath($uploadsRoot . DIRECTORY_SEPARATOR . $rel);
            if ($target && str_starts_with($target, $uploadsRoot . DIRECTORY_SEPARATOR) && is_file($target)) {
                @unlink($target);
                $deleted++;
            }
        }

        return $deleted;
    }
}
