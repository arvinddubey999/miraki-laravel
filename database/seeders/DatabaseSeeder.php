<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin & Demo Customer
        User::updateOrCreate(
            ['email' => 'admin@mirakijewels.com'],
            [
                'name' => 'MIRAKI Admin',
                'phone' => '+918169426418',
                'password' => Hash::make('Admin@123'),
                'role' => 'ADMIN',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'arvinddubey999@gmail.com'],
            [
                'name' => 'Arvind Dubey',
                'phone' => '+918469233795',
                'password' => Hash::make('Customer@123'),
                'role' => 'CUSTOMER',
                'is_active' => true,
            ]
        );

        // Categories (exact storefront order matching header menu & Shop by Category!)
        $categories = [
            ['name' => 'Necklaces', 'slug' => 'necklaces', 'image_url' => '/images/categories/necklaces.jpg', 'sort_order' => 1, 'is_featured' => true],
            ['name' => 'Earrings', 'slug' => 'earrings', 'image_url' => '/images/categories/earrings.jpg', 'sort_order' => 2, 'is_featured' => true],
            ['name' => 'Mangalsutra', 'slug' => 'mangalsutra', 'image_url' => '/images/product-classic-mangalsutra.jpg', 'sort_order' => 3, 'is_featured' => true],
            ['name' => 'Bangles & Bracelets', 'slug' => 'bangles-bracelets', 'image_url' => '/images/categories/bangles.jpg', 'sort_order' => 4, 'is_featured' => true],
            ['name' => 'Rings', 'slug' => 'rings', 'image_url' => '/images/categories/rings.jpg', 'sort_order' => 5, 'is_featured' => true],
        ];
        foreach ($categories as $c) {
            Category::updateOrCreate(['slug' => $c['slug']], array_merge($c, ['is_active' => true]));
        }

        // Hero Slider Banners
        $banners = [
            [
                'badge_text' => 'ANTI-TARNISH NECKLACE EDIT',
                'title' => 'Layered Shine, Everyday Grace',
                'subtitle' => 'Waterproof, skin-safe 18K gold-tone necklaces designed to stay radiant from desk to dinner.',
                'image_url' => '/images/banners/banner-necklaces.jpg',
                'cta_label' => 'Shop Necklaces',
                'cta_href' => '/shop/necklaces',
                'sort_order' => 1,
            ],
            [
                'badge_text' => 'STATEMENT & DAILY WEAR',
                'title' => 'Sculptural Gold-Tone Earrings',
                'subtitle' => 'Featherlight hoops, ribbed huggies, and statement drops with a long-lasting anti-tarnish finish.',
                'image_url' => '/images/banners/banner-earrings.jpg',
                'cta_label' => 'Shop Earrings',
                'cta_href' => '/shop/earrings',
                'sort_order' => 2,
            ],
            [
                'badge_text' => 'MODERN MANGALSUTRA EDIT',
                'title' => 'Sacred Craft, Everyday Comfort',
                'subtitle' => 'Lightweight, anti-tarnish black-bead mangalsutras crafted for modern traditions and daily wear.',
                'image_url' => '/images/banners/banner-mangalsutra.jpg',
                'cta_label' => 'Shop Mangalsutra',
                'cta_href' => '/shop/mangalsutra',
                'sort_order' => 3,
            ],
            [
                'badge_text' => 'STACKABLE ELEGANCE',
                'title' => 'Bangles & Cuff Bracelets',
                'subtitle' => 'Sleek anti-tarnish cuffs and minimalist bangles crafted for effortless everyday stacking.',
                'image_url' => '/images/banners/banner-bangles.jpg',
                'cta_label' => 'Shop Bangles & Bracelets',
                'cta_href' => '/shop/bangles-bracelets',
                'sort_order' => 4,
            ],
            [
                'badge_text' => 'WATERPROOF STATEMENT RINGS',
                'title' => 'Bold Rings, Lasting Polish',
                'subtitle' => 'Skin-safe, adjustable and sculptural anti-tarnish statement rings made to shine every single day.',
                'image_url' => '/images/banners/banner-rings.jpg',
                'cta_label' => 'Shop Rings',
                'cta_href' => '/shop/rings',
                'sort_order' => 5,
            ],
        ];
        if (Banner::count() === 0) {
            foreach ($banners as $b) {
                Banner::create(array_merge($b, ['placement' => 'HERO', 'is_active' => true]));
            }
        }

        // Default Settings (online-only: Address & GSTIN hidden by default!)
        SiteSetting::setValue('store_profile', [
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
        ], 'BRANDING');

        SiteSetting::setValue('social_links', [
            'instagram' => 'https://www.instagram.com/miraqijewels/',
            'facebook' => '',
            'twitter' => '',
            'pinterest' => '',
            'youtube' => '',
            'whatsapp' => '918169426418',
        ], 'BRANDING');

        SiteSetting::setValue('payment_gateways', [
            'razorpay_enabled' => true,
            'cashfree_enabled' => true,
            'cod_enabled' => true,
        ], 'PAYMENT');

        SiteSetting::setValue('announcements', [
            'FREE Pan-India Delivery on All Orders',
            'Get Extra Rs. 75 OFF on Prepaid Orders | COD Available',
            'Anti-Tarnish • Waterproof • Skin Safe Everyday Jewellery',
        ], 'BRANDING');

        // Sample Coupons
        Coupon::updateOrCreate(
            ['code' => 'MIRAKI10'],
            [
                'description' => '10% off on orders above Rs. 999',
                'discount_type' => 'PERCENTAGE',
                'discount_value' => 10,
                'min_order_value' => 999,
                'is_active' => true,
            ]
        );
        Coupon::updateOrCreate(
            ['code' => 'WELCOME75'],
            [
                'description' => 'Flat Rs. 75 off on your first order',
                'discount_type' => 'FIXED_AMOUNT',
                'discount_value' => 75,
                'min_order_value' => 399,
                'is_active' => true,
            ]
        );

        // Seed 1 sample mangalsutra only if DB has zero products
        if (Product::count() === 0) {
            $mgs = Category::where('slug', 'mangalsutra')->first();
            if ($mgs) {
                $p = Product::create([
                    'sku' => 'MJ-MGS-1001',
                    'barcode' => '8901001000017',
                    'sr_no' => '150',
                    'sort_order' => 1,
                    'name' => 'Padma Floral Filigree Double-Chain Mangalsutra',
                    'slug' => 'padma-floral-filigree-double-chain-mangalsutra',
                    'short_desc' => 'Lightweight anti-tarnish black-bead mangalsutra with 18K gold-tone finish.',
                    'description' => 'Everyday-to-festive signature mangalsutra crafted with waterproof, skin-safe anti-tarnish plating.',
                    'category_id' => $mgs->id,
                    'tags' => ['Anti-Tarnish', 'Skin Safe', '18K Gold Tone'],
                    'material_text' => 'Anti-tarnish stainless steel, 18K gold plated',
                    'metal_type' => 'GOLD',
                    'purity' => 'K18',
                    'mrp' => 899,
                    'selling_price' => 499,
                    'discount_percent' => 44.49,
                    'gst_percent' => 3,
                    'stock_qty' => 15,
                    'is_featured' => true,
                    'is_best_seller' => true,
                    'is_new_arrival' => true,
                    'is_active' => true,
                ]);
                ProductImage::create([
                    'product_id' => $p->id,
                    'url' => '/images/product-classic-mangalsutra.jpg',
                    'alt_text' => $p->name,
                    'is_primary' => true,
                    'sort_order' => 0,
                ]);
            }
        }
    }
}
