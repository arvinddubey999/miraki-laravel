<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

// ---- Customer Storefront ----
Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/shop', [StorefrontController::class, 'shop'])->name('shop');
Route::get('/shop/{categorySlug}', [StorefrontController::class, 'shop'])->name('shop.category');
Route::get('/products/{slug}', [StorefrontController::class, 'product'])->name('product.show');
Route::post('/products/{product}/reviews', [StorefrontController::class, 'submitReview'])->name('product.review');
Route::get('/search/json', [StorefrontController::class, 'searchJson'])->name('search.json');

Route::get('/cart', [StorefrontController::class, 'cart'])->name('cart');
Route::get('/cart/shared-json', [StorefrontController::class, 'sharedCartJson'])->name('cart.shared.json');
Route::get('/wishlist', [StorefrontController::class, 'wishlist'])->name('wishlist');
Route::get('/checkout', [StorefrontController::class, 'checkout'])->name('checkout');
Route::post('/checkout/place-order', [StorefrontController::class, 'placeOrder'])->name('checkout.place');
Route::post('/payments/{order}/initiate', [PaymentController::class, 'initiate'])->name('payments.initiate');
Route::post('/payments/{order}/verify-razorpay', [PaymentController::class, 'verifyRazorpay'])->name('payments.razorpay.verify');
Route::get('/payments/{order}/cashfree-return', [PaymentController::class, 'cashfreeReturn'])->name('payments.cashfree.return');
Route::post('/webhooks/cashfree', [PaymentController::class, 'webhookCashfree'])->name('webhooks.cashfree');
Route::post('/webhooks/razorpay', [PaymentController::class, 'webhookRazorpay'])->name('webhooks.razorpay');
Route::post('/coupons/validate', [StorefrontController::class, 'validateCoupon'])->name('coupon.validate');
Route::get('/shipping/pincode/{pincode}', [StorefrontController::class, 'checkPincode'])->name('pincode.check');

Route::get('/track-order', [StorefrontController::class, 'trackOrder'])->name('track.order');
Route::get('/invoice/{order}/pdf', [StorefrontController::class, 'invoicePdf'])->name('invoice.pdf');

Route::get('/contact', [StorefrontController::class, 'contact'])->name('contact');
Route::post('/contact', [StorefrontController::class, 'submitEnquiry'])->name('contact.submit');
Route::get('/exchange', [StorefrontController::class, 'exchange'])->name('exchange');
Route::post('/exchange', [StorefrontController::class, 'submitExchange'])->name('exchange.submit');
Route::post('/newsletter', [StorefrontController::class, 'newsletter'])->name('newsletter');

Route::get('/about', [StorefrontController::class, 'about'])->name('about');
Route::get('/policies/{slug}', [StorefrontController::class, 'policy'])->name('policy');

// ---- Auth & Customer Account ----
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/account', [AuthController::class, 'account'])->name('account');
    Route::post('/account/profile', [AuthController::class, 'updateProfile'])->name('account.profile');
    Route::post('/account/addresses', [AuthController::class, 'storeAddress'])->name('account.addresses.store');
    Route::patch('/account/addresses/{address}/default', [AuthController::class, 'setDefaultAddress'])->name('account.addresses.default');
    Route::delete('/account/addresses/{address}', [AuthController::class, 'deleteAddress'])->name('account.addresses.delete');
});

