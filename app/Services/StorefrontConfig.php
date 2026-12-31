<?php

namespace App\Services;

use App\Models\PromoOffer;
use App\Models\SiteSetting;

class StorefrontConfig
{
    public static function labels(): array
    {
        $defaults = [
            'showBestseller' => false,
            'bestsellerText' => '',
            'showDiscount' => false,
            'discountText' => '',
            'showMetalPill' => false,
            'metalPillText' => '',
            'showRatingsOnlyIfReviewed' => true,
            'priceFormat' => 'rs_dec',
            'leftBadge' => [
                'enabled' => false,
                'text' => 'ANTI TARNISH',
                'bg' => '#DC2626',
                'color' => '#FFFFFF',
            ],
            'rightBadge' => [
                'enabled' => false,
                'text' => 'FREE GIFT ON PREPAID',
                'bg' => '#16A34A',
                'color' => '#FFFFFF',
            ],
        ];

        $saved = SiteSetting::getValue('storefront_labels', []);
        if (!is_array($saved)) {
            return $defaults;
        }

        return array_replace_recursive($defaults, $saved);
    }

    public static function categoryDefaults(): array
    {
        return [
            'showBanner' => true,
            'slides' => [],
            'ticker' => [
                'enabled' => false,
                'text' => '',
                'texts' => [],
                'onlyWithB1gx' => false,
                'bg' => '#E0CEA8',
                'color' => '#1C1D21',
            ],
            'timer' => [
                'enabled' => false,
                'title' => 'SALE ENDS IN',
                'subtitle' => 'Exclusive deals — grab yours before the timer runs out',
                'style' => 'dark_gold',
                'hours' => 12,
            ],
            'showPrepaidBonusOnPdp' => false,
            'leftBadge' => [
                'enabled' => false,
                'text' => '',
                'bg' => '#DC2626',
                'color' => '#FFFFFF',
            ],
            'rightBadge' => [
                'enabled' => false,
                'text' => '',
                'bg' => '#16A34A',
                'color' => '#FFFFFF',
            ],
        ];
    }

    public static function categoryConfigs(): array
    {
        $saved = SiteSetting::getValue('category_storefront_configs', []);
        return is_array($saved) ? $saved : [];
    }

    public static function forCategory(?string $slug): array
    {
        $defaults = self::categoryDefaults();
        if (!$slug) {
            return $defaults;
        }
        $all = self::categoryConfigs();
        $cat = $all[$slug] ?? [];
        if (!is_array($cat)) {
            return $defaults;
        }
        $merged = array_replace_recursive($defaults, $cat);
        // Ensure slides and ticker texts arrays are not recursively corrupted
        $merged['slides'] = isset($cat['slides']) && is_array($cat['slides']) ? array_values($cat['slides']) : [];
        $rawTexts = $cat['ticker']['texts'] ?? [];
        if (is_array($rawTexts) && count(array_filter(array_map('trim', $rawTexts))) > 0) {
            $merged['ticker']['texts'] = array_values(array_filter(array_map('trim', $rawTexts)));
        } elseif (!empty($merged['ticker']['text'])) {
            $merged['ticker']['texts'] = [trim((string) $merged['ticker']['text'])];
        } else {
            $merged['ticker']['texts'] = [];
        }
        return $merged;
    }

    public static function prepaidGift(): array
    {
        $defaults = [
            'active' => true,
            'bannerText' => 'GET FREE GIFT WORTH ₹199 ON PREPAID ORDERS',
            'giftName' => 'Free Jewellery Organiser',
            'giftWorth' => 199,
            'extraDiscount' => 75,
            'minOrderValue' => 0,
        ];

        $saved = SiteSetting::getValue('prepaid_free_gift', []);
        return is_array($saved) ? array_replace($defaults, $saved) : $defaults;
    }

