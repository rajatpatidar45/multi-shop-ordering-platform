<?php

use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\LegalPageController;
use App\Http\Controllers\Api\PaymentController as ApiPaymentController;
use App\Http\Controllers\Api\SubCategoryController;
use Illuminate\Support\Facades\Route;

Route::post('/stripe/webhook', [ApiPaymentController::class, 'webhook']);

Route::middleware(['XssSanitizer','resolve.shop'])->group(function () {
    Route::get('/fetch-subcategory',[SubCategoryController::class,'indexAction']);
    Route::post('/order',[OrderController::class,'indexAction'])->middleware('throttle:order-submit');
    Route::post('/stripe/checkout', [ApiPaymentController::class, 'verify'])->middleware('throttle:stripe-verify-checkout');
    Route::get('/stripe/success/{order}', [ApiPaymentController::class, 'successAction'])->middleware('throttle:stripe-verify-checkout');
    Route::get('/stripe/cancel/{order}', [ApiPaymentController::class, 'cancelAction'])->name('stripe.payment.cancel');
    Route::get('/stripe/cancel-status/{order}', [ApiPaymentController::class, 'cancelStatusAction'])->middleware('throttle:stripe-verify-checkout');
    Route::get('/payment/cancel/{order}', [ApiPaymentController::class, 'cancelAction'])->name('payment.cancel');
    Route::post('/stripe/fallback-verify/{order}', [ApiPaymentController::class, 'fallbackVerifyAction'])->middleware('throttle:stripe-verify-checkout');
    Route::get('/legal-page',[LegalPageController::class,'showAction']);
});
