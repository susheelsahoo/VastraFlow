<?php

use App\Http\Controllers\Admin\AuthenticatedSessionController;
use App\Http\Controllers\Admin\BulkProductStatusController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryAdjustmentController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\InventoryThresholdController;
use App\Http\Controllers\Admin\NewPasswordController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PasswordResetLinkController;
use App\Http\Controllers\Admin\ProductCollectionController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\ProductLabelController;
use App\Http\Controllers\Admin\ProductPreviewController;
use App\Http\Controllers\Admin\ProductReviewController;
use App\Http\Controllers\Admin\ProductVideoUploadController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\StockMovementController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WebsiteSettingController;
use App\Http\Controllers\LocalWhatsAppTestController;
use App\Http\Controllers\Pos\AuthenticatedSessionController as PosAuthenticatedSessionController;
use App\Http\Controllers\Pos\FinalizePosSaleController;
use App\Http\Controllers\Pos\PosRegisterController;
use App\Http\Controllers\Pos\SaleController as PosSaleController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\CustomerAccountController;
use App\Http\Controllers\Storefront\CustomerAuthenticatedSessionController;
use App\Http\Controllers\Storefront\CustomerNewPasswordController;
use App\Http\Controllers\Storefront\CustomerPasswordResetLinkController;
use App\Http\Controllers\Storefront\CustomerRegistrationController;
use App\Http\Controllers\Storefront\ProductReviewController as StorefrontProductReviewController;
use App\Http\Controllers\Storefront\RazorpayPaymentController;
use App\Http\Controllers\Storefront\StoreContactInquiryController;
use App\Http\Controllers\Storefront\StorefrontController;
use App\Http\Controllers\Storefront\StorefrontProductController;
use Illuminate\Support\Facades\Route;

if (app()->environment(['local', 'testing'])) {
    Route::get('/whatsapp/test', [LocalWhatsAppTestController::class, 'create'])
        ->name('whatsapp.test.create');
    Route::post('/whatsapp/test', [LocalWhatsAppTestController::class, 'send'])
        ->middleware('throttle:3,1')
        ->name('whatsapp.test.send');
    Route::post('/whatsapp/test/start', [LocalWhatsAppTestController::class, 'start'])
        ->middleware('throttle:3,1')
        ->name('whatsapp.test.start');
}

Route::get('/', StorefrontController::class)->name('storefront.home');
Route::get('/collection/{collection:slug}', [StorefrontController::class, 'showCollection'])
    ->name('storefront.collection');
Route::get('/collections/category/{category:slug}', [StorefrontController::class, 'categoryCollections'])
    ->name('storefront.collections.category');
Route::get('/collections', [StorefrontController::class, 'collections'])->name('storefront.collections');
Route::get('/stitched-unstitched', [StorefrontController::class, 'stitchedUnstitched'])->name('storefront.stitched-unstitched');
Route::get('/contact', [StorefrontController::class, 'contact'])->name('storefront.contact');
Route::post('/contact', StoreContactInquiryController::class)
    ->middleware('throttle:5,1')
    ->name('storefront.contact.store');
