<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AbuseUserEmailController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SubCategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ShopAccessController;
use App\Http\Controllers\ShopMailTemplateController;
use App\Http\Controllers\SpamMailSettingController;
use App\Http\Controllers\ShopLegalPageController;
use App\Http\Controllers\ValidationMessageController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Models\Product;
use App\Models\Order;
use App\Models\Shop;
use App\Models\AbuseUserEmail;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\ShopLegalPage;

$registerShopFrontendRoutes = function (string $routeNamePrefix = 'shop.'): void {
    Route::get('/shop-access', [ShopAccessController::class, 'show'])
        ->name($routeNamePrefix . 'access.show');

    Route::post('/shop-access', [ShopAccessController::class, 'verify'])
        ->middleware('throttle:shop-access-verify')
        ->name($routeNamePrefix . 'access.verify');

    Route::get('/', [HomeController::class, 'index'])
        ->name($routeNamePrefix . 'root');

    Route::any('{any}', [HomeController::class, 'index'])
        ->where('any', '^(?!admin(?:/|$)|login(?:/|$)|logout(?:/|$)|register(?:/|$)|password(?:/|$)).*')
        ->name($routeNamePrefix . 'home');
};


$shopSubdomainPattern = '(?!(?:www|admin|login|logout|register|password)(?:\\.|\\/|$))[a-z0-9][a-z0-9-]*';

Route::get('/download-csv/{fileName}/{parameter?}', [OrderController::class, 'downloadExport'])->name('download.excel')->middleware('signed:relative');


if (app()->environment('local')) {
    Route::middleware(['resolve.shop'])->group(function () use ($registerShopFrontendRoutes): void {
        $registerShopFrontendRoutes('shop.');
    });
} else {
    Route::domain('{shopSubdomain}.' . config('domains.base'))
        ->where(['shopSubdomain' => $shopSubdomainPattern])
        ->middleware(['shop.subdomain', 'resolve.shop'])
        ->group(function () use ($registerShopFrontendRoutes): void {
            $registerShopFrontendRoutes('shop.');
        });

    Route::domain('www.{shopSubdomain}.' . config('domains.base'))
        ->where(['shopSubdomain' => $shopSubdomainPattern])
        ->middleware(['shop.subdomain', 'resolve.shop'])
        ->group(function () use ($registerShopFrontendRoutes): void {
            $registerShopFrontendRoutes('shop.www.');
        });

    Route::domain(config('domains.base'))
        ->prefix('{shopSubdomain}')
        ->where(['shopSubdomain' => $shopSubdomainPattern])
        ->middleware(['resolve.shop'])
        ->group(function () use ($registerShopFrontendRoutes): void {
            $registerShopFrontendRoutes('shop.path.');
        });

    Route::domain('www.' . config('domains.base'))
        ->prefix('{shopSubdomain}')
        ->where(['shopSubdomain' => $shopSubdomainPattern])
        ->middleware(['resolve.shop'])
        ->group(function () use ($registerShopFrontendRoutes): void {
            $registerShopFrontendRoutes('shop.path.www.');
        });
}