// ---- Admin ERP Panel ----
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/notifications/summary', [AdminController::class, 'notificationsSummary'])->name('notifications.summary');
    Route::post('/notifications/mark-read', [AdminController::class, 'markNotificationsRead'])->name('notifications.read');

    Route::get('/categories', [AdminController::class, 'categories'])->name('categories');
    Route::post('/categories', [AdminController::class, 'storeCategory'])->name('categories.store');
    Route::post('/categories/{category}/update', [AdminController::class, 'updateCategory'])->name('categories.update');
    Route::post('/categories/{category}/image', [AdminController::class, 'uploadCategoryImage'])->name('categories.image');
    Route::patch('/categories/{category}/toggle', [AdminController::class, 'toggleCategory'])->name('categories.toggle');
    Route::post('/categories/reorder', [AdminController::class, 'reorderCategories'])->name('categories.reorder');
    Route::delete('/categories/{category}', [AdminController::class, 'deleteCategory'])->name('categories.delete');

    Route::get('/products', [AdminController::class, 'products'])->name('products');
    Route::post('/products', [AdminController::class, 'storeProduct'])->name('products.store');
    Route::post('/products/{product}', [AdminController::class, 'updateProduct'])->name('products.update');
    Route::delete('/products/{product}', [AdminController::class, 'deleteProduct'])->name('products.delete');
    Route::delete('/product-images/{image}', [AdminController::class, 'deleteProductImage'])->name('products.image.delete');
    Route::post('/products/reorder', [AdminController::class, 'reorderProducts'])->name('products.reorder');
    Route::post('/products/auto-mix', [AdminController::class, 'autoMixVendors'])->name('products.mix');
    Route::post('/products/{product}/add-image-url', [AdminController::class, 'addProductImageUrl'])->name('products.image.url');
    Route::post('/products/{product}/reorder-images', [AdminController::class, 'reorderProductImages'])->name('products.images.reorder');

    Route::get('/import', [AdminController::class, 'importPage'])->name('import');
    Route::get('/import/template', [AdminController::class, 'downloadTemplate'])->name('import.template');
    Route::post('/import/excel', [AdminController::class, 'importExcel'])->name('import.excel');
    Route::post('/import/images', [AdminController::class, 'importImages'])->name('import.images');

    Route::get('/banners', [AdminController::class, 'banners'])->name('banners');
    Route::post('/banners/announcements', [AdminController::class, 'saveAnnouncements'])->name('banners.announcements');
    Route::post('/banners', [AdminController::class, 'storeBanner'])->name('banners.store');
    Route::post('/banners/{banner}', [AdminController::class, 'updateBanner'])->name('banners.update');
    Route::delete('/banners/{banner}', [AdminController::class, 'deleteBanner'])->name('banners.delete');

    Route::get('/storefront-labels', [AdminController::class, 'storefrontLabels'])->name('storefront.labels');
    Route::post('/storefront-labels/save-labels', [AdminController::class, 'saveStorefrontLabels'])->name('storefront.labels.save');
    Route::post('/storefront-labels/save-category', [AdminController::class, 'saveCategoryConfig'])->name('storefront.category.save');
    Route::post('/storefront-labels/upload-slide', [AdminController::class, 'uploadCategorySlideImage'])->name('storefront.slide.upload');
    Route::post('/storefront-labels/save-prepaid', [AdminController::class, 'savePrepaidGift'])->name('storefront.prepaid.save');
    Route::post('/storefront-labels/save-payment-offers', [AdminController::class, 'savePaymentOffers'])->name('storefront.paymentOffers.save');

    Route::get('/orders', [AdminController::class, 'orders'])->name('orders');
    Route::patch('/orders/{order}/status', [AdminController::class, 'updateOrderStatus'])->name('orders.status');
    Route::post('/orders/{order}/ship-delhivery', [AdminController::class, 'shipDelhivery'])->name('orders.ship');
    Route::post('/orders/sync-delhivery', [AdminController::class, 'syncDelhivery'])->name('orders.sync');

    Route::get('/enquiries', [AdminController::class, 'enquiries'])->name('enquiries');
    Route::patch('/enquiries/{enquiry}/read', [AdminController::class, 'markEnquiryRead'])->name('enquiries.read');
    Route::post('/enquiries/mark-all-read', [AdminController::class, 'markAllEnquiriesRead'])->name('enquiries.readAll');

    Route::get('/returns', [AdminController::class, 'returns'])->name('returns');
    Route::post('/returns', [AdminController::class, 'storeReturn'])->name('returns.store');
    Route::patch('/returns/{returnRequest}', [AdminController::class, 'updateReturn'])->name('returns.update');

    Route::get('/analytics', [AdminController::class, 'analytics'])->name('analytics');
    Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
    Route::get('/reports/export', [AdminController::class, 'exportReportsCsv'])->name('reports.export');
    Route::get('/payments', [AdminController::class, 'payments'])->name('payments');
    Route::post('/payments/gateways', [AdminController::class, 'savePaymentGateways'])->name('payments.save');
    Route::get('/messaging', [AdminController::class, 'messaging'])->name('messaging');
    Route::post('/messaging/broadcast', [AdminController::class, 'sendBroadcast'])->name('messaging.broadcast');
    Route::post('/messaging/wishlist-alerts', [AdminController::class, 'sendWishlistAlerts'])->name('messaging.wishlist');
    Route::post('/messaging/cart-sweep', [AdminController::class, 'runAbandonedCartSweep'])->name('messaging.sweep');

    Route::get('/reviews', [AdminController::class, 'reviews'])->name('reviews');
    Route::post('/reviews', [AdminController::class, 'storeReview'])->name('reviews.store');
    Route::delete('/reviews/{review}', [AdminController::class, 'deleteReview'])->name('reviews.delete');

    Route::get('/promotions', [AdminController::class, 'promotions'])->name('promotions');
    Route::post('/coupons', [AdminController::class, 'storeCoupon'])->name('coupons.store');
    Route::delete('/coupons/{coupon}', [AdminController::class, 'deleteCoupon'])->name('coupons.delete');
    Route::post('/offers', [AdminController::class, 'storeOffer'])->name('offers.store');
    Route::delete('/offers/{offer}', [AdminController::class, 'deleteOffer'])->name('offers.delete');

    Route::get('/scanner', [AdminController::class, 'scanner'])->name('scanner');
    Route::post('/scanner/adjust', [AdminController::class, 'scanAdjust'])->name('scanner.adjust');

    Route::get('/inventory', [AdminController::class, 'inventory'])->name('inventory');
    Route::post('/inventory/{product}/move', [AdminController::class, 'moveInventory'])->name('inventory.move');
    Route::get('/labels', [AdminController::class, 'labelsStudio'])->name('labels');
    Route::get('/accounting', [AdminController::class, 'accounting'])->name('accounting');
    Route::get('/accounting/export', [AdminController::class, 'exportAccounting'])->name('accounting.export');
    Route::get('/customers', [AdminController::class, 'customers'])->name('customers');
    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    Route::post('/settings', [AdminController::class, 'saveSettings'])->name('settings.save');
    Route::post('/settings/category-banner', [AdminController::class, 'saveCategoryBanner'])->name('settings.catBanner');
});