    public static function paymentOffers(): array
    {
        $saved = SiteSetting::getValue('checkout_payment_offers', null);
        if (is_array($saved)) {
            return $saved;
        }

        return [
            [
                'enabled' => true,
                'name' => 'Google Pay',
                'shortLabel' => 'GPay',
                'color' => '#3B82F6',
                'headline' => 'Upto ₹200 cashback on using Google Pay',
                'validity' => 'Valid On Payments Of ₹199 Or More',
                'description' => 'Auto-applied on eligible prepaid orders paid via Google Pay UPI.',
            ],
            [
                'enabled' => true,
                'name' => 'Navi UPI',
                'shortLabel' => 'Navi',
                'color' => '#7C3AED',
                'headline' => 'Flat ₹40 cashback for new Navi UPI users. Upto ₹50 cashback for existing users',
                'validity' => 'Min Payment Of ₹99. Valid On All Transactions',
                'description' => 'Instant cashback credited to your Navi UPI account on prepaid checkout.',
            ],
            [
                'enabled' => true,
                'name' => 'POP UPI',
                'shortLabel' => 'POP',
                'color' => '#EA580C',
                'headline' => 'Upto ₹100 cashback on using POP UPI',
                'validity' => 'Valid On All Transactions',
                'description' => 'Cashback & POPcoins credited automatically on prepaid UPI payments.',
            ],
        ];
    }

    public static function formatPrice(float $amount, ?string $format = null): string
    {
        $fmt = $format ?? (self::labels()['priceFormat'] ?? 'rs_dec');
        return match ($fmt) {
            'rs_int' => 'Rs. ' . number_format($amount, 0),
            'inr_dec' => '₹' . number_format($amount, 2),
            'inr_int' => '₹' . number_format($amount, 0),
            default => 'Rs. ' . number_format($amount, 2),
        };
    }

    /**
     * Resolve left & right corner strip badges for a product card.
     * Category override wins when enabled and non-empty; otherwise falls back to global badge.
     */
    public static function resolveBadges(?string $catSlug): array
    {
        $labels = self::labels();
        $cat = self::forCategory($catSlug);

        $left = null;
        if (!empty($cat['leftBadge']['enabled']) && trim((string) ($cat['leftBadge']['text'] ?? '')) !== '') {
            $left = $cat['leftBadge'];
        } elseif (!empty($labels['leftBadge']['enabled']) && trim((string) ($labels['leftBadge']['text'] ?? '')) !== '') {
            $left = $labels['leftBadge'];
        }

        $right = null;
        if (!empty($cat['rightBadge']['enabled']) && trim((string) ($cat['rightBadge']['text'] ?? '')) !== '') {
            $right = $cat['rightBadge'];
        } elseif (!empty($labels['rightBadge']['enabled']) && trim((string) ($labels['rightBadge']['text'] ?? '')) !== '') {
            $right = $labels['rightBadge'];
        }

        return ['left' => $left, 'right' => $right];
    }

    /**
     * Map of category slug => header badge text for active B1GX offers with show_header_badge enabled.
     */
    public static function headerB1gxBadges(): array
    {
        $map = [];
        try {
            $offers = PromoOffer::where('is_active', true)
                ->where('show_header_badge', true)
                ->orderBy('sort_order')
                ->get();

            foreach ($offers as $offer) {
                $slug = $offer->target_category_slug ?: '*';
                if (!isset($map[$slug])) {
                    $map[$slug] = $offer->badge_label;
                }
            }
        } catch (\Throwable $e) {
            return [];
        }
        return $map;
    }

    public static function activeB1gxForCategory(?string $slug): ?PromoOffer
    {
        if (!$slug) {
            return null;
        }
        return PromoOffer::where('is_active', true)
            ->where(function ($q) use ($slug) {
                $q->where('target_category_slug', $slug)
                  ->orWhereNull('target_category_slug')
                  ->orWhere('target_category_slug', '');
            })
            ->orderByRaw("CASE WHEN target_category_slug = ? THEN 0 ELSE 1 END", [$slug])
            ->first();
    }
}