Route::get('/privacy-policy', [StorefrontController::class, 'privacyPolicy'])->name('storefront.privacy-policy');
Route::get('/terms-and-conditions', [StorefrontController::class, 'terms'])->name('storefront.terms');
Route::get('/return-policy', [StorefrontController::class, 'returnPolicy'])->name('storefront.return-policy');
Route::get('/storefront/index.html', StorefrontController::class);
Route::get('/storefront/catalogue.json', [StorefrontController::class, 'catalogueJson'])->name('storefront.catalogue');
Route::get('/products/{slug}', StorefrontProductController::class)->name('storefront.products.show');
Route::post('/products/{product:slug}/reviews', [StorefrontProductReviewController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('storefront.products.reviews.store');
Route::get('/storefront/product.html', [StorefrontController::class, 'legacyProduct'])->name('storefront.product');
Route::get('/storefront/checkout.html', [CheckoutController::class, 'create'])->name('storefront.checkout');
Route::post('/checkout/coupon/validate', [CheckoutController::class, 'validateCoupon'])
    ->middleware('throttle:20,1')
    ->name('storefront.checkout.coupon.validate');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('storefront.checkout.store');
Route::post('/checkout/razorpay/verify', [RazorpayPaymentController::class, 'verify'])
    ->middleware('throttle:15,1')
    ->name('storefront.checkout.razorpay.verify');
Route::post('/checkout/razorpay/failed', [RazorpayPaymentController::class, 'failed'])
    ->middleware('throttle:20,1')
    ->name('storefront.checkout.razorpay.failed');
Route::post('/checkout/razorpay/webhook', [RazorpayPaymentController::class, 'webhook'])
    ->name('storefront.checkout.razorpay.webhook');

Route::middleware('guest:customer')->group(function (): void {
    Route::get('/register', [CustomerRegistrationController::class, 'create'])->name('customer.register');
    Route::post('/register', [CustomerRegistrationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('customer.register.store');
    Route::get('/login', [CustomerAuthenticatedSessionController::class, 'create'])->name('customer.login');
    Route::post('/login', [CustomerAuthenticatedSessionController::class, 'store'])->name('customer.login.store');
    Route::get('/forgot-password', [CustomerPasswordResetLinkController::class, 'create'])->name('customer.password.request');
    Route::post('/forgot-password', [CustomerPasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('customer.password.email');
    Route::get('/reset-password/{token}', [CustomerNewPasswordController::class, 'create'])->name('customer.password.reset');
    Route::post('/reset-password', [CustomerNewPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('customer.password.update');
});

Route::middleware('auth:customer')->post('/logout', [CustomerAuthenticatedSessionController::class, 'destroy'])->name('customer.logout');

Route::middleware(['auth:customer', 'customer.active'])->prefix('account')->name('customer.')->group(function (): void {
    Route::get('/', [CustomerAccountController::class, 'index'])->name('account');
    Route::put('/profile', [CustomerAccountController::class, 'updateProfile'])->name('profile.update');
    Route::post('/addresses', [CustomerAccountController::class, 'storeAddress'])->name('addresses.store');
    Route::put('/addresses/{address}', [CustomerAccountController::class, 'updateAddress'])->name('addresses.update');
    Route::delete('/addresses/{address}', [CustomerAccountController::class, 'destroyAddress'])->name('addresses.destroy');
    Route::get('/orders/{order:order_number}', [CustomerAccountController::class, 'showOrder'])->name('orders.show');
    Route::post('/anonymize', [CustomerAccountController::class, 'anonymize'])->name('anonymize');
});
Route::prefix('pos')->name('pos.')->group(function (): void {
    Route::middleware('guest:web')->group(function (): void {
        Route::get('/login', [PosAuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('/login', [PosAuthenticatedSessionController::class, 'store'])->name('login.store');
    });

    Route::middleware('auth:web')->post('/logout', [PosAuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::middleware(['auth:web', 'active', 'pos'])->get('/register', PosRegisterController::class)->name('register');
    Route::middleware(['auth:web', 'active', 'pos'])->get('/preview', PosRegisterController::class)->name('preview');
    Route::middleware(['auth:web', 'active', 'pos'])->post('/sales', FinalizePosSaleController::class)->name('sales.store');
    Route::middleware(['auth:web', 'active', 'pos'])->get('/sales', [PosSaleController::class, 'index'])->name('sales.index');
    Route::middleware(['auth:web', 'active', 'pos'])->get('/sales/{sale}', [PosSaleController::class, 'show'])->name('sales.show');
    Route::middleware(['auth:web', 'active', 'pos'])->get('/sales/{sale}/receipt', [PosSaleController::class, 'receipt'])->name('sales.receipt');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest:web')->group(function (): void {
        Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
        Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
        Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('password.email');
        Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
        Route::post('/reset-password', [NewPasswordController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('password.update');
    });

    Route::middleware('auth:web')->post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::middleware(['auth:web', 'active'])->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/catalogue', [ProductController::class, 'index'])->name('catalogue.index');
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::post('/customers/{customer}/anonymize', [CustomerController::class, 'anonymize'])
            ->name('customers.anonymize');
        Route::resource('customers', CustomerController::class)->except('destroy');
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('collections', ProductCollectionController::class)->except('show');
        Route::resource('coupons', CouponController::class)->except('show');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
        Route::post('/orders/{order}/notify-status', [OrderController::class, 'resendStatusNotification'])
            ->middleware('throttle:5,1')
            ->name('orders.notify-status');
        Route::get('/reviews', [ProductReviewController::class, 'index'])->name('reviews.index');
        Route::patch('/reviews/{review}', [ProductReviewController::class, 'update'])->name('reviews.update');
        Route::delete('/reviews/{review}', [ProductReviewController::class, 'destroy'])->name('reviews.destroy');
        Route::get('/products/import-template', [ProductImportController::class, 'template'])
            ->name('products.import-template');
        Route::get('/products/import', [ProductImportController::class, 'create'])
            ->name('products.import-form');
        Route::post('/products/import', [ProductImportController::class, 'store'])
            ->name('products.import');
        Route::get('/products/import/{batch}', [ProductImportController::class, 'show'])
            ->name('products.import-batches.show');
        Route::post('/products/import/{batch}/prepare', [ProductImportController::class, 'prepareLegacy'])
            ->name('products.import-batches.prepare');
        Route::post('/products/import/{batch}/products/{product}/approve', [ProductImportController::class, 'approve'])
            ->name('products.import-batches.products.approve');
        Route::get('/products/import/{batch}/products/{product}/labels', [ProductLabelController::class, 'showForImport'])
            ->name('products.import-batches.products.labels');
        Route::delete('/products/import/{batch}', [ProductImportController::class, 'discard'])
            ->name('products.import-batches.discard');
        Route::get('/products/{product}/preview', ProductPreviewController::class)
            ->name('products.preview');
        Route::post('/products/video-upload', ProductVideoUploadController::class)
            ->name('products.video-upload');
        Route::patch('/products/bulk-status', BulkProductStatusController::class)
            ->name('products.bulk-status');
        Route::get('/products/{product}/labels', [ProductLabelController::class, 'show'])
            ->name('products.labels');
        Route::resource('products', ProductController::class)->except('show');
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/{inventory}/adjust', [InventoryAdjustmentController::class, 'create'])
            ->name('inventory.adjustments.create');
        Route::post('/inventory/{inventory}/adjustments', [InventoryAdjustmentController::class, 'store'])
            ->name('inventory.adjustments.store');
        Route::put('/inventory/{inventory}/threshold', [InventoryThresholdController::class, 'update'])
            ->name('inventory.threshold.update');
        Route::get('/stock-movements', [StockMovementController::class, 'index'])
            ->name('stock-movements.index');
        Route::get('/settings', [WebsiteSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [WebsiteSettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/whatsapp/connect', [WebsiteSettingController::class, 'connectWhatsApp'])
            ->middleware('throttle:3,1')
            ->name('settings.whatsapp.connect');
    });
});