Route::domain(config('domains.admin'))
    ->middleware(['admin.domain'])
    ->group(function () {
    Auth::routes(['register' => false]);
    Route::get('/', function () {
        return redirect()->route('login');
    })->name('admin.root');
    Route::middleware(['auth','XssSanitizer'])->group(function () {

            Route::group(['prefix' => 'admin'], function() {
            Route::get('/', function(){
                return redirect()->route('dashboard.index');
            });
            Route::post('/feedback', [AdminController::class, 'feedbackStoreAction'])->name('admin.feedback.monday');
            Route::get('/',[DashboardController::class,'indexAction'])->name('dashboard.index')->middleware('admin.shop.context');
            
            // ****************** Admin User routes *****************************
            Route::group(['prefix'=>'auth-user'],function(){
                Route::get('/',[AdminController::class,'indexAction'])->name('auth-user.index');
                Route::post('/store',[AdminController::class,'storeAction'])->name('auth-user.store');
                Route::post('/update',[AdminController::class,'updateAction'])->name('auth-user.update');
                Route::delete('/{id}/delete',[AdminController::class,'deleteAction'])->name('auth-user.delete');
            });

            Route::prefix('validation-messages')->middleware('super.admin')->group(function () {
                Route::get('/', [ValidationMessageController::class, 'index'])->name('validation-message.index');
                Route::post('/store', [ValidationMessageController::class, 'store'])->name('validation-message.store');
                Route::post('/{validationMessage}/update', [ValidationMessageController::class, 'update'])->name('validation-message.update');
                Route::delete('/{validationMessage}/delete', [ValidationMessageController::class, 'destroy'])->name('validation-message.delete');
            });

            Route::prefix('shop')->group(function () {
                Route::get('/', [ShopController::class, 'index'])->name('shop.index');
                Route::get('/create', [ShopController::class, 'create'])->name('shop.create')->can('create',Shop::class);
                Route::post('/store', [ShopController::class, 'store'])->name('shop.store')->can('create', Shop::class);
                Route::get('/{shop}/edit', [ShopController::class, 'edit'])->name('shop.edit');
                Route::post('/{shop}/update', [ShopController::class, 'update'])->name('shop.update');
                Route::post('/{shop}/toggle-status', [ShopController::class, 'toggleStatus'])->name('shop.toggle-status');
                Route::delete('/{shop}/delete', [ShopController::class, 'destroy'])->name('shop.destroy')->can('delete', 'shop');
            });

            Route::prefix('category')->group(function () {
                Route::get('/', [CategoryController::class, 'index'])->name('category.index')->middleware('admin.shop.context');
                Route::get('/create', [CategoryController::class, 'create'])->name('category.create')->middleware('admin.shop.context')->can('create', Category::class);
                Route::post('/store', [CategoryController::class, 'store'])->name('category.store')->can('create', Category::class);
                Route::post('/reorder', [CategoryController::class, 'reorder'])->name('category.reorder')->can('create', Category::class);
                Route::post('/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])->name('category.toggle-status');
                Route::get('/{category}/edit', [CategoryController::class, 'edit'])->name('category.edit');
                Route::post('/{category}/update', [CategoryController::class, 'update'])->name('category.update');
                Route::delete('/{category}/delete', [CategoryController::class, 'destroy'])->name('category.destroy');
            });

            Route::prefix('subcategory')->group(function () {
                Route::get('/', [SubCategoryController::class, 'index'])->name('subcategory.index')->middleware('admin.shop.context');
                Route::get('/create', [SubCategoryController::class, 'create'])->name('subcategory.create')->middleware('admin.shop.context')->can('create', SubCategory::class);
                Route::post('/reorder', [SubCategoryController::class, 'reorder'])->name('subcategory.reorder')->can('create', SubCategory::class);
                Route::post('/store', [SubCategoryController::class, 'store'])->name('subcategory.store')->can('create', SubCategory::class);
                Route::post('/{subcategory}/toggle-status', [SubCategoryController::class, 'toggleStatus'])->name('subcategory.toggle-status');
                Route::get('/{subcategory}/edit', [SubCategoryController::class, 'edit'])->name('subcategory.edit');
                Route::post('/{subcategory}/update', [SubCategoryController::class, 'update'])->name('subcategory.update');
                Route::delete('/{subcategory}/delete', [SubCategoryController::class, 'destroy'])->name('subcategory.destroy');
            });

            Route::prefix('product')->group(function () {
                Route::get('/', [ProductController::class, 'index'])->name('product.index')->middleware('admin.shop.context');
                Route::get('/create', [ProductController::class, 'create'])->name('product.create')->middleware('admin.shop.context')->can('create', Product::class);
                Route::post('/store', [ProductController::class, 'store'])->name('product.store')->can('create', Product::class);
                Route::post('/reorder', [ProductController::class, 'reorder'])->name('product.reorder')->can('create', Product::class);
                Route::post('/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('product.toggle-status');
                Route::get('/{product}', [ProductController::class, 'show'])->name('product.show');
                Route::get('/{product}/edit', [ProductController::class, 'edit'])->name('product.edit');
                Route::post('/{product}/update', [ProductController::class, 'update'])->name('product.update');
                Route::delete('/{product}/delete', [ProductController::class, 'destroy'])->name('product.destroy');
            });

            Route::prefix('order')->group(function () {
                Route::get('/', [OrderController::class, 'index'])->name('order.index')->middleware('admin.shop.context')->can('viewAny', Order::class);
                Route::get('/data', [OrderController::class, 'data'])->name('order.data')->middleware('admin.shop.context')->can('viewAny', Order::class);
                Route::post('/export', [OrderController::class, 'export'])->name('order.export')->middleware('admin.shop.context')->can('viewAny', Order::class);
                Route::post('/bulk-delete', [OrderController::class, 'bulkDestroy'])->name('order.bulk-destroy')->can('viewAny', Order::class);
                Route::get('/{order}', [OrderController::class, 'show'])->name('order.show')->can('view', 'order');
                Route::post('/{order}/status', [OrderController::class, 'updateStatus'])->name('order.status.update')->can('update', 'order');
                Route::delete('/{order}/delete', [OrderController::class, 'destroy'])->name('order.destroy')->can('delete', 'order');
            });

            Route::prefix('abuse-user-email')->group(function () {
                Route::get('/', [AbuseUserEmailController::class, 'index'])->name('abuse-user-email.index')->middleware('admin.shop.context')->can('viewAny', AbuseUserEmail::class);
                Route::get('/data', [AbuseUserEmailController::class, 'data'])->name('abuse-user-email.data')->middleware('admin.shop.context')->can('viewAny', AbuseUserEmail::class);
                Route::post('/{abuseUserEmail}/toggle-block', [AbuseUserEmailController::class, 'toggleBlock'])->name('abuse-user-email.toggle-block')->can('update', 'abuseUserEmail');
            });

            Route::prefix('activity-log')->group(function () {
                Route::get('/', [ActivityLogController::class, 'index'])->name('activity-log.index')->middleware('admin.shop.context')->can('viewAny', ActivityLog::class);
                Route::get('/data', [ActivityLogController::class, 'data'])->name('activity-log.data')->middleware('admin.shop.context')->can('viewAny', ActivityLog::class);
            });

            Route::prefix('shops/{shop}')->middleware('admin.shop.context')->group(function () {
                Route::get('/', [DashboardController::class, 'shopAction'])->name('admin.shop.dashboard');

                Route::prefix('legal-pages')->group(function () {
                    Route::get('/', [ShopLegalPageController::class, 'indexByShop'])->name('admin.shop.legal-page.index')->can('viewAny', ShopLegalPage::class);
                    Route::get('/{type}/edit', [ShopLegalPageController::class, 'editForShop'])->name('admin.shop.legal-page.edit')->can('viewAny', ShopLegalPage::class);
                    Route::post('/{type}/update', [ShopLegalPageController::class, 'updateForShop'])->name('admin.shop.legal-page.update')->middleware('admin.shop.context')->can('viewAny', ShopLegalPage::class);
                });

                Route::prefix('categories')->group(function () {
                    Route::get('/', [CategoryController::class, 'indexByShop'])->name('admin.shop.category.index')->can('viewAny', Category::class);
                    Route::get('/create', [CategoryController::class, 'createForShop'])->name('admin.shop.category.create')->can('create', Category::class);
                    Route::post('/store', [CategoryController::class, 'storeForShop'])->name('admin.shop.category.store')->can('create', Category::class);
                    Route::post('/reorder', [CategoryController::class, 'reorderForShop'])->name('admin.shop.category.reorder')->can('create', Category::class);
                    Route::post('/{category}/toggle-status', [CategoryController::class, 'toggleStatusForShop'])->name('admin.shop.category.toggle-status');
                    Route::get('/{category}/edit', [CategoryController::class, 'editForShop'])->name('admin.shop.category.edit');
                    Route::post('/{category}/update', [CategoryController::class, 'updateForShop'])->name('admin.shop.category.update');
                    Route::delete('/{category}/delete', [CategoryController::class, 'destroyForShop'])->name('admin.shop.category.destroy');
                });

                Route::prefix('subcategories')->group(function () {
                    Route::get('/', [SubCategoryController::class, 'indexByShop'])->name('admin.shop.subcategory.index')->can('viewAny', SubCategory::class);
                    Route::get('/create', [SubCategoryController::class, 'createForShop'])->name('admin.shop.subcategory.create')->can('create', SubCategory::class);
                    Route::post('/reorder', [SubCategoryController::class, 'reorderForShop'])->name('admin.shop.subcategory.reorder')->can('create', SubCategory::class);
                    Route::post('/store', [SubCategoryController::class, 'storeForShop'])->name('admin.shop.subcategory.store')->can('create', SubCategory::class);
                    Route::post('/{subcategory}/toggle-status', [SubCategoryController::class, 'toggleStatusForShop'])->name('admin.shop.subcategory.toggle-status');
                    Route::get('/{subcategory}/edit', [SubCategoryController::class, 'editForShop'])->name('admin.shop.subcategory.edit');
                    Route::post('/{subcategory}/update', [SubCategoryController::class, 'updateForShop'])->name('admin.shop.subcategory.update');
                    Route::delete('/{subcategory}/delete', [SubCategoryController::class, 'destroyForShop'])->name('admin.shop.subcategory.destroy');
                });

                Route::prefix('products')->group(function () {
                    Route::get('/', [ProductController::class, 'indexByShop'])->name('admin.shop.product.index')->can('viewAny', Product::class);
                    Route::get('/create', [ProductController::class, 'createForShop'])->name('admin.shop.product.create')->can('create', Product::class);
                    Route::post('/store', [ProductController::class, 'storeForShop'])->name('admin.shop.product.store')->can('create', Product::class);
                    Route::post('/reorder', [ProductController::class, 'reorderForShop'])->name('admin.shop.product.reorder')->can('create', Product::class);
                    Route::post('/{product}/toggle-status', [ProductController::class, 'toggleStatusForShop'])->name('admin.shop.product.toggle-status');
                    Route::get('/{product}', [ProductController::class, 'showForShop'])->name('admin.shop.product.show');
                    Route::get('/{product}/edit', [ProductController::class, 'editForShop'])->name('admin.shop.product.edit');
                    Route::post('/{product}/update', [ProductController::class, 'updateForShop'])->name('admin.shop.product.update');
                    Route::delete('/{product}/delete', [ProductController::class, 'destroyForShop'])->name('admin.shop.product.destroy');
                });

                Route::prefix('orders')->group(function () {
                    Route::get('/', [OrderController::class, 'indexByShop'])->name('admin.shop.order.index')->can('viewAny', Order::class);
                    Route::get('/data', [OrderController::class, 'dataByShop'])->name('admin.shop.order.data')->can('viewAny', Order::class);
                    Route::post('/export', [OrderController::class, 'exportByShop'])->name('admin.shop.order.export')->can('viewAny', Order::class);
                    Route::post('/bulk-delete', [OrderController::class, 'bulkDestroyForShop'])->name('admin.shop.order.bulk-destroy')->can('viewAny', Order::class);
                    Route::get('/{order}', [OrderController::class, 'showForShop'])->name('admin.shop.order.show')->can('view', 'order');
                    Route::post('/{order}/status', [OrderController::class, 'updateStatusForShop'])->name('admin.shop.order.status.update')->can('update', 'order');
                    Route::delete('/{order}/delete', [OrderController::class, 'destroyForShop'])->name('admin.shop.order.destroy')->can('delete', 'order');
                });

                Route::prefix('abuse-user-email')->group(function () {
                    Route::get('/', [AbuseUserEmailController::class, 'indexByShop'])->name('admin.shop.abuse-user-email.index')->can('viewAny', AbuseUserEmail::class);
                    Route::get('/data', [AbuseUserEmailController::class, 'dataByShop'])->name('admin.shop.abuse-user-email.data')->can('viewAny', AbuseUserEmail::class);
                    Route::post('/{abuseUserEmail}/toggle-block', [AbuseUserEmailController::class, 'toggleBlockByShop'])->name('admin.shop.abuse-user-email.toggle-block')->can('update', 'abuseUserEmail');
                });

                Route::prefix('activity-log')->group(function () {
                    Route::get('/', [ActivityLogController::class, 'indexByShop'])->name('admin.shop.activity-log.index')->can('viewAny', ActivityLog::class);
                    Route::get('/data', [ActivityLogController::class, 'dataByShop'])->name('admin.shop.activity-log.data')->can('viewAny', ActivityLog::class);
                });

                Route::prefix('settings')->group(function () {
                    Route::get('/', [ShopController::class, 'editSettingsForShop'])->name('admin.shop.settings.edit');
                    Route::post('/update', [ShopController::class, 'updateSettingsForShop'])->name('admin.shop.settings.update');
                    Route::post('/stripe-secret/reveal', [ShopController::class, 'revealStripeSecretForShop'])->name('admin.shop.settings.stripe-secret.reveal');
                    Route::post('/stripe-webhook-secret/reveal', [ShopController::class, 'revealStripeWebhookSecretForShop'])->name('admin.shop.settings.stripe-webhook-secret.reveal');
                });

                Route::prefix('mail-templates')->group(function () {
                    Route::get('/', [ShopMailTemplateController::class, 'index'])->name('admin.mail-template.index');
                    Route::post('/store', [ShopMailTemplateController::class, 'store'])->name('admin.mail-template.store');
                    Route::post('/{template}/update', [ShopMailTemplateController::class, 'update'])->name('admin.mail-template.update');
                    Route::get('/{template}/edit', [ShopMailTemplateController::class, 'edit'])->name('admin.mail-template.edit');
                    Route::get('/{template}/gp-data', [ShopMailTemplateController::class, 'gpData'])->name('admin.mail-template.gp-data');
                    Route::post('/{template}/upload-images', [ShopMailTemplateController::class, 'uploadImages'])->name('admin.mail-template.upload');
                    Route::get('/{template}/images', [ShopMailTemplateController::class, 'images'])->name('admin.mail-template.images');
                    Route::post('/{template}/update-builder', [ShopMailTemplateController::class, 'updateBuilder'])->name('admin.mail-template.update-builder');
                    Route::get('/{template}/preview', [ShopMailTemplateController::class, 'preview'])->name('admin.mail-template.preview');
                    Route::delete('/{template}/delete', [ShopMailTemplateController::class, 'destroy'])->name('admin.mail-template.delete');
                });

                Route::prefix('spam-mail-settings')->middleware('super.admin')->group(function () {
                    Route::get('/', [SpamMailSettingController::class, 'index'])->name('admin.shop.spam-mail-setting.index');
                    Route::post('/whitelist/store', [SpamMailSettingController::class, 'storeWhitelist'])->name('admin.shop.spam-mail-setting.whitelist.store');
                    Route::delete('/whitelist/{whitelistMail}/delete', [SpamMailSettingController::class, 'destroyWhitelist'])->name('admin.shop.spam-mail-setting.whitelist.delete');
                    Route::post('/blocked-domains/store', [SpamMailSettingController::class, 'storeBlockedDomain'])->name('admin.shop.spam-mail-setting.blocked-domain.store');
                    Route::post('/blocked-domains/{fakeEmailDomain}/toggle', [SpamMailSettingController::class, 'toggleBlockedDomain'])->name('admin.shop.spam-mail-setting.blocked-domain.toggle');
                    Route::delete('/blocked-domains/{fakeEmailDomain}/delete', [SpamMailSettingController::class, 'destroyBlockedDomain'])->name('admin.shop.spam-mail-setting.blocked-domain.delete');
                    Route::post('/blocked-mails/store', [SpamMailSettingController::class, 'storeBlockedMail'])->name('admin.shop.spam-mail-setting.blocked-mail.store');
                    Route::post('/blocked-mails/{blockedMail}/toggle', [SpamMailSettingController::class, 'toggleBlockedMail'])->name('admin.shop.spam-mail-setting.blocked-mail.toggle');
                    Route::post('/blocked-mails/{blockedMail}/move-to-whitelist', [SpamMailSettingController::class, 'moveBlockedMailToWhitelist'])->name('admin.shop.spam-mail-setting.blocked-mail.move-to-whitelist');
                    Route::delete('/blocked-mails/{blockedMail}/delete', [SpamMailSettingController::class, 'destroyBlockedMail'])->name('admin.shop.spam-mail-setting.blocked-mail.delete');
                });
            });
            
            });
        });
});
