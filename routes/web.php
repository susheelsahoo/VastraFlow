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
use App\Http\Controllers\Admin\StockMovementController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WebsiteSettingController;
use App\Http\Controllers\Pos\AuthenticatedSessionController as PosAuthenticatedSessionController;
use App\Http\Controllers\Pos\FinalizePosSaleController;
use App\Http\Controllers\Pos\PosPreviewController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\ProductReviewController as StorefrontProductReviewController;
use App\Http\Controllers\Storefront\StorefrontController;
use App\Http\Controllers\Storefront\StorefrontProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', StorefrontController::class)->name('storefront.home');
Route::get('/collections/category/{category:slug}', [StorefrontController::class, 'categoryCollections'])
    ->name('storefront.collections.category');
Route::get('/collections', [StorefrontController::class, 'collections'])->name('storefront.collections');
Route::get('/stitched-unstitched', [StorefrontController::class, 'stitchedUnstitched'])->name('storefront.stitched-unstitched');
Route::get('/contact', [StorefrontController::class, 'contact'])->name('storefront.contact');
Route::get('/privacy-policy', [StorefrontController::class, 'privacyPolicy'])->name('storefront.privacy-policy');
Route::get('/terms-and-conditions', [StorefrontController::class, 'terms'])->name('storefront.terms');
Route::get('/return-policy', [StorefrontController::class, 'returnPolicy'])->name('storefront.return-policy');
Route::get('/storefront/index.html', StorefrontController::class);
Route::get('/storefront/catalogue.json', [StorefrontController::class, 'catalogueJson'])->name('storefront.catalogue');
Route::get('/products/{product:slug}', StorefrontProductController::class)->name('storefront.products.show');
Route::post('/products/{product:slug}/reviews', [StorefrontProductReviewController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('storefront.products.reviews.store');
Route::view('/storefront/product.html', 'storefront.product')->name('storefront.product');
Route::view('/storefront/checkout.html', 'storefront.checkout')->name('storefront.checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('storefront.checkout.store');
Route::prefix('pos')->name('pos.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [PosAuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('/login', [PosAuthenticatedSessionController::class, 'store'])->name('login.store');
    });

    Route::middleware('auth')->post('/logout', [PosAuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::middleware(['auth', 'active', 'pos'])->get('/preview', PosPreviewController::class)->name('preview');
    Route::middleware(['auth', 'active', 'pos'])->post('/sales', FinalizePosSaleController::class)->name('sales.store');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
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

    Route::middleware('auth')->post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::middleware(['auth', 'active'])->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/catalogue', [ProductController::class, 'index'])->name('catalogue.index');
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::resource('customers', CustomerController::class)->except('destroy');
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('collections', ProductCollectionController::class)->except('show');
        Route::resource('coupons', CouponController::class)->except('show');
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::patch('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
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
    });
});
